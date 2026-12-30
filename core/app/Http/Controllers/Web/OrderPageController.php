<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Complaint;
use App\Models\Intake;
use App\Models\Order;
use App\Models\Partner;
use App\Models\StockOperation;
use App\Services\Inventory;
use App\Tables\OrdersTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderPageController extends Controller
{
    public function index(): View
    {
        $live = Order::query()->live();

        return view('orders.index', [
            'count' => (clone $live)->count(),
            'amount' => (float) (clone $live)->sum('total'),
            'due' => DashboardController::totalDue(),
            'dueCount' => Order::query()->withDue()->count(),
            'running' => Order::query()->whereIn('status', ['new', 'processing', 'shipped'])->count(),
        ]);
    }

    public function table(Request $request): JsonResponse
    {
        return (new OrdersTable($request))->json();
    }

    public function export(Request $request): StreamedResponse
    {
        return (new OrdersTable($request))->csv('orders.csv');
    }

    /**
     * New sale order, or a courtesy shipment (?mode=courtesy). Prefill with ?partner= or ?intake=.
     * ?parent=EM-1001 → "আরও বই পাঠান" add-on order (EM-01); ?complaint=5 → replacement order at price 0 (EM-14).
     */
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $mode = $request->input('mode') === 'courtesy' ? 'courtesy' : 'sale';
        if ($mode === 'sale' && ! $user->can('orders.create')) {
            $mode = 'courtesy';
        }
        if ($mode === 'courtesy' && ! $user->can('courtesy.manage')) {
            $mode = 'sale';
        }

        if (! Book::query()->where('is_active', true)->exists()) {
            return redirect()->route($user->can('books.manage') ? 'books.index' : 'home')->with('toast', 'আগে বইয়ের তালিকায় অন্তত একটি সক্রিয় বই যুক্ত করুন');
        }

        $intake = null;
        if ($mode === 'sale' && $request->filled('intake')) {
            $intake = Intake::query()->with(['items.book', 'user:id,name', 'partner'])->where('status', 'waiting')->find((int) $request->input('intake'));
        }
        $complaint = $mode === 'sale' && $request->filled('complaint')
            ? Complaint::query()->with('order.items.book')->where('status', '!=', 'resolved')->find((int) $request->input('complaint')) : null;
        $parent = $mode === 'sale' && ! $intake
            ? ($complaint?->order ?? ($request->filled('parent') ? Order::query()->with('items.book')->where('order_no', (string) $request->input('parent'))->first() : null)) : null;
        $partner = $intake?->partner ?? $complaint?->partner ?? $parent?->partner
            ?? ($request->filled('partner') ? Partner::query()->find((int) $request->input('partner')) : null);
        if ($partner && $mode === 'courtesy' && $partner->kind !== 'teacher') {
            $partner = null;
        }
        $partner?->load('district.division');

        $lines = $intake
            ? $intake->items->map(fn ($i) => ['bookId' => $i->book->code, 'qty' => $i->qty, 'price' => (float) $i->book->price, 'courtesy' => (int) $i->courtesy_qty])->values()
            : collect();
        if ($complaint && $parent) {
            // Replacement copies go free of charge: one copy of the complained order's first book, price 0.
            $lines = $parent->items->take(1)->map(fn ($i) => ['bookId' => $i->book->code, 'qty' => 1, 'price' => 0, 'courtesy' => 0])->values();
        }
        $pre = $parent ? [
            'phone' => $parent->phone ?: $partner?->phone, 'address' => $parent->address,
            'division' => $parent->district?->division?->name, 'district' => $parent->district?->name, 'upazila' => $parent->upazila?->name,
            'delivery' => $parent->delivery_type, 'payment' => $parent->payment_method,
            'note' => $complaint ? "অভিযোগ #{$complaint->id} — বদলি বই ({$complaint->subject})" : "{$parent->order_no}-এর সাথে অতিরিক্ত বই",
        ] : [];

        return view('orders.create', [
            'mode' => $mode,
            'intake' => $intake,
            'partner' => $partner,
            'picked' => $partner ? SearchController::partnerJson($partner) : null,
            'lines' => $lines,
            'both' => ! $intake && ! $parent && ! $complaint && $user->can('orders.create') && $user->can('courtesy.manage'),
            'parent' => $parent,
            'complaint' => $complaint,
            'edit' => null,
            'pre' => $pre,
        ]);
    }

    /** EM-01: change an order under the same number while it is new/processing. */
    public function edit(Order $order): View|RedirectResponse
    {
        if (! $order->editable()) {
            return redirect()->route('orders.show', $order)->with('toast', 'পাঠানোর পর অর্ডার বদলানো যায় না — “আরও বই পাঠান” ব্যবহার করুন');
        }
        $order->load(['partner.district.division', 'district.division', 'items.book', 'payments']);

        return view('orders.create', [
            'mode' => 'sale',
            'intake' => null,
            'partner' => $order->partner,
            'picked' => SearchController::partnerJson($order->partner),
            'lines' => $order->items->map(fn ($i) => ['bookId' => $i->book->code, 'qty' => $i->qty, 'price' => (float) $i->unit_price, 'courtesy' => (int) $i->courtesy_qty])->values(),
            'both' => false,
            'parent' => null,
            'complaint' => null,
            'edit' => $order,
            'pre' => [
                'phone' => $order->phone, 'address' => $order->address,
                'division' => $order->district?->division?->name, 'district' => $order->district?->name, 'upazila' => $order->upazila?->name,
                'delivery' => $order->delivery_type, 'payment' => $order->payment_method, 'note' => $order->note,
                'extra' => (float) $order->extra_discount,
            ],
        ]);
    }

    public function show(Order $order, Inventory $inventory): View
    {
        $order->load(['partner.district', 'district.division', 'items.book', 'payments.user:id,name', 'history.user:id,name', 'user:id,name', 'intake',
            'parent', 'addons', 'revisions.user:id,name', 'complaint']);
        $ops = StockOperation::query()->with('user:id,name')->where('subject_type', 'order')->where('subject_id', $order->id)->latest('id')->get();

        return view('orders.show', ['o' => $order, 'ops' => $ops, 'returnable' => array_sum($inventory->returnable($order)), 'writeEnabled' => $inventory->enabledFor($order)]);
    }

    /** Modal: books physically received back → restore website stock. */
    public function returnForm(Order $order, Inventory $inventory): View
    {
        $order->load('items.book');

        return view('orders.return', ['o' => $order, 'left' => $inventory->returnable($order)]);
    }

    /** Printable invoice page. */
    public function invoice(Order $order): View
    {
        $order->load(['partner', 'district.division', 'items.book', 'payments', 'parent', 'revisions']);

        return view('orders.invoice', ['o' => $order]);
    }
}
