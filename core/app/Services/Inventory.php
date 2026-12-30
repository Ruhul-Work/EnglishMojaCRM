<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\CourtesyShipment;
use App\Models\Order;
use App\Models\StockOperation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Keeps the CRM book list and the englishmoja.com inventory in step.
 *
 *  - syncProducts():  website products → books (linked by product_id)
 *  - refreshStock():  stock/check → books.stock
 *  - deductOrder() / deductCourtesy(): stock/deduct when an order is placed or a courtesy shipment is created
 *  - restoreOrder():  stock/restore (cancellation) when an order is cancelled
 *  - returnItems():   stock/restore (return_received) for books physically returned
 *  - retry():         resend a failed operation with the same operation_id (the API is idempotent)
 *
 * One switch per partner kind (services.englishmoja.live_stock), both off by default:
 * EM_LIVE_STOCK_LIBRARY for library orders, EM_LIVE_STOCK_TEACHER for teacher
 * orders and courtesy copies. A kind that is off makes no stock call — no check,
 * no deduct, no restore (operations are only logged as "skipped"). Both off: every
 * book counts as in stock; only syncProducts() still calls the website.
 */
class Inventory
{
    public function __construct(private StoreApi $api) {}

    public function configured(): bool
    {
        return $this->api->configured();
    }

    /**
     * Live stock on for a partner kind ('library' / 'teacher'): check, deduct and
     * restore go to the website. Without a kind: on for at least one kind, so the
     * real stock is shown and refreshed.
     */
    public function writeEnabled(?string $kind = null): bool
    {
        if (! $this->api->configured()) {
            return false;
        }
        $on = array_map('boolval', (array) config('services.englishmoja.live_stock'));

        return $kind === null ? in_array(true, $on, true) : ($on[$kind] ?? false);
    }

    /** The switch of one order (its partner's kind) or courtesy shipment (always a teacher). */
    public function enabledFor(Order|CourtesyShipment $subject): bool
    {
        return $this->writeEnabled(self::kindOf($subject));
    }

    public static function kindOf(Order|CourtesyShipment $subject): string
    {
        return $subject instanceof CourtesyShipment ? 'teacher' : ($subject->loadMissing('partner')->partner?->kind === 'library' ? 'library' : 'teacher');
    }

    /** "লাইভ স্টক বন্ধ (EM_LIVE_STOCK_TEACHER=false)" */
    private function offMessage(Order|CourtesyShipment|null $subject): string
    {
        return 'লাইভ স্টক বন্ধ ('.($subject ? 'EM_LIVE_STOCK_'.strtoupper(self::kindOf($subject)).'=false' : 'EM_LIVE_STOCK_LIBRARY / EM_LIVE_STOCK_TEACHER').')';
    }

    /* ------------------------------------------------------------------
     | Products
     * ------------------------------------------------------------------ */

    /** @return array{total:int,created:int,updated:int,linked:int,skipped:int,unlinked:int,stock:int} */
    public function syncProducts(): array
    {
        $stats = ['total' => 0, 'created' => 0, 'updated' => 0, 'linked' => 0, 'skipped' => 0];
        $after = 0;
        $guard = 0;
        do {
            $page = $this->api->products($after, 100);
            foreach ($page['data'] ?? [] as $product) {
                $stats['total']++;
                $stats[$this->upsertBook($product)]++;
            }
            $meta = $page['meta'] ?? [];
            $next = (int) ($meta['next_after_id'] ?? 0);
            $more = ! empty($meta['has_more']) && $next > $after;
            $after = $next;
        } while ($more && ++$guard < 100);

        $stats['unlinked'] = Book::query()->whereNull('product_id')->count();
        $stats['stock'] = $this->writeEnabled() ? $this->refreshStock() : 0; // live stock off: products only

        return $stats;
    }

