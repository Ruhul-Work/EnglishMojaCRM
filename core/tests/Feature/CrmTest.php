<?php

namespace Tests\Feature;

use App\Models\Call;
use App\Models\Intake;
use App\Models\Order;
use App\Models\Partner;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\SeedsBooks;
use Tests\TestCase;

class CrmTest extends TestCase
{
    use RefreshDatabase, SeedsBooks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PermissionSeeder::class, ReferenceSeeder::class]);
        $this->seedBooks();
    }

    private function user(string $role, array $attrs = []): User
    {
        return User::create($attrs + [
            'name' => 'Test '.$role,
            'phone' => '017'.random_int(10000000, 99999999),
            'password' => 'secret-pass',
            'role_id' => Role::query()->where('slug', $role)->value('id'),
            'is_active' => true,
        ]);
    }

    private function partner(string $kind = 'teacher', string $phone = '01711223344'): Partner
    {
        return Partner::create([
            'kind' => $kind, 'name' => 'করিম', 'phone' => $phone, 'institution' => 'স্কুল',
            'district_id' => \App\Models\District::resolve('ঢাকা', 'ঢাকা')->id,
        ]);
    }

    private function orderPayload(Partner $p, array $extra = []): array
    {
        return $extra + [
            'partnerId' => $p->id,
            'items' => [['bookId' => 'need', 'qty' => 9, 'price' => 500, 'courtesy' => 1]],
            'extra' => 100, 'paid' => 1000, 'address' => 'ঢাকা', 'phone' => '01711223344',
            'division' => 'ঢাকা', 'district' => 'ঢাকা', 'upazila' => 'ধানমন্ডি', 'payment' => 'bkash', 'delivery' => 'normal',
        ];
    }

    public function test_guests_are_sent_to_login_and_there_is_no_registration(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('লগইন করুন');
        $this->get('/register')->assertNotFound();
        $this->getJson('/orders/table')->assertUnauthorized();
    }

    public function test_staff_can_log_in_with_phone_or_email(): void
    {
        $this->user('admin', ['phone' => '01700000009', 'email' => 'boss@example.com']);

        $this->post('/login', ['login' => '01700000009', 'password' => 'secret-pass'])->assertRedirect('/');
        $this->post('/logout');
        $this->post('/login', ['login' => 'BOSS@example.com', 'password' => 'secret-pass'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_staff_can_log_in_with_username_set_by_admin(): void
    {
        $admin = $this->user('admin');
        $role = Role::query()->where('slug', 'communication')->value('id');
        $this->actingAs($admin)->postJson('/api/staff', ['name' => 'রহিম', 'username' => 'Rahim.Ahmed', 'phone' => '01811111111', 'roleId' => $role, 'password' => 'secret-pass'])->assertCreated();
        $this->postJson('/api/staff', ['name' => 'X', 'username' => 'rahim.ahmed', 'phone' => '01822222222', 'roleId' => $role, 'password' => 'secret-pass'])->assertJsonValidationErrors('username');
        $this->postJson('/api/staff', ['name' => 'Y', 'username' => '12345', 'phone' => '01833333333', 'roleId' => $role, 'password' => 'secret-pass'])->assertJsonValidationErrors('username');
        $this->post('/logout');

        $this->post('/login', ['login' => 'RAHIM.AHMED', 'password' => 'secret-pass'])->assertRedirect('/');
        $this->assertSame('rahim.ahmed', auth()->user()->username);
        $this->get('/calls')->assertOk();
        $this->get('/orders')->assertForbidden();
    }

    public function test_wrong_password_and_inactive_accounts_are_rejected(): void
    {
        $this->user('admin', ['phone' => '01700000009']);
        $this->user('admin', ['phone' => '01700000008', 'is_active' => false]);

        $this->post('/login', ['login' => '01700000009', 'password' => 'nope'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => '01700000008', 'password' => 'secret-pass'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_deactivated_user_is_signed_out_on_next_request(): void
    {
        $user = $this->user('communication');
        $this->actingAs($user)->getJson('/calls/table')->assertOk();
        $user->update(['is_active' => false]);
        $this->actingAs($user->fresh())->getJson('/calls/table')->assertUnauthorized();
    }

    public function test_communication_role_cannot_create_orders_or_manage_staff(): void
    {
        $comm = $this->user('communication');
        $this->actingAs($comm)->postJson('/api/orders', [])->assertForbidden();
        $this->actingAs($comm)->postJson('/api/staff', [])->assertForbidden();
        $this->actingAs($comm)->postJson('/api/roles', [])->assertForbidden();
        $this->actingAs($comm)->getJson('/orders/table')->assertForbidden();
        $this->actingAs($comm)->getJson('/staff/table')->assertForbidden();
    }

    public function test_communication_role_does_not_see_money(): void
    {
        $admin = $this->user('admin');
        $p = $this->partner();
        $this->actingAs($admin)->postJson('/api/orders', $this->orderPayload($p))->assertCreated();

        $this->actingAs($admin)->get("/partners/{$p->id}")->assertOk()->assertSee('৳৪,৪০০');
        $comm = $this->user('communication');
        $this->actingAs($comm)->get("/partners/{$p->id}")->assertOk()->assertDontSee('৳৪,৪০০')->assertDontSee('মোট কেনা');
        $this->actingAs($comm)->getJson("/partners/{$p->id}/orders")->assertForbidden();
        $this->actingAs($comm)->getJson('/partners/table?kind=teacher')->assertOk()->assertJsonPath('total', 1)
            ->assertDontSee('বকেয়া');
    }

    public function test_order_totals_are_computed_on_the_server_and_intake_is_marked_placed(): void
    {
        $admin = $this->user('admin');
        $p = $this->partner();
        $intake = Intake::create(['partner_id' => $p->id, 'status' => 'waiting', 'user_id' => $admin->id]);

        $res = $this->actingAs($admin)->postJson('/api/orders', $this->orderPayload($p, ['intakeId' => $intake->id]))->assertCreated();

        $res->assertJsonPath('order.id', 'EM-1001')
            ->assertJsonPath('order.extra', 100)
            ->assertJsonPath('order.payments.0.amount', 1000)
            ->assertJsonPath('intake.status', 'placed')
            ->assertJsonPath('redirect', route('orders.show', 'EM-1001'));
        // 9 paid x 500 = 4500 (the 1 courtesy copy is free, on top), minus 100 extra discount
        $this->assertEquals(4400, Order::first()->total);
        // the same intake cannot be turned into a second order
        $this->actingAs($admin)->postJson('/api/orders', $this->orderPayload($p, ['intakeId' => $intake->id]))->assertUnprocessable();
    }

    public function test_courtesy_copies_go_on_top_of_paid_copies(): void
    {
        $admin = $this->user('admin');
        $p = $this->partner();
        $this->actingAs($admin)->postJson('/api/orders', $this->orderPayload($p, ['extra' => 0, 'paid' => 0, 'items' => [
            ['bookId' => 'need', 'qty' => 30, 'price' => 500, 'courtesy' => 3],
            ['bookId' => 'need', 'qty' => 0, 'price' => 500, 'courtesy' => 0],
        ]]))->assertCreated();

        $o = Order::query()->with('items')->firstOrFail();
        $this->assertCount(1, $o->items);
        $this->assertSame(30, $o->items[0]->qty);
        $this->assertSame(3, $o->items[0]->courtesy_qty);
        $this->assertEquals(15000, $o->subtotal);
        $this->assertEquals(15000, $o->total);
        $this->assertEquals(1500, $o->free_value);
        $this->actingAs($admin)->get('/orders/'.$o->order_no.'/invoice')->assertOk()
            ->assertSee('সৌজন্য কপি (৩টি)')->assertSee('বিনামূল্যে')->assertSee('English Moja')->assertDontSee('ফ্রি');

        $this->actingAs($admin)->postJson('/api/orders', $this->orderPayload($p, ['items' => [['bookId' => 'need', 'qty' => 0, 'price' => 500, 'courtesy' => 0]]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items');
    }

    public function test_intake_keeps_the_courtesy_copies_asked_for(): void
    {
        $admin = $this->user('admin');
        $p = $this->partner();
        $id = $this->actingAs($admin)->postJson('/api/intakes', ['partnerId' => $p->id, 'items' => [['bookId' => 'need', 'qty' => 20, 'courtesy' => 2]]])
            ->assertCreated()->assertJsonPath('intake.items.0.courtesy', 2)->json('intake.id');

        $this->assertStringContainsString('+ সৌজন্য ২', $this->actingAs($admin)->getJson('/intake/table?tab=waiting')->assertOk()->json('html'));
        $this->actingAs($admin)->get('/orders/new?intake='.$id)->assertOk()->assertSee('সৌজন্য চাওয়া হয়েছে ২ কপি')
            ->assertSee('&quot;courtesy&quot;:2', false);
    }

    public function test_courtesy_given_with_an_order_shows_in_courtesy_tracking_once(): void
    {
        $admin = $this->user('admin');
        $p = $this->partner();
        $this->actingAs($admin)->postJson('/api/courtesy', ['partnerId' => $p->id, 'items' => [['bookId' => 'need', 'qty' => 2]], 'date' => now()->toDateString(), 'status' => 'sent'])->assertCreated();
        $this->actingAs($admin)->postJson('/api/orders', $this->orderPayload($p, ['items' => [['bookId' => 'need', 'qty' => 10, 'price' => 500, 'courtesy' => 3]]]))->assertCreated();

        $list = $this->actingAs($admin)->getJson('/courtesy/table')->assertOk()->assertJsonPath('total', 2)->json('html');
        $this->assertStringContainsString('অর্ডারের সাথে · EM-1001', $list);
        $this->assertStringContainsString('আলাদা নমুনা', $list);
        $this->actingAs($admin)->getJson('/courtesy/table?source=order')->assertJsonPath('total', 1);
        $this->actingAs($admin)->getJson('/courtesy/table?q=EM-1001')->assertJsonPath('total', 1);
        $this->actingAs($admin)->get('/courtesy')->assertOk()->assertSee('৫ কপি');
        $this->actingAs($admin)->get("/partners/{$p->id}")->assertOk()->assertSee('৩ কপি অর্ডারের সাথে');

        // ratio counts paid copies only: 10 bought for 5 courtesy
        $this->assertSame(5, \App\Support\PartnerStats::for($p->id)->courtesy);
        $this->assertSame(10, \App\Support\PartnerStats::for($p->id)->copies);

        // a cancelled order's courtesy copies drop out
        $this->actingAs($admin)->patchJson('/api/orders/EM-1001/status', ['status' => 'cancelled', 'reason' => 'ক্লায়েন্ট বাতিল করেছেন'])->assertOk();
        $this->actingAs($admin)->getJson('/courtesy/table')->assertJsonPath('total', 1);
    }

    public function test_payment_cannot_exceed_the_due_amount(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->postJson('/api/orders', $this->orderPayload($this->partner()))->assertCreated();

        $this->actingAs($admin)->postJson('/api/orders/EM-1001/payments', ['amount' => 999999, 'method' => 'cash'])->assertUnprocessable();
        $this->actingAs($admin)->postJson('/api/orders/EM-1001/payments', ['amount' => 3400, 'method' => 'cash'])->assertOk();
        $this->assertEquals(0, Order::first()->dueAmount());
    }

    public function test_custom_role_permissions_are_enforced(): void
    {
        $admin = $this->user('admin');
        $role = $this->actingAs($admin)->postJson('/api/roles', ['name' => 'Accounts', 'permissions' => ['orders.view']])
            ->assertCreated()->json('role');
        $acc = $this->user($role['slug']);

        $this->actingAs($acc)->get('/orders')->assertOk();
        $this->actingAs($acc)->get('/calls')->assertForbidden();
        $this->actingAs($acc)->postJson('/api/calls', [])->assertForbidden();
    }

    public function test_last_admin_cannot_be_demoted_and_system_roles_cannot_be_deleted(): void
    {
        $admin = $this->user('admin');
        $other = $this->user('admin');
        $other->update(['is_active' => false]);
        $comm = Role::query()->where('slug', 'communication')->first();

        $this->actingAs($admin)->patchJson("/api/staff/{$admin->id}/toggle")->assertUnprocessable();
        $this->actingAs($admin)->deleteJson("/api/roles/{$comm->id}")->assertUnprocessable();
    }

    public function test_duplicate_partner_phone_is_rejected(): void
    {
        $admin = $this->user('admin');
        $this->partner();
        $this->actingAs($admin)->postJson('/api/partners', [
            'kind' => 'teacher', 'name' => 'x', 'phone' => '+880 1711-223344', 'institution' => 'y', 'division' => 'ঢাকা', 'district' => 'ঢাকা',
        ])->assertUnprocessable()->assertJsonValidationErrors('phone');
    }

    public function test_every_page_and_table_renders_for_admin(): void
    {
        $admin = $this->user('admin');
        $p = $this->partner('library');
        $t = $this->partner('teacher', '01811223344');
        $this->actingAs($admin)->postJson('/api/orders', $this->orderPayload($p))->assertCreated();
        $this->actingAs($admin)->postJson('/api/calls', ['partnerId' => $t->id, 'channel' => 'phone', 'direction' => 'in', 'note' => 'কথা হলো', 'followUp' => now()->toDateString()])->assertCreated();
        $this->actingAs($admin)->postJson('/api/courtesy', ['partnerId' => $t->id, 'items' => [['bookId' => 'need', 'qty' => 2]], 'date' => now()->toDateString(), 'status' => 'sent'])->assertCreated();
        $this->actingAs($admin)->postJson('/api/complaints', ['partnerId' => $p->id, 'orderId' => 'EM-1001', 'subject' => 'কভার ছেঁড়া', 'priority' => 'high'])->assertCreated();
        $b = $this->actingAs($admin)->postJson('/api/broadcasts', ['title' => 'নতুন বই', 'message' => 'হ্যালো {নাম}', 'recipients' => [$t->id]])->assertCreated()->json('redirect');
        $intake = $this->actingAs($admin)->postJson('/api/intakes', ['partnerId' => $t->id, 'items' => [['bookId' => 'need', 'qty' => 5]]])->assertCreated()->json('intake.id');
        $tOrder = $this->actingAs($admin)->postJson('/api/orders', $this->orderPayload($t))->assertCreated()->json('order.id'); // teacher order: editable

        foreach (config('crm.nav') as $n) {
            $this->actingAs($admin)->get(route($n['route']))->assertOk();
        }
        foreach ([
            "/partners/{$p->id}", "/partners/{$t->id}?tab=orders", "/partners/{$t->id}?tab=courtesy", "/partners/{$t->id}?tab=calls", "/partners/{$t->id}?tab=info",
            '/orders/EM-1001', '/orders/EM-1001/invoice', '/orders/EM-1001/edit', "/orders/{$tOrder}/edit", '/orders/new?parent=EM-1001', '/orders/new?complaint=1', '/orders/new?mode=courtesy', "/orders/new?intake={$intake}", "/orders/new?partner={$p->id}",
            "/calls?partner={$t->id}", '/calls/lookup?q=0171', '/calls/lookup?q=01999999999', '/calls/lookup', "/calls/panel/{$t->id}",
            '/teachers/whatsapp', '/teachers/whatsapp/audience?classes=', $b, '/courtesy?tab=ratio', '/reports/sales?months=12', '/reports/top-partners?kind=library',
            '/reports/geography?kind=library', "/partners/{$p->id}/export", '/reports/books?preset=this', '/reports/dues?kind=library', '/reports/courtesy?from=2026-01-01&to=2026-12-31', '/reports/staff', '/reports/top-partners?preset=year&kind=library',
            '/reports/sales?csv=1', '/reports/books?csv=1', '/reports/dues?csv=1', '/reports/courtesy?csv=1', '/reports/geography?csv=1', '/reports/top-partners?csv=1', '/reports/staff?csv=1',
            // modals
            '/intake/create', "/partners/create?kind=library", "/partners/{$p->id}/edit", "/partners/{$t->id}/whatsapp", '/courtesy/create', '/complaints/create',
            '/complaints/1/edit', '/books/create', '/books/1/edit', '/staff/create', "/staff/{$admin->id}/edit", '/roles/create', '/roles/1/edit', '/account/password',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        foreach ([
            '/calls/table?pending=1', '/intake/table?status=all', '/orders/table?pay=partial&sort=due', '/partners/table?kind=library&division=ঢাকা',
            '/partners/table?kind=teacher&sort=courtesy&dir=asc', "/partners/{$t->id}/calls", "/partners/{$t->id}/courtesy", "/partners/{$p->id}/orders",
            '/courtesy/table?q=NEED', '/courtesy/ratio?tag=only', '/complaints/table?tab=all', '/reports/sales/books', '/reports/top-partners/table',
            '/reports/geography/districts?empty=1', '/books/table?sort=sold', '/staff/table', '/staff/activity', '/teachers/whatsapp/history',
            '/search?q=করিম', '/search/partners?q=0171', '/search/orders?partner='.$p->id,
        ] as $url) {
            $this->actingAs($admin)->getJson($url)->assertOk();
        }
        $this->actingAs($admin)->getJson('/orders/table?q=EM-1001')->assertJsonPath('total', 1);
        $this->actingAs($admin)->get('/orders/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->actingAs($admin)->get('/orders/EM-9999')->assertNotFound();
        $this->actingAs($admin)->get('/partners/99999')->assertNotFound();
    }

    public function test_courier_report_filters_and_exports_steadfast_sheet(): void
    {
        $admin = $this->user('admin');
        $p = $this->partner();
        $p->update(['email' => 'karim@example.com']);
        $this->actingAs($admin)->postJson('/api/orders', $this->orderPayload($p, ['address' => 'মিরপুর ১০', 'note' => "দুপুরে\nকল দিন"]))->assertCreated(); // 4400 − 1000 paid
        $this->postJson('/api/orders', $this->orderPayload($p, ['paid' => 4400]))->assertCreated();
        $this->postJson('/api/orders', $this->orderPayload($p, ['paid' => 0]))->assertCreated();
        $this->patchJson('/api/orders/EM-1003/status', ['status' => 'cancelled', 'reason' => 'ভুল অর্ডার'])->assertOk();

        $this->get('/reports/courier')->assertOk()->assertSee('Steadfast Excel');
        $range = 'from='.now()->subDay()->toDateString().'&to='.now()->toDateString();
        $this->getJson('/reports/courier/table?'.$range)->assertJsonPath('total', 2); // cancelled left out
        $this->getJson('/reports/courier/table?status=cancelled')->assertJsonPath('total', 1);
        $this->getJson('/reports/courier/table?pay=due')->assertJsonPath('total', 1);
        $this->getJson('/reports/courier/table?pay=paid')->assertJsonPath('total', 1);
        $this->getJson('/reports/courier/table?from=2020-01-01&to=2020-01-31')->assertJsonPath('total', 0);

        $res = $this->get('/reports/courier/export?pay=due&'.$range)->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $rows = $this->readXlsx($res->getContent());
        $this->assertSame(['Invoice', 'Name', 'Address', 'Phone', 'Amount', 'Note', 'Lot', 'Delivery Type', 'Contact Name', 'Contact Phone'], $rows[0]);
        // phone stays text (leading 0 kept), amount is a number, Lot left empty
        $this->assertSame(['s:EM-1001', 's:করিম', 's:মিরপুর ১০, ধানমন্ডি, ঢাকা', 's:01711223344', 'n:3400', 's:দুপুরে কল দিন', '-', 's:Home', 's:English Moja', 's:01894539910'], $rows[1]);
        $this->assertCount(2, $rows);
    }

    public function test_steadfast_sync_moves_orders_by_courier_status(): void
    {
        $admin = $this->user('admin');
        $p = $this->partner();
        $this->actingAs($admin)->postJson('/api/courier/steadfast-sync')->assertUnprocessable(); // no keys yet

        config(['services.steadfast.url' => 'https://sf.test/api/v1', 'services.steadfast.api_key' => 'k1', 'services.steadfast.secret_key' => 's1']);
        Http::preventStrayRequests();
        foreach (range(1, 6) as $i) {
            $this->postJson('/api/orders', $this->orderPayload($p))->assertCreated(); // 4400, 1000 paid
        }
        $this->patchJson('/api/orders/EM-1004/status', ['status' => 'processing'])->assertOk();
        $this->patchJson('/api/orders/EM-1004/status', ['status' => 'shipped'])->assertOk();
        $sf = ['EM-1001' => 'delivered', 'EM-1002' => 'in_review', 'EM-1003' => 'cancelled', 'EM-1004' => 'cancelled', 'EM-1006' => 'partial_delivered'];
        Http::fake(function (\Illuminate\Http\Client\Request $r) use ($sf) {
            $no = rawurldecode(basename(parse_url($r->url(), PHP_URL_PATH)));

            return isset($sf[$no]) ? Http::response(['status' => 200, 'delivery_status' => $sf[$no]]) : Http::response(['status' => 404, 'message' => 'Consignment not found'], 404);
        });

        // Cancel/return from Steadfast only changes the status: stock is never sent back to the website.
        config(['services.englishmoja.url' => 'https://shop.test', 'services.englishmoja.token' => 't', 'services.englishmoja.live_stock' => ['library' => true, 'teacher' => true]]);
        Order::query()->whereIn('order_no', ['EM-1003', 'EM-1004'])->update(['stock_state' => 'deducted']);

        $res = $this->postJson('/api/courier/steadfast-sync')->assertOk()->json('summary');
        $this->assertSame([6, 1, 2, 1, 1, 1], [$res['checked'], $res['notFound'], $res['delivered'], $res['shipped'], $res['cancelled'], $res['returned']]);
        Http::assertSent(fn ($r) => $r->hasHeader('Api-Key', 'k1') && $r->hasHeader('Secret-Key', 's1') && str_ends_with($r->url(), '/status_by_invoice/EM-1001'));
        Http::assertNotSent(fn ($r) => ! str_contains($r->url(), 'sf.test'));
        $this->assertSame(['deducted', 'deducted'], Order::query()->whereIn('order_no', ['EM-1003', 'EM-1004'])->orderBy('id')->pluck('stock_state')->all());

        $o = fn ($no) => Order::query()->where('order_no', $no)->first();
        $this->assertSame('delivered', $o('EM-1001')->status);
        $this->assertSame(0.0, $o('EM-1001')->dueAmount()); // COD collected
        $this->assertSame('Steadfast COD', $o('EM-1001')->payments()->reorder('id', 'desc')->value('note'));
        $this->assertSame('shipped', $o('EM-1002')->status);
        $this->assertSame('স্টেডফাস্ট (Steadfast)', $o('EM-1002')->courier);
        $this->assertSame('cancelled', $o('EM-1003')->status);
        $this->assertSame('returned', $o('EM-1004')->status);
        $this->assertSame('new', $o('EM-1005')->status); // not in Steadfast
        $this->assertSame('delivered', $o('EM-1006')->status);
        $this->assertSame(3400.0, $o('EM-1006')->dueAmount()); // partial: money left for a person
        $this->assertStringContainsString('Steadfast: in_review', (string) $o('EM-1002')->history()->reorder('id', 'desc')->value('note'));

        $again = $this->postJson('/api/courier/steadfast-sync')->assertOk()->json('summary');
        $this->assertSame([2, 1, 0, 0], [$again['checked'], $again['same'], $again['shipped'], $again['delivered']]); // only 1002 + 1005 still open
        $this->artisan('crm:steadfast-sync')->assertExitCode(0);
        $this->actingAs($this->user('communication', ['phone' => '01600000000']))->postJson('/api/courier/steadfast-sync')->assertForbidden();
    }

    public function test_upazila_is_required_saved_filtered_and_can_be_added(): void
    {
        $admin = $this->user('admin');
        $this->assertGreaterThan(500, \App\Models\Upazila::count()); // bundled list seeded
        $base = ['kind' => 'library', 'name' => 'বই ঘর', 'phone' => '01722334455', 'institution' => 'বই ঘর', 'division' => 'ঢাকা', 'district' => 'ঢাকা'];

        $this->actingAs($admin)->postJson('/api/partners', $base)->assertUnprocessable()->assertJsonValidationErrors('upazila');
        $this->postJson('/api/partners', $base + ['upazila' => 'বগুড়া সদর'])->assertUnprocessable()->assertJsonValidationErrors('upazila'); // other district
        $this->postJson('/api/partners', $base + ['upazila' => 'মিরপুর'])->assertCreated();
        $p = Partner::query()->where('phone', '01722334455')->first();
        $this->assertSame('মিরপুর', $p->upazila->name);
        $this->assertSame('বই ঘর, মিরপুর, ঢাকা', $p->address); // default address
        $this->get("/partners/{$p->id}")->assertOk()->assertSee('মিরপুর, ঢাকা, ঢাকা');

        // a missing থানা is added once (case/space-insensitive) and then accepted
        $this->postJson('/api/upazilas', ['division' => 'ঢাকা', 'district' => 'ঢাকা', 'name' => '  নতুন   থানা '])->assertCreated()->assertJsonPath('name', 'নতুন থানা');
        $this->postJson('/api/upazilas', ['division' => 'ঢাকা', 'district' => 'ঢাকা', 'name' => 'নতুন থানা'])->assertOk()->assertJsonPath('name', 'নতুন থানা');
        $this->assertSame(1, \App\Models\Upazila::query()->where('name', 'নতুন থানা')->count());
        $this->postJson('/api/orders', $this->orderPayload($p, ['upazila' => 'নতুন থানা', 'address' => 'রোড ৫']))->assertCreated();
        $o = Order::query()->first();
        $this->assertSame('নতুন থানা', $o->upazila->name);
        $this->assertSame('রোড ৫, নতুন থানা, ঢাকা', \App\Tables\CourierTable::row($o)['address']);
        $this->postJson('/api/orders', $this->orderPayload($p, ['upazila' => '']))->assertUnprocessable()->assertJsonValidationErrors('upazila');

        // filters
        $this->partner('teacher', '01811223344'); // no upazila
        $this->getJson('/partners/table?kind=library&division=ঢাকা&district=ঢাকা&upazila=মিরপুর')->assertJsonPath('total', 1);
        $this->getJson('/partners/table?kind=library&division=ঢাকা&district=ঢাকা&upazila=ধানমন্ডি')->assertJsonPath('total', 0);
        $this->get('/teachers/whatsapp/audience?classes=&division=ঢাকা&district=ঢাকা&upazila=মিরপুর')->assertOk()->assertDontSee('করিম');
        $this->get('/orders/new')->assertOk()->assertSee('থানা / উপজেলা')->assertSee('+ তালিকায় নেই');

        Role::create(['slug' => 'reader', 'name' => 'শুধু দেখা']); // no permission to add
        $this->actingAs($this->user('reader', ['phone' => '01600000000']))->postJson('/api/upazilas', ['division' => 'ঢাকা', 'district' => 'ঢাকা', 'name' => 'x'])->assertForbidden();
    }

    /** Reads sheet 1 of an .xlsx: header as plain strings, then "s:text" / "n:number" / "-" (empty) per cell. */
    private function readXlsx(string $bin): array
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $bin);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path) === true, 'not a valid zip');
        foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels', 'xl/styles.xml'] as $part) {
            $this->assertNotFalse(simplexml_load_string($zip->getFromName($part)), $part);
        }
        $sst = [];
        foreach (simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'))->si as $si) {
            $sst[] = (string) $si->t;
        }
        $out = [];
        foreach (simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'))->sheetData->row as $i => $row) {
            $cells = array_fill(0, 10, '-');
            foreach ($row->c as $c) {
                $col = ord((string) $c['r']) - 65;
                $cells[$col] = (string) $c['t'] === 's' ? 's:'.$sst[(int) $c->v] : 'n:'.$c->v;
            }
            $out[] = $out ? $cells : array_map(fn ($v) => substr($v, 2), $cells);
        }
        $zip->close();
        unlink($path);

        return $out;
    }

    public function test_pages_are_guarded_by_permissions(): void
    {
        $admin = $this->user('admin');
        $comm = $this->user('communication');
        $this->actingAs($admin)->postJson('/api/orders', $this->orderPayload($this->partner()))->assertCreated();

        $this->actingAs($comm)->get('/calls')->assertOk();
        $this->actingAs($comm)->get('/teachers')->assertOk();
        $this->actingAs($comm)->get('/intake')->assertOk();
        $this->actingAs($comm)->get('/orders')->assertForbidden()->assertSee('এই পেজ দেখার অনুমতি নেই');
        $this->actingAs($comm)->get('/orders/EM-1001')->assertForbidden();
        $this->actingAs($comm)->get('/reports/sales')->assertForbidden();
        $this->actingAs($comm)->get('/staff')->assertForbidden();
        $this->actingAs($comm)->get('/books')->assertForbidden();
    }

    public function test_calls_table_filters_and_follow_up(): void
    {
        $admin = $this->user('admin');
        $p = $this->partner();
        $this->actingAs($admin)->postJson('/api/calls', ['partnerId' => $p->id, 'channel' => 'whatsapp', 'direction' => 'out', 'note' => 'অফার পাঠানো', 'followUp' => now()->toDateString()])->assertCreated();
        $this->actingAs($admin)->postJson('/api/calls', ['partnerId' => $p->id, 'channel' => 'phone', 'direction' => 'in', 'note' => 'সাধারণ'])->assertCreated();

        $this->actingAs($admin)->getJson('/calls/table')->assertJsonPath('total', 2);
        $this->actingAs($admin)->getJson('/calls/table?channel=whatsapp')->assertJsonPath('total', 1);
        $this->actingAs($admin)->getJson('/calls/table?pending=1')->assertJsonPath('total', 1);
        $this->actingAs($admin)->patchJson('/api/calls/'.Call::query()->whereNotNull('follow_up_on')->value('id').'/done')->assertOk();
        $this->actingAs($admin)->getJson('/calls/table?pending=1')->assertJsonPath('total', 0);
        $this->actingAs($admin)->getJson('/calls/table?q=1122')->assertJsonPath('total', 2);
    }

    public function test_deep_link_survives_login(): void
    {
        $this->user('admin', ['phone' => '01700000009']);
        $this->get('/orders')->assertRedirect('/login');
        $this->post('/login', ['login' => '01700000009', 'password' => 'secret-pass'])->assertRedirect('/orders');
    }

    public function test_complaint_timeline_resolve_needs_a_note_and_replacement_order_is_logged(): void
    {
        $admin = $this->user('admin');
        $p = $this->partner();
        $this->actingAs($admin)->postJson('/api/orders', $this->orderPayload($p))->assertCreated();
        $this->postJson('/api/complaints', ['partnerId' => $p->id, 'orderId' => 'EM-1001', 'subject' => 'কভার ছেঁড়া', 'priority' => 'high'])->assertCreated();
        $k = \App\Models\Complaint::query()->firstOrFail();

        $this->postJson("/api/complaints/{$k->id}/updates", [])->assertUnprocessable()->assertJsonValidationErrors('note');
        $this->postJson("/api/complaints/{$k->id}/updates", ['status' => 'resolved'])->assertUnprocessable()->assertJsonValidationErrors('note');
        $this->postJson("/api/complaints/{$k->id}/updates", ['note' => 'ক্লায়েন্টকে ফোন করা হলো', 'status' => 'progress', 'channel' => 'phone'])->assertOk();
        $this->assertSame('progress', $k->fresh()->status);
        $this->assertSame(1, \App\Models\Call::query()->where('partner_id', $p->id)->count());

        // Replacement order at price 0, linked to the complaint and the complained order.
        $this->get("/orders/new?complaint={$k->id}")->assertOk()->assertSee('বদলি বই');
        $this->postJson('/api/orders', $this->orderPayload($p, [
            'items' => [['bookId' => 'need', 'qty' => 1, 'price' => 0]], 'complaintId' => $k->id, 'parentId' => 'EM-1001',
        ]))->assertCreated();
        $replacement = \App\Models\Order::query()->where('order_no', 'EM-1002')->firstOrFail();
        $this->assertSame(0.0, (float) $replacement->total);
        $this->assertSame($k->id, $replacement->complaint_id);
        $this->assertSame($replacement->id, $k->updates->last()->order_id);

        $this->postJson("/api/complaints/{$k->id}/updates", ['note' => 'বদলি বই পৌঁছেছে', 'status' => 'resolved'])->assertOk();
        $k->refresh();
        $this->assertSame('resolved', $k->status);
        $this->assertSame('বদলি বই পৌঁছেছে', $k->resolution);
        $this->assertSame(3, $k->updates()->count());
        $this->get("/complaints/{$k->id}/edit")->assertOk()->assertSee('বদলি বই পৌঁছেছে')->assertSee('EM-1002');
        $this->getJson('/complaints/table?tab=all')->assertOk();
    }

    public function test_class_categories_add_rename_reorder_and_delete_move_teachers(): void
    {
        $admin = $this->user('admin');
        $t = $this->partner();
        $t->update(['class_level' => 'ক্লাস ৬-৭']);
        $this->actingAs($admin)->postJson('/api/class-categories', ['name' => 'Spoken English'])->assertCreated()->assertJsonPath('name', 'Spoken English');
        $this->postJson('/api/class-categories', ['name' => 'spoken english'])->assertUnprocessable();

        $cats = $this->getJson('/class-categories')->assertOk()->json('categories');
        $this->assertSame(1, collect($cats)->firstWhere('name', 'ক্লাস ৬-৭')['count']);
        $id = fn ($n) => collect($cats)->firstWhere('name', $n)['id'];

        // Rename ৬-৭ → "ক্লাস ৬-৮", delete "ক্লাস ৮-৯" (no teachers), put Spoken English first.
        $rows = [
            ['id' => $id('Spoken English'), 'name' => 'Spoken English'],
            ['id' => $id('ক্লাস ৬-৭'), 'name' => 'ক্লাস ৬-৮'],
            ['id' => $id('ক্লাস ৮-৯'), 'name' => 'ক্লাস ৮-৯', 'del' => true, 'moveTo' => 0],
            ['id' => $id('ক্লাস ৯-১০'), 'name' => 'ক্লাস ৯-১০'],
            ['id' => $id('HSC/অ্যাডমিশন'), 'name' => 'HSC/অ্যাডমিশন'],
        ];
        $this->putJson('/api/class-categories', ['rows' => $rows])->assertOk();
        $this->assertSame(['Spoken English', 'ক্লাস ৬-৮', 'ক্লাস ৯-১০', 'HSC/অ্যাডমিশন'], \App\Models\ClassCategory::names());
        $this->assertSame('ক্লাস ৬-৮', $t->fresh()->class_level);

        // Deleting a category with teachers moves them to the chosen one.
        \App\Models\ClassCategory::forget();
        $cats = $this->getJson('/class-categories')->json('categories');
        $rows = collect($cats)->map(fn ($c) => ['id' => $c['id'], 'name' => $c['name'], 'del' => $c['name'] === 'ক্লাস ৬-৮', 'moveTo' => 2])->all();
        $this->putJson('/api/class-categories', ['rows' => $rows])->assertOk();
        $this->assertSame('ক্লাস ৯-১০', $t->fresh()->class_level);
        $this->putJson('/api/class-categories', ['rows' => [['id' => $cats[0]['id'], 'name' => 'x', 'del' => true]]])->assertUnprocessable();

        $this->get("/partners/{$t->id}/edit")->assertOk()->assertSee('নতুন ক্যাটাগরি যুক্ত করুন');
        $viewer = Role::create(['slug' => 'viewer', 'name' => 'দর্শক']);
        $viewer->permissions()->sync(\App\Models\Permission::query()->where('slug', 'partners.create')->pluck('id'));
        $this->actingAs($this->user('viewer'))->postJson('/api/class-categories', ['name' => 'নতুন'])->assertCreated();
        $this->putJson('/api/class-categories', ['rows' => $rows])->assertForbidden();
    }
}
