<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\District;
use App\Models\Division;
use App\Models\Order;
use App\Models\Partner;
use App\Models\User;
use App\Support\ReportRange;
use App\Tables\CourierTable;
use App\Tables\DistrictSalesTable;
use App\Tables\SalesBooksTable;
use App\Tables\TopPartnersTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * EM-12: seven reports, each on its own page, with the same date range / type
 * filter (ReportRange) and a CSV download (?csv=1).
 */
class ReportController extends Controller
{
    private const COURTESY_SQL = '(select coalesce(sum(oi.courtesy_qty), 0) from order_items oi where oi.order_id = orders.id)';

    /** Live orders in the range, partners joined, optional type filter. */
    private function orders(ReportRange $r, bool $useKind = true)
    {
        $q = Order::query()->live()->join('partners', 'partners.id', '=', 'orders.partner_id');
        $r->apply($q, 'orders.created_at');
        if ($useKind && $r->kind !== '') {
            $q->where('partners.kind', $r->kind);
        }

        return $q;
    }

    private function csv(string $file, array $head, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($head, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $head, escape: '');
            foreach ($rows as $row) {
                fputcsv($out, $row, escape: '');
            }
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* 1. Monthly sales ------------------------------------------------------ */

    public function sales(Request $request): View|StreamedResponse
    {
        $r = ReportRange::fromRequest($request);
        $ym = ReportRange::ymSql('orders.created_at');
        $rows = $this->orders($r)->groupByRaw($ym.', partners.kind')
            ->selectRaw($ym.' as ym, partners.kind, count(*) as n, sum(orders.total) as amount, sum('.Order::COPIES_SQL.') as copies, sum('.self::COURTESY_SQL.') as courtesy')
            ->get();
        $data = array_map(function ($k) use ($rows) {
            $g = function ($kind) use ($rows, $k) {
                $x = $rows->first(fn ($row) => $row->ym === $k && $row->kind === $kind);

                return ['n' => (int) ($x->n ?? 0), 'pc' => (int) ($x->copies ?? 0), 'cz' => (int) ($x->courtesy ?? 0), 'amt' => (float) ($x->amount ?? 0)];
            };

            return ['k' => $k, 't' => $g('teacher'), 'l' => $g('library')];
        }, $r->months());

        if ($request->boolean('csv')) {
            return $this->csv('monthly-sales.csv',
                ['মাস', 'শিক্ষক অর্ডার', 'শিক্ষক কেনা কপি', 'শিক্ষক সৌজন্য কপি', 'শিক্ষক বিক্রি (৳)', 'লাইব্রেরি অর্ডার', 'লাইব্রেরি কেনা কপি', 'লাইব্রেরি সৌজন্য কপি', 'লাইব্রেরি বিক্রি (৳)', 'মোট বিক্রি (৳)'],
                array_map(fn ($d) => [bmonth_label($d['k']), $d['t']['n'], $d['t']['pc'], $d['t']['cz'], $d['t']['amt'], $d['l']['n'], $d['l']['pc'], $d['l']['cz'], $d['l']['amt'], $d['t']['amt'] + $d['l']['amt']], $data));
        }

        return view('reports.sales', ['r' => $r, 'data' => $data]);
    }

    /** Kept for old links: the CSV of the monthly report. */
    public function salesExport(Request $request): StreamedResponse
    {
        $request->merge(['csv' => 1]);

        return $this->sales($request);
    }

    public function salesBooks(Request $request): JsonResponse
    {
        return (new SalesBooksTable($request))->json();
    }

    /* 2. Book-wise ---------------------------------------------------------- */

    public function books(Request $request): View|StreamedResponse
    {
        $r = ReportRange::fromRequest($request);
        $sold = $this->orders($r)->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->groupBy('order_items.book_id')
            ->selectRaw("order_items.book_id, count(distinct orders.id) as n,
                sum(case when partners.kind = 'teacher' then order_items.qty else 0 end) as tq,
                sum(case when partners.kind = 'library' then order_items.qty else 0 end) as lq,
                sum(order_items.courtesy_qty) as cz, sum(order_items.line_total) as amount")
            ->get()->keyBy('book_id');
        $czq = DB::table('courtesy_items')->join('courtesy_shipments', 'courtesy_shipments.id', '=', 'courtesy_items.courtesy_shipment_id')
            ->join('partners', 'partners.id', '=', 'courtesy_shipments.partner_id');
        $r->apply($czq, 'courtesy_shipments.sent_on', true);
        if ($r->kind !== '') {
            $czq->where('partners.kind', $r->kind);
        }
        $separate = $czq->groupBy('courtesy_items.book_id')->selectRaw('courtesy_items.book_id, sum(courtesy_items.qty) as q')->pluck('q', 'book_id');

        $ids = $sold->keys()->merge($separate->keys())->unique();
        $books = Book::query()->whereIn('id', $ids)->get()->keyBy('id');
        $rows = $ids->map(fn ($id) => (object) [
            'book' => $books[$id] ?? null,
            'n' => (int) ($sold[$id]->n ?? 0), 'tq' => (int) ($sold[$id]->tq ?? 0), 'lq' => (int) ($sold[$id]->lq ?? 0),
            'cz' => (int) ($sold[$id]->cz ?? 0) + (int) ($separate[$id] ?? 0), 'amount' => (float) ($sold[$id]->amount ?? 0),
        ])->filter(fn ($x) => $x->book)->sortByDesc(fn ($x) => [$x->amount, $x->tq + $x->lq])->values();

        if ($request->boolean('csv')) {
            $live = app(\App\Services\Inventory::class)->writeEnabled();

            return $this->csv('book-wise-sales.csv', ['বই', 'দাম (৳)', 'অর্ডার', 'শিক্ষক কেনা কপি', 'লাইব্রেরি কেনা কপি', 'সৌজন্য কপি', 'বিক্রি (৳)', 'বর্তমান স্টক'],
                $rows->map(fn ($x) => [$x->book->title, (float) $x->book->price, $x->n, $x->tq, $x->lq, $x->cz, $x->amount, $live ? ($x->book->stock ?? '') : 'স্টকে আছে']));
        }

        return view('reports.books', ['r' => $r, 'rows' => $rows, 'total' => max(1, $rows->sum('amount'))]);
    }

    /* 3. Payments & dues ---------------------------------------------------- */

    public function dues(Request $request): View|StreamedResponse
    {
        $r = ReportRange::fromRequest($request);
        $orders = $this->orders($r)->select('orders.*')->withTotals()->with('partner:id,name,kind,phone,institution')->get();
        $billed = (float) $orders->sum('total');
        $paid = (float) $orders->sum(fn ($o) => max(0, $o->paidAmount()));
        $due = $orders->filter(fn ($o) => $o->dueAmount() > 0);
        $age = fn ($o) => (int) $o->created_at->startOfDay()->diffInDays(now()->startOfDay());
        $buckets = collect([['০–৩০ দিন', 0, 30], ['৩১–৬০ দিন', 31, 60], ['৬১–৯০ দিন', 61, 90], ['৯০+ দিন', 91, PHP_INT_MAX]])
            ->map(function ($b) use ($due, $age) {
                $x = $due->filter(fn ($o) => $age($o) >= $b[1] && $age($o) <= $b[2]);

                return (object) ['label' => $b[0], 'n' => $x->count(), 'amount' => (float) $x->sum(fn ($o) => $o->dueAmount())];
            });
        $rows = $due->groupBy('partner_id')->map(fn (Collection $os) => (object) [
            'partner' => $os->first()->partner,
            'n' => $os->count(),
            'total' => (float) $os->sum('total'),
            'paid' => (float) $os->sum(fn ($o) => $o->paidAmount()),
            'due' => (float) $os->sum(fn ($o) => $o->dueAmount()),
            'oldest' => $os->min('created_at'),
        ])->sortByDesc('due')->values();

        if ($request->boolean('csv')) {
            return $this->csv('payments-dues.csv', ['নাম', 'ধরন', 'মোবাইল', 'বকেয়া অর্ডার', 'মোট বিল (৳)', 'পরিশোধিত (৳)', 'বকেয়া (৳)', 'সবচেয়ে পুরনো বকেয়া', 'কত দিন'],
                $rows->map(fn ($x) => [$x->partner->name, label('kind', $x->partner->kind), $x->partner->phone, $x->n, $x->total, $x->paid, $x->due,
                    $x->oldest->toDateString(), (int) $x->oldest->startOfDay()->diffInDays(now()->startOfDay())]));
        }

        return view('reports.dues', ['r' => $r, 'billed' => $billed, 'paid' => $paid, 'due' => $due, 'buckets' => $buckets, 'rows' => $rows]);
    }

    /* 4. Courtesy vs orders (teachers) -------------------------------------- */

    public function courtesy(Request $request): View|StreamedResponse
    {
        $r = ReportRange::fromRequest($request);
        $sep = DB::table('courtesy_items')->join('courtesy_shipments', 'courtesy_shipments.id', '=', 'courtesy_items.courtesy_shipment_id');
        $r->apply($sep, 'courtesy_shipments.sent_on', true);
        $sep = $sep->groupBy('courtesy_shipments.partner_id')->selectRaw('courtesy_shipments.partner_id, sum(courtesy_items.qty) as q')->pluck('q', 'partner_id');
        $orders = $this->orders($r, false)->where('partners.kind', 'teacher')->groupBy('orders.partner_id')
            ->selectRaw('orders.partner_id, count(*) as n, sum('.Order::COPIES_SQL.') as paid, sum('.self::COURTESY_SQL.') as cz')
            ->get()->keyBy('partner_id');

        $ids = $sep->keys()->merge($orders->filter(fn ($o) => $o->cz > 0)->keys())->unique();
        $partners = Partner::query()->where('kind', 'teacher')->whereIn('id', $ids)->get()->keyBy('id');
        $rows = $ids->filter(fn ($id) => isset($partners[$id]))->map(function ($id) use ($partners, $sep, $orders) {
            $o = $orders[$id] ?? null;
            $x = (object) ['partner' => $partners[$id], 'sep' => (int) ($sep[$id] ?? 0), 'withO' => (int) ($o->cz ?? 0), 'paid' => (int) ($o->paid ?? 0), 'orders' => (int) ($o->n ?? 0)];
            $x->cz = $x->sep + $x->withO;
            $x->ratio = $x->cz ? $x->paid / $x->cz : 0;
            $x->tag = $x->orders === 0 ? ['শুধু সৌজন্য নিয়েছেন', 'red'] : ($x->ratio < 5 ? ['নজর দিন', 'orange'] : ['ভালো সাড়া', 'green']);

            return $x;
        })->sortBy('ratio')->values();

        if ($request->boolean('csv')) {
            return $this->csv('courtesy-vs-orders.csv', ['শিক্ষক', 'মোবাইল', 'আলাদা নমুনা', 'অর্ডারের সাথে সৌজন্য', 'মোট সৌজন্য', 'অর্ডার', 'কেনা কপি', 'অনুপাত (কেনা/সৌজন্য)', 'অবস্থা'],
                $rows->map(fn ($x) => [$x->partner->name, $x->partner->phone, $x->sep, $x->withO, $x->cz, $x->orders, $x->paid, round($x->ratio, 1), $x->tag[0]]));
        }

        return view('reports.courtesy', ['r' => $r, 'rows' => $rows]);
    }

    /* 5. Geography ---------------------------------------------------------- */

    public function geo(Request $request): View|StreamedResponse
    {
        $r = ReportRange::fromRequest($request);
        $kind = $request->input('kind') === 'library' ? 'library' : 'teacher';
        $base = $this->orders($r, false)->where('partners.kind', $kind)->join('districts', 'districts.id', '=', 'orders.district_id');

        if ($request->boolean('csv')) {
            $rows = (clone $base)->join('divisions', 'divisions.id', '=', 'districts.division_id')
                ->groupBy('divisions.name', 'districts.name')
                ->selectRaw('divisions.name as division, districts.name as district, count(*) as n, sum(orders.total) as amount')
                ->orderByDesc('amount')->get();
            $tot = max(1, (float) $rows->sum('amount'));

            return $this->csv("geo-{$kind}.csv", ['বিভাগ', 'জেলা', 'অর্ডার', 'বিক্রি (৳)', 'অংশ (%)'],
                $rows->map(fn ($x) => [$x->division, $x->district, (int) $x->n, (float) $x->amount, round($x->amount / $tot * 100)]));
        }

        $byDivision = (clone $base)->groupBy('districts.division_id')
            ->selectRaw('districts.division_id, count(*) as n, sum(orders.total) as amount')
            ->get()->keyBy('division_id');
        $partners = Partner::query()->where('kind', $kind)->join('districts', 'districts.id', '=', 'partners.district_id')
            ->groupBy('districts.division_id')->selectRaw('districts.division_id, count(*) as n')->pluck('n', 'division_id');
        $total = max(1, (float) $byDivision->sum('amount'));
        $divisions = Division::query()->orderBy('id')->get()->map(fn ($d) => (object) [
            'name' => $d->name, 'n' => (int) ($byDivision[$d->id]->n ?? 0), 'amount' => (float) ($byDivision[$d->id]->amount ?? 0), 'partners' => (int) ($partners[$d->id] ?? 0),
        ])->sortByDesc('amount')->values();
        $covered = (clone $base)->distinct()->count('orders.district_id');
        $topDistrictId = (clone $base)->groupBy('orders.district_id')->orderByRaw('sum(orders.total) desc')->value('orders.district_id');

        return view('reports.geo', [
            'r' => $r,
            'kind' => $kind,
            'divisions' => $divisions,
            'total' => $total,
            'covered' => $covered,
            'districtCount' => District::query()->count(),
            'topDistrict' => $topDistrictId ? District::query()->whereKey($topDistrictId)->value('name') : null,
        ]);
    }

    public function geoDistricts(Request $request): JsonResponse
    {
        return (new DistrictSalesTable($request))->json();
    }

    /* 6. Top partners ------------------------------------------------------- */

    public function top(Request $request): View|StreamedResponse
    {
        $r = ReportRange::fromRequest($request);
        $kind = $request->input('kind') === 'library' ? 'library' : 'teacher';
        if ($request->boolean('csv')) {
            $rows = collect(['teacher', 'library'])->flatMap(function ($k) use ($r) {
                $list = $this->orders($r, false)->where('partners.kind', $k)->groupBy('orders.partner_id')
                    ->selectRaw('orders.partner_id, count(*) as n, sum('.Order::COPIES_SQL.') as copies, sum(orders.total) as amount')
                    ->orderByDesc('amount')->limit(50)->get();
                $people = Partner::query()->with('district:id,name')->whereIn('id', $list->pluck('partner_id'))->get()->keyBy('id');

                return $list->values()->map(fn ($x, $i) => [label('kind', $k), $i + 1, $people[$x->partner_id]->name ?? '?', $people[$x->partner_id]->institution ?? '',
                    $people[$x->partner_id]?->district?->name ?? '', (int) $x->n, (int) $x->copies, (float) $x->amount]);
            });

            return $this->csv('top-partners.csv', ['ধরন', 'র‍্যাংক', 'নাম', 'প্রতিষ্ঠান', 'জেলা', 'অর্ডার', 'কেনা কপি', 'মোট কেনা (৳)'], $rows);
        }

        return view('reports.top', ['r' => $r, 'kind' => $kind]);
    }

    public function topTable(Request $request): JsonResponse
    {
        return (new TopPartnersTable($request))->json();
    }

    /* 8. Courier (Steadfast bulk upload sheet) ------------------------------- */

    public function courier(Request $request): View
    {
        $date = fn ($k, $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input($k)) ? $request->input($k) : $d;

        return view('reports.courier', [
            'from' => $date('from', now()->subDays(29)->toDateString()),
            'to' => $date('to', now()->toDateString()),
            'statuses' => collect(Order::STATUSES)->mapWithKeys(fn ($s) => [$s => label('order', $s)])->all(),
        ]);
    }

    public function courierTable(Request $request): JsonResponse
    {
        return (new CourierTable($request))->json();
    }

    public function courierExport(Request $request): \Illuminate\Http\Response
    {
        return (new CourierTable($request))->xlsx('steadfast-'.now()->format('Y-m-d-His').'.xlsx');
    }

    /* 7. Staff activity ----------------------------------------------------- */

    public function staff(Request $request): View|StreamedResponse
    {
        $r = ReportRange::fromRequest($request);
        $count = function (string $table, string $dateColumn, string $userColumn = 'user_id', ?\Closure $more = null, string $agg = 'count(*)') use ($r) {
            $q = DB::table($table);
            $r->apply($q, "{$table}.{$dateColumn}", $dateColumn === 'sent_on');
            if ($r->kind !== '' && $table !== 'complaint_updates') {
                $r->applyKind($q, $table === 'partners' ? "{$table}.id" : "{$table}.partner_id");
            }
            if ($more) {
                $more($q);
            }

            return $q->whereNotNull("{$table}.{$userColumn}")->groupBy("{$table}.{$userColumn}")->selectRaw("{$table}.{$userColumn} as uid, {$agg} as v")->pluck('v', 'uid');
        };
        $calls = $count('calls', 'created_at');
        $wa = $count('calls', 'created_at', more: fn ($q) => $q->where('channel', 'whatsapp'));
        $intakes = $count('intakes', 'created_at');
        $placed = $count('intakes', 'created_at', more: fn ($q) => $q->where('status', 'placed'));
        $orders = $count('orders', 'created_at', more: fn ($q) => $q->whereNotIn('status', Order::DEAD));
        $amount = $count('orders', 'created_at', more: fn ($q) => $q->whereNotIn('status', Order::DEAD), agg: 'sum(total)');
        $czSum = $count('courtesy_shipments', 'sent_on', more: fn ($q) => $q->join('courtesy_items', 'courtesy_items.courtesy_shipment_id', '=', 'courtesy_shipments.id'), agg: 'sum(courtesy_items.qty)');
        $kup = $count('complaint_updates', 'created_at');
        $added = $count('partners', 'created_at', 'added_by');

        $rows = User::query()->with('role:id,name')->orderByDesc('is_active')->orderBy('name')->get()->map(fn ($u) => (object) [
            'user' => $u, 'calls' => (int) ($calls[$u->id] ?? 0), 'wa' => (int) ($wa[$u->id] ?? 0),
            'intakes' => (int) ($intakes[$u->id] ?? 0), 'placed' => (int) ($placed[$u->id] ?? 0),
            'orders' => (int) ($orders[$u->id] ?? 0), 'amount' => (float) ($amount[$u->id] ?? 0),
            'cz' => (int) ($czSum[$u->id] ?? 0), 'kup' => (int) ($kup[$u->id] ?? 0), 'added' => (int) ($added[$u->id] ?? 0),
        ]);

        if ($request->boolean('csv')) {
            return $this->csv('staff-activity.csv', ['স্টাফ', 'রোল', 'কল/যোগাযোগ', 'এর মধ্যে WhatsApp', 'অর্ডার রিসিভ', 'রিসিভ থেকে অর্ডার হয়েছে', 'অর্ডার তৈরি', 'অর্ডারের মূল্য (৳)', 'সৌজন্য কপি দিয়েছেন', 'অভিযোগ আপডেট', 'নতুন পার্টনার যুক্ত'],
                $rows->map(fn ($x) => [$x->user->name, $x->user->role?->name ?? '', $x->calls, $x->wa, $x->intakes, $x->placed, $x->orders, $x->amount, $x->cz, $x->kup, $x->added]));
        }

        return view('reports.staff', ['r' => $r, 'rows' => $rows]);
    }
}