    /** @return string created|updated|linked|skipped */
    private function upsertBook(array $p): string
    {
        $id = (int) ($p['main_product_id'] ?? 0);
        if ($id <= 0) {
            return 'skipped';
        }
        $deleted = (bool) ($p['is_deleted'] ?? false);
        $title = trim((string) ($p['bangla_name'] ?? '')) ?: trim((string) ($p['english_name'] ?? '')) ?: trim((string) ($p['name'] ?? '')) ?: (string) ($p['product_code'] ?? $id);
        $code = (string) ($p['product_code'] ?? '');
        $data = [
            'product_id' => $id,
            'product_code' => $code ?: null,
            'title' => Str::limit($title, 200, ''),
            'category' => isset($p['categories'][0]['name']) ? Str::limit((string) $p['categories'][0]['name'], 80, '') : null,
            'price' => (float) ($p['current_price'] ?? 0),
            'mrp' => isset($p['mrp_price']) ? (float) $p['mrp_price'] : null,
            'image_url' => isset($p['thumb_image_url']) ? Str::limit((string) $p['thumb_image_url'], 500, '') : null,
            'is_active' => ! $deleted && (bool) ($p['is_active'] ?? false),
            'stock_status' => $p['stock_status'] ?? null,
            'synced_at' => now(),
        ];

        $book = Book::query()->where('product_id', $id)->first();
        $result = 'updated';
        if (! $book) {
            // Link a book that was added by hand before the first sync: same code or same title.
            $names = array_filter([mb_strtolower($title), mb_strtolower((string) ($p['english_name'] ?? '')), mb_strtolower((string) ($p['bangla_name'] ?? ''))]);
            $book = Book::query()->whereNull('product_id')
                ->where(fn ($w) => $w->where('code', Str::slug($code))->orWhereIn(DB::raw('lower(title)'), $names))
                ->first();
            $result = 'linked';
        }
        if (! $book) {
            if ($deleted) {
                return 'skipped'; // never import products that were deleted on the website
            }
            $slug = Str::slug($code ?: 'product-'.$id) ?: 'product-'.$id;
            $data['code'] = Book::query()->where('code', $slug)->exists() ? $slug.'-'.$id : $slug;
            $data['sort_order'] = (int) Book::query()->max('sort_order') + 1;
            Book::create($data);

            return 'created';
        }
        $book->update($data);

        return $result;
    }

    /* ------------------------------------------------------------------
     | Stock
     * ------------------------------------------------------------------ */

    /** Ask the website for the current stock of linked books and store it. Returns how many were updated. */
    public function refreshStock(?Collection $books = null): int
    {
        if (! $this->writeEnabled()) {
            return 0; // live stock off: never ask the website
        }
        $books ??= Book::query()->whereNotNull('product_id')->get();
        $books = $books->filter(fn (Book $b) => $b->product_id);
        if ($books->isEmpty()) {
            return 0;
        }
        $rows = $this->api->checkStock($books->pluck('product_id')->all());
        $n = 0;
        foreach ($books as $book) {
            $row = $rows[$book->product_id] ?? null;
            if (! $row) {
                continue;
            }
            $book->update($this->stockColumns($row));
            Cache::put('em-stock-'.$book->product_id, $row, 30);
            $n++;
        }

        return $n;
    }

    /**
     * Live stock for the order / courtesy forms, keyed by book code.
     * Results are cached for 30 s (the website allows 60 requests a minute).
     *
     * @return array<string,array{linked:bool,found:bool,available:?int,can_order:bool,status:?string,stale:bool}>
     */
    public function liveStock(array $codes): array
    {
        $books = Book::query()->whereIn('code', array_slice(array_unique($codes), 0, 100))->get();
        $missing = $books->filter(fn ($b) => $b->product_id && ! Cache::has('em-stock-'.$b->product_id));
        $stale = false;
        if ($missing->isNotEmpty()) {
            try {
                $this->refreshStock($missing);
            } catch (StoreApiException) {
                $stale = true;
            }
        }

        $out = [];
        foreach ($books as $b) {
            $row = $b->product_id ? Cache::get('em-stock-'.$b->product_id) : null;
            $out[$b->code] = $b->product_id ? [
                'linked' => true,
                'found' => $row ? (bool) ($row['found'] ?? false) : $b->stock !== null,
                'available' => $row ? (isset($row['available_stock']) ? (int) $row['available_stock'] : null) : $b->stock,
                'can_order' => $row ? (bool) ($row['can_order'] ?? false) : (bool) $b->can_order,
                'status' => $row['stock_status'] ?? $b->stock_status,
                'stale' => $row === null,
            ] : ['linked' => false, 'found' => false, 'available' => null, 'can_order' => false, 'status' => null, 'stale' => false];
        }

        return $out;
    }

    private function stockColumns(array $row): array
    {
        return [
            'stock' => isset($row['available_stock']) ? (int) $row['available_stock'] : null,
            'stock_status' => $row['stock_status'] ?? (($row['found'] ?? true) ? null : 'not_found'),
            'can_order' => (bool) ($row['can_order'] ?? false),
            'stock_checked_at' => now(),
        ];
    }

    /* ------------------------------------------------------------------
     | Deduct
     * ------------------------------------------------------------------ */

