<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Complaint;
use App\Models\Intake;
use App\Models\Order;
use App\Models\Partner;
use App\Services\Inventory;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const PAYMENT = ['bkash', 'nagad', 'rocket', 'bank', 'cash'];

    /** EM-11: couriers offered in the dropdown ("অন্যান্য" lets the user type a name). */
    public const COURIERS = ['স্টেডফাস্ট (Steadfast)', 'পাঠাও (Pathao)', 'রেডএক্স (RedX)', 'সুন্দরবন কুরিয়ার', 'এস.এ. পরিবহন'];

    public function store(Request $request, Inventory $inventory): JsonResponse
    {
        $request->merge(['phone' => Partner::normalizePhone($request->input('phone')) ?: null]);
        $v = $request->validate([
            'partnerId' => ['required', 'integer', 'exists:partners,id'],
            'intakeId' => ['nullable', 'integer', 'exists:intakes,id'],
            'parentId' => ['nullable', 'string', 'exists:orders,order_no'],
            'complaintId' => ['nullable', 'integer', 'exists:complaints,id'],
            'paid' => ['nullable', 'numeric', 'min:0'],
        ] + $this->rules(), ['phone.regex' => '১১ সংখ্যার সঠিক মোবাইল নম্বর দিন।']);

        // EM-01 add-on ("আরও বই পাঠান") and EM-14 replacement orders belong to the same partner.
        $parent = ! empty($v['parentId']) ? Order::query()->where('order_no', $v['parentId'])->first() : null;
        if ($parent && $parent->partner_id !== (int) $v['partnerId']) {
            $this->fail('parentId', 'মূল অর্ডারটি অন্য শিক্ষক/লাইব্রেরির।');
        }
        $complaint = ! empty($v['complaintId']) ? Complaint::query()->find($v['complaintId']) : null;
        if ($complaint && $complaint->partner_id !== (int) $v['partnerId']) {
            $this->fail('complaintId', 'অভিযোগটি অন্য শিক্ষক/লাইব্রেরির।');
        }

        $district = $this->district($v['division'], $v['district']);
        $upazila = $this->upazila($district, $v['upazila']);
        $books = $this->bookIds(array_column($v['items'], 'bookId'));
        $user = $request->user();

        [$order, $intake] = DB::transaction(function () use ($v, $district, $upazila, $books, $user, $inventory, $parent, $complaint) {
            $intake = null;
            if (! empty($v['intakeId'])) {
                $intake = Intake::query()->lockForUpdate()->findOrFail($v['intakeId']);
                if ($intake->status !== 'waiting') {
                    $this->fail('intakeId', 'এই অর্ডার রিসিভ থেকে আগেই অর্ডার করা হয়েছে বা বাতিল হয়েছে।');
                }
            }

            [$lines, $sub, $freeVal, $extra, $total] = $this->lines($v, $books);

            $order = Order::create([
                'order_no' => 'TMP-'.bin2hex(random_bytes(6)),
                'partner_id' => $v['partnerId'],
                'intake_id' => $intake?->id,
                'parent_id' => $parent?->id,
                'complaint_id' => $complaint?->id,
                'phone' => $v['phone'] ?? null,
                'address' => trim($v['address']),
                'district_id' => $district->id,
                'upazila_id' => $upazila->id,
                'payment_method' => $v['payment'],
                'delivery_type' => $v['delivery'],
                'status' => 'new',
                'subtotal' => $sub,
                'free_value' => $freeVal,
                'extra_discount' => $extra,
                'total' => $total,
                'note' => $v['note'] ?? null,
                'user_id' => $user->id,
            ]);
            $order->update(['order_no' => 'EM-'.(1000 + $order->id)]);
            $order->items()->createMany($lines);
            $order->history()->create(['status' => 'new', 'user_id' => $user->id, 'created_at' => $order->created_at]);

            $advance = min(round((float) ($v['paid'] ?? 0), 2), $total);
            if ($advance > 0) {
                $order->payments()->create(['amount' => $advance, 'method' => $v['payment'], 'note' => 'অগ্রিম', 'user_id' => $user->id, 'paid_at' => $order->created_at]);
            }

            $intake?->update(['status' => 'placed', 'order_id' => $order->id, 'processed_by' => $user->id, 'processed_at' => now()]);

            if ($complaint) {
                $from = $complaint->status;
                if ($from === 'open') {
                    $complaint->update(['status' => 'progress']);
                }
                $complaint->updates()->create([
                    'note' => "বদলি অর্ডার {$order->order_no} তৈরি হয়েছে (".bn($order->items()->sum('qty') + $order->items()->sum('courtesy_qty')).' কপি)।',
                    'from_status' => $from !== $complaint->status ? $from : null, 'to_status' => $from !== $complaint->status ? $complaint->status : null,
                    'order_id' => $order->id, 'user_id' => $user->id, 'created_at' => now(),
                ]);
            }

            // Deduct the website stock; "no stock" throws and rolls the whole order back.
            $inventory->deductOrder($order);

            return [$order, $intake];
        });

        $name = Partner::query()->whereKey($v['partnerId'])->value('name');
        ActivityLog::record("নতুন অর্ডার {$order->order_no} — {$name}, ৳".number_format((float) $order->total));

        $message = $order->order_no.' অর্ডার প্লেস হয়েছে';
        if ($order->stock_state === 'failed') {
            $message .= ' — কিন্তু ওয়েবসাইটের স্টক কাটা যায়নি, অর্ডার পেজ থেকে “আবার পাঠান” চাপুন';
        }

        return response()->json([
            'order' => $this->present($order),
            'intake' => $intake ? Present::intake($intake->load('items')) : null,
            'message' => $message,
            'warn' => $order->stock_state === 'failed',
            'redirect' => route('orders.show', $order),
        ], 201);
    }

    /**
     * EM-01: change the memo under the same order number while it is still
     * new/processing. Every saved change is kept as a revision.
     */
    public function update(Request $request, Order $order, Inventory $inventory): JsonResponse
    {
        $request->merge(['phone' => Partner::normalizePhone($request->input('phone')) ?: null]);
        $v = $request->validate($this->rules(), ['phone.regex' => '১১ সংখ্যার সঠিক মোবাইল নম্বর দিন।']);
        $district = $this->district($v['division'], $v['district']);
        $upazila = $this->upazila($district, $v['upazila']);
        $books = $this->bookIds(array_column($v['items'], 'bookId'));
        $user = $request->user();

        $result = DB::transaction(function () use ($order, $v, $district, $upazila, $books, $user, $inventory) {
            $order = Order::query()->lockForUpdate()->with('items.book')->findOrFail($order->id);
            if (! $order->editable()) {
                $this->fail('items', 'অর্ডারটি পাঠানো হয়ে গেছে বা বন্ধ — আর সম্পাদনা করা যাবে না। “আরও বই পাঠান” ব্যবহার করুন।');
            }
            [$lines, $sub, $freeVal, $extra, $total] = $this->lines($v, $books);

            $titles = Book::query()->whereIn('id', array_merge(array_column($lines, 'book_id'), $order->items->pluck('book_id')->all()))->pluck('title', 'id');
            $before = $order->items->keyBy('book_id');
            $after = collect($lines)->keyBy('book_id');
            $changes = [];
            foreach ($after as $b => $l) {
                $t = $titles[$b] ?? '?';
                $was = $before->get($b);
                if (! $was) {
                    $changes[] = "যোগ: {$t} × ".bn($l['qty']).($l['courtesy_qty'] ? ' + সৌজন্য '.bn($l['courtesy_qty']) : '');

                    continue;
                }
                if ($was->qty !== $l['qty']) {
                    $changes[] = "{$t}: কেনা ".bn($was->qty).' → '.bn($l['qty']).' কপি';
                }
                if ((float) $was->unit_price !== (float) $l['unit_price']) {
                    $changes[] = "{$t}: দর ".money($was->unit_price).' → '.money($l['unit_price']);
                }
                if ($was->courtesy_qty !== $l['courtesy_qty']) {
                    $changes[] = "{$t}: সৌজন্য ".bn($was->courtesy_qty).' → '.bn($l['courtesy_qty']);
                }
            }
            foreach ($before as $b => $was) {
                if (! $after->has($b)) {
                    $changes[] = 'বাদ: '.($titles[$b] ?? '?');
                }
            }
            if ((float) $order->extra_discount !== (float) $extra) {
                $changes[] = 'অতিরিক্ত ছাড় '.money($order->extra_discount).' → '.money($extra);
            }
            if (trim($v['address']) !== $order->address || $district->id !== $order->district_id || $upazila->id !== $order->upazila_id) {
                $changes[] = 'ঠিকানা বদল';
            }
            if ($v['delivery'] !== $order->delivery_type) {
                $changes[] = 'ডেলিভারি: '.label('delivery', $v['delivery']);
            }
            if ($v['payment'] !== $order->payment_method) {
                $changes[] = 'পেমেন্ট মাধ্যম: '.label('payment', $v['payment']);
            }
            if (($v['phone'] ?? null) !== $order->phone) {
                $changes[] = 'ফোন বদল';
            }
            if (($v['note'] ?? null) !== $order->note) {
                $changes[] = 'নোট বদল';
            }
            if (! $changes) {
                return null;
            }

            $oldTotal = (float) $order->total;
            $oldCopies = Inventory::orderCopies($order);
            $order->update([
                'phone' => $v['phone'] ?? null, 'address' => trim($v['address']), 'district_id' => $district->id, 'upazila_id' => $upazila->id,
                'payment_method' => $v['payment'], 'delivery_type' => $v['delivery'], 'note' => $v['note'] ?? null,
                'subtotal' => $sub, 'free_value' => $freeVal, 'extra_discount' => $extra, 'total' => $total,
                'revision' => $order->revision + 1,
            ]);
            $order->items()->delete();
            $order->items()->createMany($lines);
            $summary = implode(' · ', $changes);
            $order->revisions()->create(['summary' => $summary, 'old_total' => $oldTotal, 'new_total' => $total, 'user_id' => $user->id, 'created_at' => now()]);

            // Extra copies are deducted (no stock rolls the edit back), removed copies go back.
            $stockOk = $inventory->adjustOrder($order, $oldCopies);

            return [$order, $summary, $stockOk];
        });

        if ($result === null) {
            return response()->json(['message' => 'কোনো পরিবর্তন করা হয়নি', 'redirect' => route('orders.show', $order)]);
        }
        [$order, $summary, $stockOk] = $result;
        ActivityLog::record("{$order->order_no} সম্পাদনা — {$summary}");

        $over = $order->paidAmount() - (float) $order->total;
        $message = $over > 0
            ? "{$order->order_no} সংশোধিত — ".money($over).' বেশি পরিশোধিত আছে, সমন্বয় করুন'
            : "{$order->order_no} সংশোধিত — নতুন মোট ".money($order->total);
        if (! $stockOk) {
            $message .= ' — কিন্তু ওয়েবসাইটের স্টক সমন্বয় হয়নি, স্টক অংশ থেকে “আবার পাঠান” চাপুন';
        }

        return response()->json(['order' => $this->present($order), 'message' => $message, 'warn' => $over > 0 || ! $stockOk, 'redirect' => route('orders.show', $order)]);
    }

    /**
     * EM-09/10: only the allowed next steps (Order::NEXT). Cancelling (before shipping)
     * or marking a parcel returned (after shipping) needs a reason and gives the stock back.
     */
    public function status(Request $request, Order $order, Inventory $inventory): JsonResponse
    {
        $v = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $to = $v['status'];
        $reason = trim((string) ($v['reason'] ?? '')) ?: null;
        if ($order->status === $to) {
            return response()->json(['order' => $this->present($order), 'message' => 'অবস্থা একই আছে']);
        }
        if (! in_array($to, Order::NEXT[$order->status] ?? [], true)) {
            $this->fail('status', '“'.label('order', $order->status).'” থেকে “'.label('order', $to).'” করা যায় না।'
                .($order->isDead() ? ' নতুন অর্ডার করুন।' : (in_array($to, Order::DEAD, true) ? ($to === 'cancelled' ? ' পাঠানোর পর “রিটার্ন” ব্যবহার করুন।' : ' পাঠানোর আগে “বাতিল” ব্যবহার করুন।') : '')));
        }
        if (in_array($to, Order::DEAD, true) && ! $reason) {
            $this->fail('reason', $to === 'cancelled' ? 'বাতিলের কারণ লিখুন।' : 'রিটার্নের কারণ লিখুন।');
        }

        $this->moveTo($order, $to, $request->user()->id, $reason);
        ActivityLog::record("{$order->order_no} অবস্থা: ".label('order', $to).($reason ? " — {$reason}" : ''));

        $message = 'অবস্থা পরিবর্তন হয়েছে';
        if (in_array($to, Order::DEAD, true)) {
            $what = $to === 'cancelled' ? 'অর্ডার বাতিল' : 'অর্ডার রিটার্ন';
            $op = $inventory->restoreOrder($order);
            $message = $op ? ($op->status === 'done' ? "{$what} — স্টক ওয়েবসাইটে ফেরত গেছে" : "{$what} হয়েছে, কিন্তু স্টক ফেরত যায়নি: ".$op->message) : "{$what} হয়েছে";
            $paid = $order->paidAmount();
            if ($paid > 0) {
                $message .= ' · ক্লায়েন্টকে '.money($paid).' ফেরত দিতে হবে';
            }
        }

        return response()->json(['order' => $this->present($order), 'message' => $message, 'warn' => $order->stock_state === 'restore_failed']);
    }

    /** EM-09: the money paid on a cancelled/returned order was given back (a negative payment). */
    public function refund(Request $request, Order $order): JsonResponse
    {
        $amount = DB::transaction(function () use ($order, $request) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! $locked->isDead()) {
                $this->fail('amount', 'শুধু বাতিল বা রিটার্ন অর্ডারের টাকা ফেরত লেখা যায়।');
            }
            $amount = round($locked->paidAmount(), 2);
            if ($amount <= 0) {
                $this->fail('amount', 'ফেরত দেওয়ার মতো কোনো পরিশোধ নেই।');
            }
            $locked->payments()->create([
                'amount' => -$amount, 'method' => $locked->payment_method, 'note' => 'ফেরত',
                'user_id' => $request->user()->id, 'paid_at' => now(),
            ]);

            return $amount;
        });
        ActivityLog::record("{$order->order_no} টাকা ফেরত ".money($amount));

        return response()->json(['order' => $this->present($order), 'message' => 'ফেরত লেখা হয়েছে']);
    }

    public function payment(Request $request, Order $order): JsonResponse
    {
        $v = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', Rule::in(self::PAYMENT)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        if ($order->isDead()) {
            $this->fail('amount', 'বাতিল বা রিটার্ন অর্ডারে পেমেন্ট যুক্ত করা যায় না।');
        }

        DB::transaction(function () use ($order, $v, $request) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $due = $locked->dueAmount();
            if (round((float) $v['amount'], 2) > round($due, 2)) {
                $this->fail('amount', 'বকেয়ার চেয়ে বেশি দেওয়া যাবে না (৳'.number_format($due).')');
            }
            $locked->payments()->create([
                'amount' => round((float) $v['amount'], 2),
                'method' => $v['method'],
                'note' => $v['note'] ?? null,
                'user_id' => $request->user()->id,
                'paid_at' => now(),
            ]);
        });
        ActivityLog::record("{$order->order_no} পেমেন্ট ৳".number_format((float) $v['amount']));

        return response()->json(['order' => $this->present($order)]);
    }

    /** EM-11: courier from the list (or a typed name), tracking number, optionally mark shipped. */
    public function courier(Request $request, Order $order): JsonResponse
    {
        $v = $request->validate([
            'courier' => ['required', 'string', 'max:120'],
            'courierOther' => ['nullable', 'string', 'max:120'],
            'tracking' => ['nullable', 'string', 'max:120'],
            'ship' => ['nullable', 'boolean'],
        ], ['courier.required' => 'কুরিয়ার বাছাই করুন।']);
        $courier = $v['courier'] === '__other' ? trim((string) ($v['courierOther'] ?? '')) : $v['courier'];
        if ($courier === '') {
            $this->fail('courierOther', 'কুরিয়ারের নাম লিখুন।');
        }
        $tracking = trim((string) ($v['tracking'] ?? '')) ?: null;
        $order->update(['courier' => $courier, 'tracking_no' => $tracking]);
        ActivityLog::record("{$order->order_no} কুরিয়ার: {$courier}".($tracking ? " · {$tracking}" : ''));

        $message = 'কুরিয়ার তথ্য সংরক্ষণ হয়েছে';
        if (! empty($v['ship']) && in_array($order->status, ['new', 'processing'], true)) {
            if ($order->status === 'new') {
                $this->moveTo($order, 'processing', $request->user()->id);
            }
            $this->moveTo($order, 'shipped', $request->user()->id);
            ActivityLog::record("{$order->order_no} অবস্থা: ".label('order', 'shipped'));
            $message = 'কুরিয়ার তথ্য সংরক্ষণ হয়েছে — অর্ডার “পাঠানো হয়েছে”';
        }

        return response()->json(['order' => $this->present($order), 'message' => $message]);
    }

    /** "Steadfast থেকে আপডেট": ask Steadfast about every open order and move them along. */
    public function steadfastSync(Request $request, \App\Services\Steadfast $steadfast): JsonResponse
    {
        if (! $steadfast->configured()) {
            $this->fail('steadfast', 'Steadfast-এর API key core/.env-এ দেওয়া নেই (STEADFAST_API_KEY, STEADFAST_SECRET_KEY)।');
        }
        @set_time_limit(300);
        $s = $steadfast->sync($request->user()->id);
        if (! $s['checked']) {
            return response()->json(['message' => 'গত ৯০ দিনে খোলা কোনো অর্ডার নেই', 'summary' => $s]);
        }
        $parts = array_filter([
            $s['delivered'] ? bn($s['delivered']).'টি ডেলিভারড' : null,
            $s['shipped'] ? bn($s['shipped']).'টি পাঠানো হয়েছে' : null,
            $s['cancelled'] ? bn($s['cancelled']).'টি বাতিল' : null,
            $s['returned'] ? bn($s['returned']).'টি রিটার্ন' : null,
        ]);
        $message = bn($s['checked']).'টি অর্ডার দেখা হয়েছে — '.($parts ? implode(', ', $parts) : 'কোনো পরিবর্তন নেই')
            .($s['notFound'] ? ' · '.bn($s['notFound']).'টি Steadfast-এ নেই' : '');
        if ($s['checked'] === $s['notFound']) {
            $message = bn($s['checked']).'টি অর্ডারের একটিও Steadfast-এ পাওয়া যায়নি — Excel আপলোড হয়েছে তো? API key-ও দেখুন।';
        }

        return response()->json(['message' => $message, 'warn' => $s['checked'] === $s['notFound'], 'summary' => $s]);
    }

    private function moveTo(Order $order, string $status, int $userId, ?string $note = null): void
    {
        DB::transaction(function () use ($order, $status, $userId, $note) {
            $order->update(['status' => $status]);
            $order->history()->create(['status' => $status, 'note' => $note, 'user_id' => $userId, 'created_at' => now()]);
        });
    }

    /** Fields shared by a new order and an edit. */
    private function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.bookId' => ['required', 'string'],
            'items.*.qty' => ['required', 'integer', 'min:0', 'max:100000'],
            'items.*.price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'items.*.courtesy' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'extra' => ['nullable', 'numeric', 'min:0'],
            'address' => ['required', 'string', 'max:500'],
            'phone' => ['nullable', 'regex:/^01\d{9}$/'],
            'division' => ['required', 'string'],
            'district' => ['required', 'string'],
            'upazila' => ['required', 'string', 'max:80'],
            'payment' => ['required', Rule::in(self::PAYMENT)],
            'delivery' => ['required', Rule::in(['normal', 'consignment'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * qty = paid copies (priced); courtesy = free copies sent on top of them.
     *
     * @return array{0: array, 1: float, 2: float, 3: float, 4: float} lines, subtotal, courtesy value, extra discount, total
     */
    private function lines(array $v, array $books): array
    {
        $lines = [];
        $sub = $freeVal = 0.0;
        foreach ($v['items'] as $item) {
            $qty = (int) $item['qty'];
            $courtesy = (int) ($item['courtesy'] ?? 0);
            if ($qty + $courtesy === 0) {
                continue;
            }
            $price = round((float) $item['price'], 2);
            $sub += $price * $qty;
            $freeVal += $price * $courtesy;
            $lines[] = ['book_id' => $books[$item['bookId']], 'unit_price' => $price, 'qty' => $qty, 'courtesy_qty' => $courtesy, 'line_total' => $price * $qty];
        }
        if (! $lines) {
            $this->fail('items', 'অন্তত একটি বইয়ের কেনা বা সৌজন্য কপি দিন।');
        }
        $extra = min(round((float) ($v['extra'] ?? 0), 2), $sub);

        return [$lines, $sub, $freeVal, $extra, max(0, $sub - $extra)];
    }

    private function present(Order $order): array
    {
        Present::flush();

        return Present::order($order->fresh(['items', 'payments', 'history']));
    }
}
