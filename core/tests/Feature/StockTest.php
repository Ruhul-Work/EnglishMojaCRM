<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\District;
use App\Models\Order;
use App\Models\Partner;
use App\Models\Role;
use App\Models\StockOperation;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\SeedsBooks;
use Tests\TestCase;

/** englishmoja.com integration — always against Http::fake, never the live API. */
class StockTest extends TestCase
{
    use RefreshDatabase, SeedsBooks;

    private const API = 'https://shop.test/api/crm/v1/';

    private int $available = 100;

    /** reference|reason => operation_id, unique on the website. */
    private array $seen = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PermissionSeeder::class, ReferenceSeeder::class]);
        config([
            'services.englishmoja.url' => 'https://shop.test',
            'services.englishmoja.token' => 'test-token',
            'services.englishmoja.live_stock' => ['library' => true, 'teacher' => true],
            'services.englishmoja.op_prefix' => 'crm-test',
        ]);
        Http::preventStrayRequests();
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin', 'phone' => '01799999999', 'password' => 'secret-pass', 'is_active' => true,
            'role_id' => Role::query()->where('slug', Role::ADMIN)->value('id'),
        ]);
    }

    private function partner(): Partner
    {
        return Partner::create([
            'kind' => 'teacher', 'name' => 'করিম', 'phone' => '01711223344', 'institution' => 'স্কুল',
            'district_id' => District::resolve('ঢাকা', 'ঢাকা')->id,
        ]);
    }

    private function product(int $id, string $name, bool $active = true, bool $deleted = false): array
    {
        return ['main_product_id' => $id, 'product_code' => "EM{$id}_X", 'english_name' => $name, 'bangla_name' => $name,
            'current_price' => '500.00', 'mrp_price' => '550.00', 'is_active' => $active, 'is_deleted' => $deleted,
            'thumb_image_url' => "https://shop.test/{$id}.webp", 'stock_status' => 'in_stock', 'categories' => [['name' => 'Grammar']]];
    }

    /** A fake website with a deduct/restore ledger. */
    private function fakeShop(?\Closure $deduct = null): void
    {
        Http::fake([
            self::API.'products*' => Http::response(['status' => true, 'data' => [
                $this->product(1, 'NEED English Grammar'),
                $this->product(2, 'New Book'),
                $this->product(3, 'Deleted Book', false, true),
            ], 'meta' => ['has_more' => false, 'next_after_id' => null]]),
            self::API.'stock/check' => fn (Request $r) => Http::response(['status' => true, 'data' => array_map(fn ($id) => [
                'main_product_id' => $id, 'found' => true, 'code' => 'OK', 'stock_status' => 'in_stock',
                'current_stock' => $this->available, 'available_stock' => $this->available, 'can_order' => true,
            ], $r['product_ids'])]),
            self::API.'stock/deduct' => $deduct ?? fn (Request $r) => Http::response(['status' => true, 'replayed' => false, 'data' => [
                'operation_id' => $r['operation_id'],
                'items' => array_map(fn ($i) => ['main_product_id' => $i['product_id'], 'stock_before' => 100, 'stock_after' => 100 - $i['quantity'] - ($i['free_quantity'] ?? 0)], $r['items']),
            ], 'request_id' => 'req-1'], 201),
            // Same rules as the website's StockController@restoreStock.
            self::API.'stock/restore' => function (Request $r) {
                $cancel = $r['reason'] === 'cancellation';
                if (! in_array($r['reason'], ['cancellation', 'return_received'], true) || ($cancel && isset($r['items'])) || (! $cancel && empty($r['items']))) {
                    return Http::response(['status' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'invalid'], 422);
                }
                if ($cancel && str_contains($r['deduction_operation_id'], '-courtesy-')) {
                    return Http::response(['status' => false, 'code' => 'RESTORE_REASON_NOT_ALLOWED', 'message' => 'courtesy'], 409);
                }
                $key = $r['reference'].'|'.$r['reason'];
                if (isset($this->seen[$key]) && $this->seen[$key] !== $r['operation_id']) {
                    return Http::response(['status' => false, 'code' => 'OPERATION_CONFLICT', 'message' => 'used'], 409);
                }
                $this->seen[$key] = $r['operation_id'];

                return Http::response(['status' => true, 'data' => ['items' => []], 'request_id' => 'req-2'], 201);
            },
        ]);
    }

    private function orderPayload(Partner $p, array $items = [['bookId' => 'need', 'qty' => 8, 'price' => 500, 'courtesy' => 2]]): array
    {
        return ['partnerId' => $p->id, 'items' => $items, 'address' => 'ঢাকা', 'division' => 'ঢাকা', 'district' => 'ঢাকা', 'upazila' => 'ধানমন্ডি',
            'payment' => 'bkash', 'delivery' => 'normal'];
    }

    public function test_sync_links_existing_books_creates_new_ones_and_skips_deleted(): void
    {
        $this->seedBooks();
        $this->fakeShop();
        $this->actingAs($this->admin())->postJson('/api/stock/sync')->assertOk()->assertJsonPath('stats.total', 3);

        $need = Book::query()->where('code', 'need')->first();
        $this->assertSame(1, $need->product_id);
        $this->assertSame(100, $need->stock);
        $this->assertSame('Grammar', $need->category);
        $this->assertDatabaseHas('books', ['product_id' => 2, 'code' => 'em2-x', 'title' => 'New Book', 'is_active' => true]);
        $this->assertDatabaseMissing('books', ['product_id' => 3]);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_sync_needs_its_own_permission(): void
    {
        $this->fakeShop();
        $make = function (string $slug, array $perms): User {
            $role = Role::create(['slug' => $slug, 'name' => $slug, 'color' => 'blue']);
            $role->permissions()->sync(\App\Models\Permission::query()->whereIn('slug', $perms)->pluck('id'));

            return User::create(['name' => $slug, 'phone' => '0171'.random_int(1000000, 9999999), 'password' => 'secret-pass', 'role_id' => $role->id, 'is_active' => true]);
        };

        $syncer = $make('syncer', ['stock.sync']);
        $this->actingAs($syncer)->get('/books')->assertOk()->assertSee('ওয়েবসাইট থেকে সিঙ্ক')->assertDontSee('নতুন বই');
        $this->postJson('/api/stock/sync')->assertOk();
        $this->postJson('/api/books', ['title' => 'X', 'price' => 10])->assertForbidden();
        $this->get('/books/create')->assertForbidden();

        $editor = $make('editor', ['books.manage']);
        $this->actingAs($editor)->get('/books')->assertOk()->assertDontSee('ওয়েবসাইট থেকে সিঙ্ক');
        $this->postJson('/api/stock/sync')->assertForbidden();
        $this->postJson('/api/stock/refresh')->assertForbidden();
    }

    public function test_placing_an_order_deducts_paid_and_free_copies(): void
    {
        $this->seedBooks();
        $this->fakeShop();
        $this->actingAs($this->admin())->postJson('/api/stock/sync');

        $this->postJson('/api/orders', $this->orderPayload($this->partner()))->assertCreated()->assertJsonPath('warn', false);

        $order = Order::query()->firstOrFail();
        $this->assertSame('deducted', $order->stock_state);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'stock/deduct')
            && $r['operation_id'] === 'crm-test-order-'.$order->id.'-confirm'
            && $r['reference'] === 'crm-test-'.$order->order_no && $r['reason'] === 'order_confirmed'
            && $r['items'] === [['product_id' => 1, 'quantity' => 8, 'free_quantity' => 2]]);
        $this->assertSame(90, Book::query()->where('code', 'need')->value('stock'));
        $this->get('/orders/'.$order->order_no)->assertOk()->assertSee('ওয়েবসাইটের স্টক')->assertSee('রিটার্ন গ্রহণ');
    }

    public function test_not_enough_stock_blocks_the_order(): void
    {
        $this->seedBooks();
        $this->fakeShop();
        $this->actingAs($this->admin())->postJson('/api/stock/sync');
        $this->available = 5;

        $this->postJson('/api/orders', $this->orderPayload($this->partner()))->assertStatus(422)->assertJsonValidationErrors('items');
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, StockOperation::query()->count());
    }

    public function test_unlinked_books_cannot_be_ordered_while_stock_sync_is_on(): void
    {
        $this->seedBooks();
        $this->fakeShop();
        $this->actingAs($this->admin())->postJson('/api/orders', $this->orderPayload($this->partner()))->assertStatus(422);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_network_failure_keeps_the_order_and_retry_succeeds(): void
    {
        $this->seedBooks();
        $down = true;
        $this->fakeShop(function (Request $r) use (&$down) {
            return $down ? Http::response(['message' => 'Server Error'], 500)
                : Http::response(['status' => true, 'replayed' => false, 'data' => ['items' => []]], 201);
        });
        $this->actingAs($this->admin())->postJson('/api/stock/sync');

        $this->postJson('/api/orders', $this->orderPayload($this->partner()))->assertCreated()->assertJsonPath('warn', true);
        $order = Order::query()->firstOrFail();
        $this->assertSame('failed', $order->stock_state);
        $op = StockOperation::query()->firstOrFail();
        $this->assertSame('failed', $op->status);

        $down = false;
        $this->postJson('/api/stock/operations/'.$op->id.'/retry')->assertOk()->assertJsonPath('warn', false);
        $this->assertSame('deducted', $order->fresh()->stock_state);
        $this->assertSame(2, $op->fresh()->attempts);
        $this->getJson('/books/operations')->assertOk()->assertJsonPath('total', 1);
    }

    public function test_cancel_restores_stock_and_cannot_be_reopened(): void
    {
        $this->seedBooks();
        $this->fakeShop();
        $this->actingAs($this->admin())->postJson('/api/stock/sync');
        $this->postJson('/api/orders', $this->orderPayload($this->partner()))->assertCreated();
        $order = Order::query()->firstOrFail();

        $this->patchJson("/api/orders/{$order->order_no}/status", ['status' => 'cancelled', 'reason' => 'ক্লায়েন্ট বাতিল করেছেন'])->assertOk();
        $this->assertSame('restored', $order->fresh()->stock_state);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'stock/restore') && $r['reason'] === 'cancellation'
            && $r['deduction_operation_id'] === 'crm-test-order-'.$order->id.'-confirm' && ! isset($r['items']));

        $this->patchJson("/api/orders/{$order->order_no}/status", ['status' => 'new'])->assertStatus(422);
    }

    public function test_return_restores_only_what_was_sent(): void
    {
        $this->seedBooks();
        $this->fakeShop();
        $this->actingAs($this->admin())->postJson('/api/stock/sync');
        $this->postJson('/api/orders', $this->orderPayload($this->partner()))->assertCreated();
        $order = Order::query()->firstOrFail();
        $bookId = Book::query()->where('code', 'need')->value('id');

        $this->get("/orders/{$order->order_no}/return")->assertOk()->assertSee('রিটার্ন নিশ্চিত করুন');
        $this->postJson("/api/orders/{$order->order_no}/returns", ['items' => [$bookId => 11]])->assertStatus(422);
        $this->postJson("/api/orders/{$order->order_no}/returns", ['items' => [$bookId => 3]])->assertOk();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'stock/restore') && $r['reason'] === 'return_received'
            && $r['operation_id'] === 'crm-test-order-'.$order->id.'-return-1' && $r['items'] === [['product_id' => 1, 'quantity' => 3]]);
        $this->postJson("/api/orders/{$order->order_no}/returns", ['items' => [$bookId => 8]])->assertStatus(422);
    }

    public function test_write_off_only_logs_skipped_and_sends_nothing(): void
    {
        $this->seedBooks();
        config(['services.englishmoja.live_stock' => ['library' => false, 'teacher' => false]]);
        Http::fake();
        $this->actingAs($this->admin())->postJson('/api/orders', $this->orderPayload($this->partner()))->assertCreated();

        $this->assertSame('skipped', Order::query()->value('stock_state'));
        $this->assertSame('skipped', StockOperation::query()->value('status'));
        Http::assertNothingSent();
        $this->get('/books')->assertOk()->assertSee('Live stock module disabled')->assertDontSee('স্টক রিফ্রেশ');
    }

    public function test_live_stock_off_only_product_sync_talks_to_the_website(): void
    {
        $this->seedBooks();
        config(['services.englishmoja.live_stock' => ['library' => false, 'teacher' => false]]);
        $this->available = 0; // the website says "out of stock" — must not matter when off
        $this->fakeShop();
        $admin = $this->admin();

        // product sync still brings in new books, but no stock call
        $this->actingAs($admin)->postJson('/api/stock/sync')->assertOk()->assertJsonPath('stats.created', 1)->assertJsonPath('stats.stock', 0);
        $this->assertTrue(Book::query()->where('product_id', 2)->exists());

        $this->getJson('/stock/check?books=need')->assertOk()->assertJsonPath('enabled', false)->assertJsonPath('items', []);
        $this->postJson('/api/stock/refresh')->assertUnprocessable();
        $this->postJson('/api/orders', $this->orderPayload($this->partner()))->assertCreated(); // no stock check, no deduct
        $this->patchJson('/api/orders/EM-1001/status', ['status' => 'cancelled', 'reason' => 'ভুল'])->assertOk();
        $this->assertStringContainsString('স্টকে আছে', $this->getJson('/books/table')->assertOk()->json('html'));
        $this->get('/reports/books?csv=1')->assertOk();

        Http::assertNotSent(fn (Request $r) => ! str_contains($r->url(), '/products'));
    }

    public function test_library_switch_on_teacher_switch_off(): void
    {
        $this->seedBooks();
        config(['services.englishmoja.live_stock' => ['library' => true, 'teacher' => false]]);
        $this->fakeShop();
        $this->actingAs($this->admin())->postJson('/api/stock/sync')->assertOk();
        $teacher = $this->partner();
        $library = Partner::create(['kind' => 'library', 'name' => 'বইঘর', 'phone' => '01811223344', 'institution' => 'বইঘর',
            'district_id' => District::resolve('ঢাকা', 'ঢাকা')->id]);
        $stockCalls = fn () => collect(Http::recorded())->filter(fn ($x) => preg_match('~stock/(deduct|restore)$~', $x[0]->url()))->count();

        // Teacher: order and courtesy never touch the website stock.
        $this->postJson('/api/orders', $this->orderPayload($teacher))->assertCreated();
        $this->postJson('/api/courtesy', ['partnerId' => $teacher->id, 'items' => [['bookId' => 'need', 'qty' => 2]],
            'date' => now()->toDateString(), 'status' => 'sent'])->assertCreated();
        $this->patchJson('/api/orders/EM-1001/status', ['status' => 'cancelled', 'reason' => 'ভুল'])->assertOk();
        $this->assertSame('skipped', Order::query()->where('order_no', 'EM-1001')->value('stock_state'));
        $this->assertSame('skipped', \App\Models\CourtesyShipment::query()->value('stock_state'));
        $this->assertSame(0, $stockCalls());
        $this->getJson('/stock/check?books=need&kind=teacher')->assertOk()->assertJsonPath('enabled', false);

        // Library: deduct on order, restore on cancel.
        $this->getJson('/stock/check?books=need&kind=library')->assertOk()->assertJsonPath('enabled', true)->assertJsonPath('items.need.available', 100);
        $this->postJson('/api/orders', $this->orderPayload($library))->assertCreated();
        $no = Order::query()->where('partner_id', $library->id)->value('order_no');
        $this->assertSame('deducted', Order::query()->where('order_no', $no)->value('stock_state'));

        // Library and teacher orders are both editable while new/processing.
        $this->assertTrue(Order::query()->where('order_no', $no)->first()->editable());
        $this->get("/orders/{$no}/edit")->assertOk();
        $this->patchJson("/api/orders/{$no}/status", ['status' => 'cancelled', 'reason' => 'ভুল'])->assertOk();
        $this->assertSame('restored', Order::query()->where('order_no', $no)->value('stock_state'));
        $this->assertSame(2, $stockCalls());
        $this->get('/books')->assertOk()->assertSee('স্টক রিফ্রেশ');
    }

    public function test_courtesy_deducts_stock_and_form_stock_check_works(): void
    {
        $this->seedBooks();
        $this->fakeShop();
        $this->actingAs($this->admin())->postJson('/api/stock/sync');

        $this->getJson('/stock/check?books=need,text-vocab')->assertOk()
            ->assertJsonPath('items.need.available', 100)->assertJsonPath('items.text-vocab.linked', false);

        $this->postJson('/api/courtesy', ['partnerId' => $this->partner()->id, 'items' => [['bookId' => 'need', 'qty' => 2]],
            'date' => now()->toDateString(), 'status' => 'sent'])->assertCreated();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'stock/deduct') && $r['reason'] === 'courtesy_sent'
            && $r['items'] === [['product_id' => 1, 'quantity' => 2, 'free_quantity' => 0]]);
        $this->get('/books?tab=ops')->assertOk()->assertSee('স্টক লগ');
    }

    public function test_courtesy_edit_adjusts_stock_and_delete_gives_it_back(): void
    {
        $this->seedBooks();
        $this->fakeShop();
        $this->actingAs($this->admin())->postJson('/api/stock/sync');
        $teacher = $this->partner();
        $form = fn (int $qty) => ['partnerId' => $teacher->id, 'items' => [['bookId' => 'need', 'qty' => $qty]], 'date' => now()->toDateString(), 'status' => 'sent'];

        $id = $this->postJson('/api/courtesy', $form(2))->assertCreated()->json('courtesy.id');
        $this->get("/courtesy/{$id}/edit")->assertOk()->assertSee('সৌজন্য কপি সংশোধন');

        // 2 → 5: three more copies are deducted.
        $this->putJson("/api/courtesy/{$id}", $form(5))->assertOk()->assertJsonPath('warn', null);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'stock/deduct') && str_contains($r['operation_id'], '-edit-')
            && $r['items'] === [['product_id' => 1, 'quantity' => 3, 'free_quantity' => 0]]);

        // 5 → 1: four copies go back, newest deduction first (3 from the edit, 1 from the original).
        $this->putJson("/api/courtesy/{$id}", $form(1))->assertOk();
        $restores = StockOperation::query()->where('kind', 'restore')->get();
        $this->assertCount(2, $restores);
        $this->assertEqualsCanonicalizing([3, 1], $restores->map(fn ($o) => $o->items[0]['quantity'])->all());
        $this->assertSame(1, (int) \App\Models\CourtesyItem::query()->sum('qty'));

        // Delete: the one copy still held is given back in full, then the entry is gone.
        $this->deleteJson("/api/courtesy/{$id}")->assertOk();
        $this->assertDatabaseMissing('courtesy_shipments', ['id' => $id]);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'stock/restore') && str_contains($r['operation_id'], '-delete-')
            && $r['deduction_operation_id'] === 'crm-test-courtesy-'.$id.'-sent' && $r['reason'] === 'return_received'
            && $r['items'] === [['product_id' => 1, 'quantity' => 1]]);
        // Courtesy copies never use "cancellation" (the website only allows it for orders).
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), 'stock/restore') && $r['reason'] === 'cancellation');
        $this->assertSame(0, StockOperation::query()->where('status', 'failed')->count());
    }

    public function test_admin_intake_goes_straight_to_the_order_form(): void
    {
        $this->seedBooks();
        $res = $this->actingAs($this->admin())->postJson('/api/intakes', ['partnerId' => $this->partner()->id, 'items' => [['bookId' => 'need', 'qty' => 5]]])
            ->assertCreated();
        $this->assertStringContainsString('/orders/new?intake=', $res->json('redirect'));
        $this->get($res->json('redirect'))->assertOk();
    }

    public function test_order_edit_before_shipping_adjusts_stock_and_keeps_the_number(): void
    {
        $this->seedBooks();
        $this->fakeShop();
        $this->actingAs($this->admin())->postJson('/api/stock/sync');
        $p = $this->partner();
        $this->postJson('/api/orders', $this->orderPayload($p))->assertCreated();
        $order = Order::query()->firstOrFail();

        // 8 + 2 → 10 + 2: two more paid copies are deducted under the same order number.
        $this->putJson("/api/orders/{$order->order_no}", $this->orderPayload($p, [['bookId' => 'need', 'qty' => 10, 'price' => 500, 'courtesy' => 2]]))->assertOk();
        $order->refresh();
        $this->assertSame('EM-1001', $order->order_no);
        $this->assertSame(1, $order->revision);
        $this->assertSame(5000.0, (float) $order->total);
        $this->assertStringContainsString('৮ → ১০', $order->revisions()->first()->summary);
        $edit = StockOperation::query()->where('kind', 'deduct')->where('operation_id', 'like', '%-edit-%')->firstOrFail();
        $this->assertSame([['book_id' => $edit->items[0]['book_id'], 'product_id' => 1, 'quantity' => 2, 'free_quantity' => 0]], $edit->items);

        // 10 + 2 → 5 + 1: six copies go back, newest deduction first.
        $this->putJson("/api/orders/{$order->order_no}", $this->orderPayload($p, [['bookId' => 'need', 'qty' => 5, 'price' => 500, 'courtesy' => 1]]))->assertOk();
        $back = StockOperation::query()->where('kind', 'restore')->orderBy('id')->get();
        $this->assertSame([2, 4], $back->map(fn ($op) => $op->items[0]['quantity'])->all());
        $this->assertSame($edit->operation_id, $back[0]->deduction_operation_id);
        $this->assertSame(2, $order->fresh()->revision);

        // Cancelling gives back every deduction; a shipped order cannot be edited.
        $this->patchJson("/api/orders/{$order->order_no}/status", ['status' => 'cancelled', 'reason' => 'ভুল অর্ডার'])->assertOk();
        $this->assertSame(2, StockOperation::query()->where('reason', 'cancellation')->where('status', 'done')->count());
        $this->assertSame('restored', $order->fresh()->stock_state);

        $this->postJson('/api/orders', $this->orderPayload($p))->assertCreated();
        $second = Order::query()->latest('id')->firstOrFail();
        $this->patchJson("/api/orders/{$second->order_no}/courier", ['courier' => 'পাঠাও (Pathao)', 'tracking' => 'PT-1', 'ship' => true])->assertOk();
        $this->assertSame('shipped', $second->fresh()->status);
        $this->assertSame(['new', 'processing', 'shipped'], $second->history()->pluck('status')->all());
        $this->putJson("/api/orders/{$second->order_no}", $this->orderPayload($p))->assertStatus(422);
    }

    public function test_status_rules_return_reason_and_refund(): void
    {
        $this->seedBooks();
        $this->fakeShop();
        $this->actingAs($this->admin())->postJson('/api/stock/sync');
        $p = $this->partner();
        $this->postJson('/api/orders', $this->orderPayload($p) + ['paid' => 1000])->assertCreated();
        $order = Order::query()->firstOrFail();
        $url = "/api/orders/{$order->order_no}/status";

        $this->patchJson($url, ['status' => 'shipped'])->assertStatus(422);          // must go through processing
        $this->patchJson($url, ['status' => 'returned', 'reason' => 'x'])->assertStatus(422); // return only after shipping
        $this->patchJson($url, ['status' => 'processing'])->assertOk();
        $this->patchJson($url, ['status' => 'shipped'])->assertOk();
        $this->patchJson($url, ['status' => 'cancelled', 'reason' => 'x'])->assertStatus(422); // cancel only before shipping
        $this->patchJson($url, ['status' => 'returned'])->assertStatus(422)->assertJsonValidationErrors('reason');
        $this->patchJson($url, ['status' => 'returned', 'reason' => 'পার্সেল ফেরত এসেছে'])->assertOk();

        $order->refresh();
        $this->assertSame('returned', $order->status);
        $this->assertSame('পার্সেল ফেরত এসেছে', $order->history->last()->note);
        $this->assertSame('restored', $order->stock_state);
        $this->assertSame('refund', $order->payState());
        $this->assertSame(0, Order::query()->live()->count());
        $this->patchJson($url, ['status' => 'delivered'])->assertStatus(422);
        $this->postJson("/api/orders/{$order->order_no}/payments", ['amount' => 10, 'method' => 'cash'])->assertStatus(422);

        $this->postJson("/api/orders/{$order->order_no}/refund")->assertOk();
        $this->assertSame(0.0, $order->fresh()->paidAmount());
        $this->assertSame('na', $order->fresh()->payState());
        $this->postJson("/api/orders/{$order->order_no}/refund")->assertStatus(422);
        $this->get("/orders/{$order->order_no}")->assertOk()->assertSee('পার্সেল ফেরত এসেছে');
    }

    public function test_more_books_order_links_to_its_parent(): void
    {
        $this->seedBooks();
        $this->fakeShop();
        $this->actingAs($this->admin())->postJson('/api/stock/sync');
        $p = $this->partner();
        $this->postJson('/api/orders', $this->orderPayload($p))->assertCreated();
        $this->postJson('/api/orders', $this->orderPayload($p) + ['parentId' => 'EM-1001'])->assertCreated();

        $addon = Order::query()->where('order_no', 'EM-1002')->firstOrFail();
        $this->assertSame('EM-1001', $addon->parent->order_no);
        $this->get('/orders/EM-1001')->assertOk()->assertSee('EM-1002');
        $this->get('/orders/EM-1002')->assertOk()->assertSee('EM-1001');
    }
}