    /**
     * Called inside the order's DB transaction. A website rejection (no stock,
     * invalid data) throws a ValidationException so the order is not saved;
     * a network problem keeps the order with stock_state=failed for a retry.
     */
    public function deductOrder(Order $order): StockOperation
    {
        $order->loadMissing('items.book');
        $lines = $order->items->map(fn ($i) => ['book' => $i->book, 'quantity' => $i->qty, 'free_quantity' => $i->courtesy_qty]);

        return $this->deduct($order, 'order', 'order_confirmed', $this->opId('order', $order->id, 'confirm'), $this->ref($order->order_no), $lines);
    }

    public function deductCourtesy(CourtesyShipment $shipment): StockOperation
    {
        $shipment->loadMissing('items.book');
        $lines = $shipment->items->map(fn ($i) => ['book' => $i->book, 'quantity' => $i->qty, 'free_quantity' => 0]);

        return $this->deduct($shipment, 'courtesy', 'courtesy_sent', $this->opId('courtesy', $shipment->id, 'sent'), $this->ref('CTY-'.$shipment->id), $lines);
    }

    private function deduct(Order|CourtesyShipment $subject, string $type, string $reason, string $opId, string $reference, Collection $lines): StockOperation
    {
        $items = $this->mergeLines($lines);
        $op = new StockOperation([
            'operation_id' => $opId, 'kind' => 'deduct', 'reason' => $reason, 'reference' => $reference,
            'subject_type' => $type, 'subject_id' => $subject->id, 'items' => $items, 'user_id' => auth()->id(),
        ]);

        if (! $this->enabledFor($subject)) {
            $op->fill(['status' => 'skipped', 'message' => $this->offMessage($subject).' — ওয়েবসাইটে পাঠানো হয়নি'])->save();
            $subject->update(['stock_state' => 'skipped']);

            return $op;
        }

        $unlinked = $lines->filter(fn ($l) => ! $l['book']?->product_id)->map(fn ($l) => '«'.($l['book']->title ?? '?').'»')->unique();
        if ($unlinked->isNotEmpty()) {
            throw ValidationException::withMessages(['items' => $unlinked->implode(', ').' ওয়েবসাইটের কোনো প্রোডাক্টের সাথে লিংক করা নেই। বইয়ের তালিকা থেকে “ওয়েবসাইট থেকে সিঙ্ক” করুন।']);
        }
        $this->assertInStock($items);

        $error = $this->execute($op);
        if ($error?->isRejection()) {
            throw ValidationException::withMessages(['items' => $op->message]);
        }
        $subject->update(['stock_state' => $op->status === 'done' ? 'deducted' : 'failed']);

        return $op;
    }

    /** Friendly per-book message before deducting; skipped if stock/check itself is unreachable. */
    private function assertInStock(array $items): void
    {
        try {
            $rows = $this->api->checkStock(array_column($items, 'product_id'));
        } catch (StoreApiException) {
            return;
        }
        $msgs = [];
        foreach ($items as $i) {
            $row = $rows[$i['product_id']] ?? null;
            $need = $i['quantity'] + $i['free_quantity'];
            $title = Book::query()->whereKey($i['book_id'])->value('title') ?? '?';
            if (! $row || ! ($row['found'] ?? false)) {
                $msgs[] = "«{$title}» ওয়েবসাইটে পাওয়া যায়নি।";
            } elseif ((int) ($row['available_stock'] ?? 0) < $need) {
                $msgs[] = "«{$title}» — স্টকে আছে ".bn((int) ($row['available_stock'] ?? 0)).' কপি, দরকার '.bn($need).' কপি।';
            }
            if ($row) {
                Book::query()->whereKey($i['book_id'])->update($this->stockColumns($row));
            }
        }
        if ($msgs) {
            throw ValidationException::withMessages(['items' => implode(' ', $msgs)]);
        }
    }

    /** Same book on two lines → one API item. */
    private function mergeLines(Collection $lines): array
    {
        $out = [];
        foreach ($lines as $l) {
            $book = $l['book'];
            $key = $book?->id ?? 0;
            $out[$key] ??= ['book_id' => $book?->id, 'product_id' => $book?->product_id, 'quantity' => 0, 'free_quantity' => 0];
            $out[$key]['quantity'] += (int) $l['quantity'];
            $out[$key]['free_quantity'] += (int) $l['free_quantity'];
        }

        return array_values($out);
    }

    /* ------------------------------------------------------------------
     | Restore
     * ------------------------------------------------------------------ */

