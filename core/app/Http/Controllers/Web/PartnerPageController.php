<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CourtesyItem;
use App\Models\CourtesyShipment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Support\PartnerStats;
use App\Tables\CallsTable;
use App\Tables\CourtesyTable;
use App\Tables\OrdersTable;
use App\Tables\PartnersTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartnerPageController extends Controller
{
    public function teachers(): View
    {
        $list = Partner::query()->where('kind', 'teacher');

        return view('partners.index', [
            'kind' => 'teacher',
            'stats' => [
                ['users', 'মোট শিক্ষক', bn((clone $list)->count()).' জন', ''],
                ['cart', 'অর্ডার করেছেন', bn((clone $list)->whereHas('orders', fn ($o) => $o->live())->count()).' জন', 'b'],
                ['gift', 'সৌজন্য কপি পেয়েছেন', bn((clone $list)->whereHas('courtesy')->count()).' জন', ''],
            ],
            'classCounts' => (clone $list)->selectRaw('class_level, count(*) as n')->groupBy('class_level')->pluck('n', 'class_level'),
        ]);
    }

    public function libraries(): View
    {
        $list = Partner::query()->where('kind', 'library');
        $monthOrders = Order::query()->live()->where('created_at', '>=', now()->startOfMonth())
            ->whereHas('partner', fn ($p) => $p->where('kind', 'library'))->count();

        return view('partners.index', [
            'kind' => 'library',
            'stats' => [
                ['store', 'মোট লাইব্রেরি', bn((clone $list)->count()).'টি', ''],
                ['cart', 'অর্ডার করেছে', bn((clone $list)->whereHas('orders', fn ($o) => $o->live())->count()).'টি', 'b'],
                ['chart', 'এই মাসে অর্ডার', bn($monthOrders).'টি', ''],
            ],
            'classCounts' => collect(),
        ]);
    }

    public function table(Request $request): JsonResponse
    {
        return (new PartnersTable($request))->json();
    }

    public function export(Request $request): StreamedResponse
    {
        return (new PartnersTable($request))->csv($request->input('kind') === 'library' ? 'libraries.csv' : 'teachers.csv');
    }

    /** Add teacher / library modal. ?kind=, ?phone=, ?from=call */
    public function create(Request $request): View
    {
        return view('partners.form', [
            'p' => null,
            'kind' => $request->input('kind') === 'library' ? 'library' : 'teacher',
            'phone' => (string) $request->input('phone', ''),
            'then' => $request->input('from') === 'call' ? 'none' : 'tables',
        ]);
    }

    public function edit(Request $request, Partner $partner): View
    {
        $partner->load(['district.division', 'documents']);

        return view('partners.form', [
            'p' => $partner,
            'kind' => $partner->kind,
            'phone' => $partner->phone,
            'then' => in_array($request->input('then'), ['reload', 'tables'], true) ? $request->input('then') : 'tables',
        ]);
    }

    /** Profile page. ?tab=summary|orders|courtesy|calls|info */
    public function show(Request $request, Partner $partner): View
    {
        $partner->load(['district.division', 'documents', 'addedBy:id,name']);
        $s = PartnerStats::for($partner->id);
        $T = $partner->kind === 'teacher';
        $user = $request->user();

        $tabs = array_filter([
            'summary' => 'সারাংশ',
            'orders' => $user->can('orders.view') ? 'অর্ডার ও ইনভয়েস ('.bn($partner->orders()->count()).')' : null,
            'courtesy' => $T ? 'সৌজন্য বই ('.bn($s->courtesyCount).')' : null,
            'calls' => 'যোগাযোগ ('.bn($s->calls).')',
            'info' => 'তথ্য',
        ]);
        $tab = array_key_exists($request->input('tab'), $tabs) ? $request->input('tab') : 'summary';

        $data = ['p' => $partner, 's' => $s, 'tabs' => $tabs, 'tab' => $tab, 'T' => $T];

        if ($tab === 'summary') {
            $data['bought'] = OrderItem::query()->with('book:id,code,title')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.partner_id', $partner->id)->whereNotIn('orders.status', ['cancelled', 'returned'])
                ->groupBy('order_items.book_id')
                ->selectRaw('order_items.book_id, sum(order_items.qty) as qty, sum(order_items.courtesy_qty) as courtesy, sum(order_items.line_total) as amount, max(orders.created_at) as last')
                ->havingRaw('sum(order_items.qty) > 0')->orderByDesc('qty')->get();
            // Courtesy copies: separate shipments + copies given with orders (EM-04).
            $data['given'] = collect();
            if ($T) {
                $sep = CourtesyItem::query()
                    ->join('courtesy_shipments', 'courtesy_shipments.id', '=', 'courtesy_items.courtesy_shipment_id')
                    ->where('courtesy_shipments.partner_id', $partner->id)->groupBy('courtesy_items.book_id')
                    ->selectRaw('courtesy_items.book_id, sum(courtesy_items.qty) as qty, count(*) as times, max(courtesy_shipments.sent_on) as last')->get();
                $withOrder = OrderItem::query()
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('orders.partner_id', $partner->id)->whereNotIn('orders.status', ['cancelled', 'returned'])
                    ->where('order_items.courtesy_qty', '>', 0)->groupBy('order_items.book_id')
                    ->selectRaw('order_items.book_id, sum(order_items.courtesy_qty) as qty, count(*) as times, max(orders.created_at) as last')->get();
                $books = \App\Models\Book::query()->whereIn('id', $sep->pluck('book_id')->merge($withOrder->pluck('book_id')))->get(['id', 'code', 'title'])->keyBy('id');
                $data['given'] = $sep->concat($withOrder)->groupBy('book_id')->map(fn ($g, $bookId) => (object) [
                    'book' => $books[$bookId] ?? null,
                    'qty' => (int) $g->sum('qty'),
                    'times' => (int) $g->sum('times'),
                    'with_order' => (int) $withOrder->where('book_id', $bookId)->sum('qty'),
                    'last' => $g->max('last'),
                ])->sortByDesc('qty')->values();
            }
            $data['lastOrder'] = $partner->orders()->latest()->first();
            $data['lastCall'] = $partner->calls()->latest()->first();
        }

        return view('partners.show', $data);
    }

    public function orders(Request $request, Partner $partner): JsonResponse
    {
        abort_unless($request->user()->can('orders.view'), 403);
        $t = new OrdersTable($request);
        $t->partnerId = $partner->id;

        return $t->json();
    }

    public function calls(Request $request, Partner $partner): JsonResponse
    {
        $t = new CallsTable($request);
        $t->partnerId = $partner->id;

        return $t->json();
    }

    public function courtesy(Request $request, Partner $partner): JsonResponse
    {
        $t = new CourtesyTable($request);
        $t->partnerId = $partner->id;

        return $t->json();
    }

    /** One-to-one WhatsApp message modal (logged as a call). */
    public function whatsapp(Partner $partner): View
    {
        return view('partners.whatsapp', [
            'p' => $partner->load('district'),
            'last' => $partner->calls()->where('channel', 'whatsapp')->latest()->first(),
        ]);
    }

    /** Everything about one partner in one CSV: details, orders, courtesy and contacts. */
    public function exportOne(Request $request, Partner $partner): StreamedResponse
    {
        $partner->load(['district.division', 'addedBy:id,name']);
        $s = PartnerStats::for($partner->id);
        $money = $request->user()->can('orders.view');

        return response()->streamDownload(function () use ($partner, $s, $money) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $put = fn (array $row) => fputcsv($out, array_map(fn ($v) => (string) ($v ?? ''), $row), escape: '');

            $put(['তথ্য']);
            foreach ([
                ['নাম', $partner->name], ['ধরন', label('kind', $partner->kind)], ['মোবাইল', $partner->phone], ['প্রতিষ্ঠান', $partner->institution],
                ['ক্লাস', $partner->class_level], ['বিভাগ', $partner->district?->division?->name], ['জেলা', $partner->district?->name],
                ['ঠিকানা', $partner->address], ['যুক্ত করেছেন', $partner->addedBy?->name], ['মোট অর্ডার', $s->orders], ['কেনা কপি', $s->copies],
            ] as $r) {
                $put($r);
            }
            if ($money) {
                $put(['মোট কেনা (৳)', $s->amount]);
                $put(['বকেয়া (৳)', $s->due]);
            }
            $put(['সৌজন্য কপি', $s->courtesy]);
            $put([]);

            $put(['অর্ডার']);
            $put(['অর্ডার', 'তারিখ', 'বই', 'কেনা কপি', 'সৌজন্য কপি', 'পরিশোধযোগ্য', 'পরিশোধিত', 'বকেয়া', 'অবস্থা']);
            foreach ($partner->orders()->with(['items.book', 'payments'])->latest()->get() as $o) {
                $put([$o->order_no, $o->created_at->toDateString(), $o->items->map(fn ($i) => ($i->book->title ?? '?').' x'.$i->qty)->implode('; '),
                    $o->items->sum('qty'), $o->items->sum('courtesy_qty'), $money ? (float) $o->total : '', $money ? $o->paidAmount() : '', $money ? $o->dueAmount() : '', label('order', $o->status)]);
            }
            $put([]);
            $put(['সৌজন্য বই']);
            $put(['তারিখ', 'বই', 'কপি', 'অবস্থা', 'দিয়েছেন']);
            foreach (CourtesyShipment::query()->with(['items.book', 'user:id,name'])->where('partner_id', $partner->id)->latest('sent_on')->get() as $c) {
                $put([$c->sent_on?->toDateString(), $c->items->map(fn ($i) => ($i->book->title ?? '?').' x'.$i->qty)->implode('; '), $c->items->sum('qty'), label('courtesy', $c->status), $c->user?->name]);
            }
            $put([]);
            $put(['যোগাযোগ']);
            $put(['তারিখ', 'মাধ্যম', 'দিক', 'নোট', 'ফলো-আপ', 'কে লিখেছেন']);
            foreach ($partner->calls()->with('user:id,name')->latest()->get() as $c) {
                $put([$c->created_at->format('Y-m-d H:i'), label('channel', $c->channel), label('direction', $c->direction), $c->note, $c->follow_up_on?->toDateString(), $c->user?->name]);
            }
            fclose($out);
        }, 'partner-'.$partner->phone.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