    /**
     * Order cancelled or returned → give back everything still deducted. Never blocks
     * the status change. An order edited before shipping (EM-01) can have more than one
     * deduction; each one gets its own "cancellation" restore. Returns the first
     * restore that did not go through, otherwise the main one.
     */
    public function restoreOrder(Order $order): ?StockOperation
    {
        if (! in_array($order->stock_state, ['deducted', 'failed', 'restore_failed'], true)) {
            return null;
        }
        if (! $this->enabledFor($order)) {
            return null;
        }
        $first = $this->deductionId($order);
        $deductions = StockOperation::query()->where('subject_type', 'order')->where('subject_id', $order->id)
            ->where('kind', 'deduct')->whereIn('status', ['done', 'failed'])->orderBy('id')->pluck('status', 'operation_id')->all() ?: [$first => 'failed'];

        $main = $bad = null;
        $k = 0;
        foreach ($deductions as $deduction => $state) {
            $k++;
            $existing = StockOperation::query()->where('subject_type', 'order')->where('subject_id', $order->id)
                ->where('reason', 'cancellation')->where('deduction_operation_id', $deduction)->first();
            if ($existing?->status === 'done') {
                $main ??= $existing;

                continue;
            }
            $suffix = $deduction === $first ? '' : '-'.$k;
            $op = $existing ?? new StockOperation([
                'operation_id' => $this->opId('order', $order->id, 'cancel'.$suffix),
                'kind' => 'restore', 'reason' => 'cancellation', 'reference' => $this->ref('CANCEL-'.$order->order_no.$suffix),
                'deduction_operation_id' => $deduction,
                'subject_type' => 'order', 'subject_id' => $order->id, 'items' => null, 'user_id' => auth()->id(),
            ]);
            if ($op->exists) {
                $op->attempts++;
            }
            $error = $this->execute($op);
            // Nothing left on the website to give back counts as done.
            $nothingLeft = $error && in_array($error->errorCode, ['NOTHING_TO_RESTORE', 'DEDUCTION_NOT_FOUND'], true)
                && ($error->errorCode === 'NOTHING_TO_RESTORE' || $state !== 'done');
            if ($nothingLeft) {
                $op->update(['status' => 'done']);
            }
            $main ??= $op;
            if ($op->status !== 'done') {
                $bad ??= $op;
            }
        }
        $order->update(['stock_state' => $bad ? 'restore_failed' : 'restored']);

        return $bad ?? $main;
    }

    /**
     * EM-01: an order's books changed before shipping. Called inside the DB transaction
     * after the new items are saved. $old: book_id => ['qty' => paid, 'courtesy' => free]
     * before the edit. Extra copies are deducted first (a website rejection rolls the
     * edit back), then removed copies are given back. Returns false if something could
     * not reach the website (kept as failed in the stock log for a retry).
     */
    public function adjustOrder(Order $order, array $old): bool
    {
        $order->load('items.book');
        $new = self::orderCopies($order);
        if ($new == $old || ! $this->enabledFor($order) || ! in_array($order->stock_state, ['deducted', 'failed', 'restore_failed'], true)) {
            return true; // nothing changed, live stock off, or this order never touched the website stock
        }
        if ($order->stock_state !== 'deducted') {
            throw ValidationException::withMessages(['items' => 'এই অর্ডারের আগের স্টক অপারেশন ওয়েবসাইটে যায়নি। আগে অর্ডারের “ওয়েবসাইটের স্টক” অংশ থেকে “আবার পাঠান”, তারপর বই বদলান।']);
        }

        $stamp = now()->format('ymdHis');
        $tag = 'edit-'.$stamp;
        $reference = $this->ref($order->order_no.'-E'.$stamp);
        $books = $order->items->pluck('book')->keyBy('id')
            ->union(Book::query()->whereIn('id', array_keys($old))->get()->keyBy('id'));

        $add = $remove = [];
        foreach (array_keys($new + $old) as $b) {
            $dq = ($new[$b]['qty'] ?? 0) - ($old[$b]['qty'] ?? 0);
            $dc = ($new[$b]['courtesy'] ?? 0) - ($old[$b]['courtesy'] ?? 0);
            if ($dq > 0 || $dc > 0) {
                $add[] = ['book' => $books[$b], 'quantity' => max(0, $dq), 'free_quantity' => max(0, $dc)];
            }
            if ($back = max(0, -$dq) + max(0, -$dc)) {
                $remove[$b] = $back;
            }
        }
        if ($add) {
            $this->deduct($order, 'order', 'order_confirmed', $this->opId('order', $order->id, $tag), $reference, collect($add));
            if ($order->stock_state !== 'deducted') {
                return false;
            }
        }

        return $this->giveBack('order', $order->id, $remove, $tag, $reference, $books);
    }

    /** book_id => ['qty' => paid copies, 'courtesy' => free copies] of an order's items. */
    public static function orderCopies(Order $order): array
    {
        $out = [];
        foreach ($order->items as $i) {
            $out[$i->book_id]['qty'] = ($out[$i->book_id]['qty'] ?? 0) + (int) $i->qty;
            $out[$i->book_id]['courtesy'] = ($out[$i->book_id]['courtesy'] ?? 0) + (int) $i->courtesy_qty;
        }

        return $out;
    }

    /**
     * Give copies back ("return_received" with items) from the newest deduction that
     * still holds them. $remove: book_id => copies. Returns false if a restore failed.
     */
    private function giveBack(string $type, int $id, array $remove, string $tag, string $reference, Collection $books): bool
    {
        $remove = array_filter($remove);
        if (! $remove) {
            return true;
        }
        $plan = [];
        foreach (array_reverse($this->held($type, $id), true) as $deduction => $held) {
            foreach ($remove as $bookId => $n) {
                $take = min($n, $held[$bookId] ?? 0);
                if ($take > 0) {
                    $plan[$deduction][$bookId] = $take;
                    $remove[$bookId] -= $take;
                }
            }
        }
        $ok = true;
        $k = 0;
        foreach ($plan as $deduction => $items) {
            $op = new StockOperation([
                'operation_id' => $this->opId($type, $id, $tag.'-r'.(++$k)), 'kind' => 'restore', 'reason' => 'return_received',
                'reference' => $reference.'-R'.$k, 'deduction_operation_id' => $deduction,
                'subject_type' => $type, 'subject_id' => $id, 'user_id' => auth()->id(),
                'items' => collect($items)->map(fn ($n, $b) => ['book_id' => $b, 'product_id' => $books[$b]->product_id, 'quantity' => $n])->values()->all(),
            ]);
            $ok = $this->execute($op) === null && $ok;
        }

        return $ok;
    }

    /**
     * Books physically received back. $qty: book_id => copies.
     *
     * @return array<int,int> book_id => copies that can still be returned
     */
    public function returnable(Order $order): array
    {
        $order->loadMissing('items');
        $left = [];
        foreach ($order->items as $i) {
            $left[$i->book_id] = ($left[$i->book_id] ?? 0) + $i->qty + $i->courtesy_qty;
        }
        $done = $this->returnOps($order)->where('status', '!=', 'skipped')->get();
        foreach ($done as $op) {
            foreach ($op->items ?? [] as $i) {
                $left[$i['book_id']] = max(0, ($left[$i['book_id']] ?? 0) - (int) $i['quantity']);
            }
        }

        return $left;
    }

    /** Restores for books physically received back (not the ones made by an order edit). */
    private function returnOps(Order $order): \Illuminate\Database\Eloquent\Builder
    {
        return StockOperation::query()->where('subject_type', 'order')->where('subject_id', $order->id)
            ->where('reason', 'return_received')->where('operation_id', 'like', '%-return-%');
    }

    public function returnItems(Order $order, array $qty): StockOperation
    {
        if ($order->stock_state !== 'deducted') {
            throw ValidationException::withMessages(['items' => 'এই অর্ডারের স্টক ওয়েবসাইটে কাটা হয়নি, তাই ফেরত দেওয়ার কিছু নেই।']);
        }
        if (! $this->enabledFor($order)) {
            throw ValidationException::withMessages(['items' => $this->offMessage($order).'।']);
        }
        $pending = StockOperation::query()->where('subject_type', 'order')->where('subject_id', $order->id)
            ->where('reason', 'return_received')->where('status', 'failed')->exists();
        if ($pending) {
            throw ValidationException::withMessages(['items' => 'আগের একটি রিটার্ন এখনো ওয়েবসাইটে যায়নি — আগে সেটি “আবার পাঠান”।']);
        }

        $left = $this->returnable($order);
        $books = Book::query()->whereIn('id', array_keys($left))->get()->keyBy('id');
        $items = [];
        foreach ($qty as $bookId => $n) {
            $n = (int) $n;
            if ($n <= 0) {
                continue;
            }
            if ($n > ($left[$bookId] ?? 0)) {
                throw ValidationException::withMessages(['items' => '«'.($books[$bookId]->title ?? '?').'» সর্বোচ্চ '.bn($left[$bookId] ?? 0).' কপি ফেরত নেওয়া যায়।']);
            }
            $items[] = ['book_id' => (int) $bookId, 'product_id' => $books[$bookId]->product_id, 'quantity' => $n];
        }
        if (! $items) {
            throw ValidationException::withMessages(['items' => 'অন্তত একটি বইয়ের ফেরত কপি লিখুন।']);
        }

        // An order edited before shipping can hold its copies in more than one deduction:
        // take the returned copies from the newest deduction that still holds them.
        $want = collect($items)->pluck('quantity', 'book_id')->all();
        $plan = [];
        foreach (array_reverse($this->held('order', $order->id), true) as $deduction => $held) {
            foreach ($want as $bookId => $n) {
                $take = min($n, $held[$bookId] ?? 0);
                if ($take > 0) {
                    $plan[$deduction][$bookId] = $take;
                    $want[$bookId] -= $take;
                }
            }
        }
        if (! $plan || array_filter($want)) {
            $plan = [$this->deductionId($order) => collect($items)->pluck('quantity', 'book_id')->all()];
        }

        $n = $this->returnOps($order)->pluck('operation_id')
            ->map(fn ($id) => (int) preg_replace('/^.*-return-(\d+).*$/', '$1', $id))->max() + 1;
        $k = 0;
        $made = [];
        foreach (array_reverse($plan, true) as $deduction => $part) {
            $suffix = ++$k === 1 ? '' : '-'.$k;
            $op = new StockOperation([
                'operation_id' => $this->opId('order', $order->id, 'return-'.$n.$suffix), 'kind' => 'restore', 'reason' => 'return_received',
                'reference' => $this->ref('RETURN-'.$order->order_no.'-'.$n.$suffix), 'deduction_operation_id' => $deduction,
                'subject_type' => 'order', 'subject_id' => $order->id, 'user_id' => auth()->id(),
                'items' => collect($part)->map(fn ($q, $b) => ['book_id' => (int) $b, 'product_id' => $books[$b]->product_id, 'quantity' => $q])->values()->all(),
            ]);
            $error = $this->execute($op);
            if ($error?->isRejection()) {
                $op->delete();
                throw ValidationException::withMessages(['items' => $op->message]);
            }
            $made[] = $op;
        }

        return collect($made)->firstWhere('status', 'failed') ?? $made[0];
    }

    /* ------------------------------------------------------------------
     | Courtesy edit / delete
     * ------------------------------------------------------------------ */

    /**
     * Copies still held on the website per deduction operation of a subject:
     * operation_id => [book_id => copies]. Deducted minus restored, done ops only.
     */
    private function held(string $type, int $id): array
    {
        $held = [];
        $ops = StockOperation::query()->where('subject_type', $type)->where('subject_id', $id)->where('status', 'done')->orderBy('id')->get();
        foreach ($ops->where('kind', 'deduct') as $op) {
            foreach ($op->items ?? [] as $i) {
                $held[$op->operation_id][$i['book_id']] = ($held[$op->operation_id][$i['book_id']] ?? 0) + (int) $i['quantity'] + (int) ($i['free_quantity'] ?? 0);
            }
        }
        foreach ($ops->where('kind', 'restore') as $op) {
            $from = $op->deduction_operation_id;
            if (! isset($held[$from])) {
                continue;
            }
            if ($op->items === null) {
                $held[$from] = [];

                continue;
            }
            foreach ($op->items as $i) {
                $held[$from][$i['book_id']] = max(0, ($held[$from][$i['book_id']] ?? 0) - (int) $i['quantity']);
            }
        }

        return array_map(fn ($books) => array_filter($books), $held);
    }

    /**
     * A courtesy shipment's books changed. Called inside the DB transaction after
     * the new items are saved. $old: book_id => copies before the edit.
     * Extra copies are deducted first (a website rejection rolls the edit back),
     * then removed copies are given back. Returns false if something could not
     * reach the website (kept as failed in the stock log for a retry).
     */
    public function adjustCourtesy(CourtesyShipment $shipment, array $old): bool
    {
        $shipment->load('items.book');
        $new = [];
        foreach ($shipment->items as $i) {
            $new[$i->book_id] = ($new[$i->book_id] ?? 0) + $i->qty;
        }
        if ($new == $old || ! $this->enabledFor($shipment) || ! in_array($shipment->stock_state, ['deducted', 'failed', 'restore_failed'], true)) {
            return true; // nothing changed, live stock off, or this shipment never touched the website stock
        }
        if ($shipment->stock_state !== 'deducted') {
            throw ValidationException::withMessages(['items' => 'এই সৌজন্য কপির আগের স্টক অপারেশন ওয়েবসাইটে যায়নি। আগে বইয়ের তালিকা → স্টক লগ থেকে “আবার পাঠান”, তারপর বই বদলান।']);
        }

        $tag = 'edit-'.now()->format('ymdHis');
        $reference = $this->ref('CTY-'.$shipment->id.'-E'.now()->format('ymdHis'));
        $books = $shipment->items->pluck('book')->keyBy('id')
            ->union(Book::query()->whereIn('id', array_keys($old))->get()->keyBy('id'));

        $add = collect($new)->map(fn ($n, $b) => $n - ($old[$b] ?? 0))->filter(fn ($n) => $n > 0);
        if ($add->isNotEmpty()) {
            $this->deduct($shipment, 'courtesy', 'courtesy_sent', $this->opId('courtesy', $shipment->id, $tag), $reference,
                $add->map(fn ($n, $b) => ['book' => $books[$b], 'quantity' => $n, 'free_quantity' => 0])->values());
            if ($shipment->stock_state !== 'deducted') {
                return false;
            }
        }

        $remove = collect($old)->map(fn ($n, $b) => $n - ($new[$b] ?? 0))->filter(fn ($n) => $n > 0)->all();

        return $this->giveBack('courtesy', $shipment->id, $remove, $tag, $reference, $books);
    }

    /**
     * A wrong courtesy entry is being deleted: give back everything it still holds
     * on the website. Returns false if a restore did not go through (the entry
     * must then be kept, so the copies are not lost).
     */
    public function releaseCourtesy(CourtesyShipment $shipment): bool
    {
        $pending = StockOperation::query()->where('subject_type', 'courtesy')->where('subject_id', $shipment->id)->where('status', 'failed');
        if (in_array($shipment->stock_state, ['none', 'skipped', 'restored'], true) && ! $pending->clone()->exists()) {
            return true;
        }
        if (! $this->enabledFor($shipment)) {
            return true; // live stock off: nothing is given back
        }

        // Deductions that never got an answer may or may not have landed: try to give
        // back their copies too (the website answers DEDUCTION_NOT_FOUND if not), and
        // never send them again.
        $failedDeductions = $pending->clone()->where('kind', 'deduct')->get();
        $pending->clone()->update(['status' => 'skipped', 'message' => 'এন্ট্রি মুছে ফেলা হচ্ছে — আর পাঠানো হবে না']);

        // The website only accepts "return_received" with explicit items for courtesy copies.
        $plan = $this->held('courtesy', $shipment->id);
        foreach ($failedDeductions as $op) {
            foreach ($op->items ?? [] as $i) {
                $plan[$op->operation_id][$i['book_id']] = (int) $i['quantity'] + (int) ($i['free_quantity'] ?? 0);
            }
        }
        $plan = array_filter($plan);
        $books = Book::query()->whereIn('id', collect($plan)->flatMap(fn ($b) => array_keys($b))->unique())->get()->keyBy('id');

        $ok = true;
        foreach ($plan as $deduction => $held) {
            $tag = 'delete-'.substr(md5($deduction), 0, 8);
            $op = StockOperation::query()->firstOrNew(['operation_id' => $this->opId('courtesy', $shipment->id, $tag)], [
                'kind' => 'restore', 'reason' => 'return_received', 'reference' => $this->ref('CTY-'.$shipment->id.'-'.$tag),
                'deduction_operation_id' => $deduction, 'subject_type' => 'courtesy', 'subject_id' => $shipment->id, 'user_id' => auth()->id(),
                'items' => collect($held)->map(fn ($n, $b) => ['book_id' => $b, 'product_id' => $books[$b]->product_id ?? null, 'quantity' => $n])->values()->all(),
            ]);
            if ($op->exists) {
                $op->attempts++;
            }
            $error = $this->execute($op);
            if ($error && in_array($error->errorCode, ['NOTHING_TO_RESTORE', 'DEDUCTION_NOT_FOUND'], true)) {
                $op->update(['status' => 'done']);
            } elseif ($error) {
                $ok = false;
            }
        }
        $shipment->update(['stock_state' => $ok ? 'restored' : 'restore_failed']);

        return $ok;
    }

    /* ------------------------------------------------------------------
     | Retry
     * ------------------------------------------------------------------ */

    public function retry(StockOperation $op): StockOperation
    {
        if ($op->status !== 'failed') {
            throw ValidationException::withMessages(['operation' => 'শুধু ব্যর্থ অপারেশন আবার পাঠানো যায়।']);
        }
        $subject = $op->subject();
        if (! ($subject ? $this->enabledFor($subject) : $this->writeEnabled())) {
            throw ValidationException::withMessages(['operation' => $this->offMessage($subject).'।']);
        }
        $op->attempts++;
        $error = $this->execute($op);
        if ($subject) {
            if ($op->kind === 'deduct') {
                $subject->update(['stock_state' => $op->status === 'done' ? 'deducted' : 'failed']);
            } elseif ($op->reason === 'cancellation' || str_contains($op->operation_id, '-delete-')) {
                $ok = $op->status === 'done' || in_array($error?->errorCode, ['NOTHING_TO_RESTORE'], true);
                if ($ok) {
                    $op->update(['status' => 'done']);
                }
                $stillFailed = StockOperation::query()->where('subject_type', $op->subject_type)->where('subject_id', $op->subject_id)
                    ->where('kind', 'restore')->where('status', 'failed')->whereKeyNot($op->id)->exists();
                $subject->update(['stock_state' => $ok && ! $stillFailed ? 'restored' : 'restore_failed']);
            }
        }

        return $op;
    }

    /* ------------------------------------------------------------------ */

    public function opId(string $type, int $id, string $suffix): string
    {
        return config('services.englishmoja.op_prefix', 'crm').'-'.$type.'-'.$id.'-'.$suffix;
    }

    /** The order's own stock deduction as it was sent (stays right even if the prefix changes later). */
    private function deductionId(Order $order): string
    {
        return StockOperation::query()->where('subject_type', 'order')->where('subject_id', $order->id)
            ->where('kind', 'deduct')->orderBy('id')->value('operation_id') ?? $this->opId('order', $order->id, 'confirm');
    }

    /**
     * Event reference sent to the website. The website also treats reference+reason
     * as unique, so it carries the same prefix as the operation ids: a test copy's
     * EM-1001 must never collide with the live CRM's EM-1001.
     */
    public function ref(string $reference): string
    {
        return config('services.englishmoja.op_prefix', 'crm').'-'.$reference;
    }

    /** Send the operation, store the outcome on it and return the API error (if any). */
    private function execute(StockOperation $op): ?StoreApiException
    {
        $items = $op->items ? array_map(fn ($i) => array_filter([
            'product_id' => (int) $i['product_id'],
            'quantity' => (int) $i['quantity'],
            'free_quantity' => $op->kind === 'deduct' ? (int) ($i['free_quantity'] ?? 0) : null,
        ], fn ($v) => $v !== null), $op->items) : null;

        try {
            $res = $op->kind === 'deduct'
                ? $this->api->deduct($op->operation_id, $op->reference, $op->reason, $items)
                : $this->api->restore($op->operation_id, $op->reference, (string) $op->deduction_operation_id, $op->reason, $items);
            $op->fill([
                'status' => 'done', 'http_status' => 201, 'error_code' => null,
                'message' => ! empty($res['replayed']) ? 'আগেই সম্পন্ন হয়েছিল (replayed)' : null,
                'request_id' => $res['request_id'] ?? null, 'response' => $res['data'] ?? null,
            ])->save();
            foreach ($res['data']['items'] ?? [] as $row) {
                if (isset($row['main_product_id'], $row['stock_after'])) {
                    Book::query()->where('product_id', $row['main_product_id'])->update(['stock' => (int) $row['stock_after'], 'stock_checked_at' => now()]);
                    Cache::forget('em-stock-'.$row['main_product_id']);
                }
            }
            $this->log($op);

            return null;
        } catch (StoreApiException $e) {
            $op->fill([
                'status' => 'failed', 'http_status' => $e->httpStatus, 'error_code' => $e->errorCode,
                'message' => Str::limit($e->bangla(), 490), 'request_id' => $e->requestId, 'response' => $e->body ?: null,
            ])->save();
            $this->log($op);

            return $e;
        }
    }

    private function log(StockOperation $op): void
    {
        $what = ['deduct' => 'স্টক কাটা', 'restore' => 'স্টক ফেরত'][$op->kind];
        ActivityLog::record("ওয়েবসাইট {$what} ({$op->reference}): ".($op->status === 'done' ? 'সম্পন্ন' : 'ব্যর্থ — '.$op->message));
    }
}
