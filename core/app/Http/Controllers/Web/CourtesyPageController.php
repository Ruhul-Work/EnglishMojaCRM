<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CourtesyItem;
use App\Models\CourtesyShipment;
use App\Models\Partner;
use App\Support\PartnerStats;
use App\Tables\CourtesyRatioTable;
use App\Tables\CourtesyTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourtesyPageController extends Controller
{
    /** Courtesy tracking. ?tab=list|ratio */
    public function index(Request $request): View
    {
        return view('courtesy.index', [
            'tab' => $request->input('tab') === 'ratio' ? 'ratio' : 'list',
            'total' => (int) CourtesyItem::query()->sum('qty') + (int) \App\Models\OrderItem::query()
                ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['cancelled', 'returned']))->sum('courtesy_qty'),
            'teachers' => Partner::query()->whereRaw(PartnerStats::COURTESY.' > 0')->count(),
            'onlyCourtesy' => Partner::query()->where('kind', 'teacher')->whereRaw(PartnerStats::COURTESY.' > 0')->whereRaw(PartnerStats::ORDERS.' = 0')->count(),
        ]);
    }

    public function table(Request $request): JsonResponse
    {
        return (new CourtesyTable($request))->json();
    }

    public function ratio(Request $request): JsonResponse
    {
        return (new CourtesyRatioTable($request))->json();
    }

    /** "Send courtesy copies" modal. */
    public function create(Request $request): View
    {
        $partner = $request->filled('partner') ? Partner::query()->with('district.division')->where('kind', 'teacher')->find((int) $request->input('partner')) : null;

        return view('courtesy.create', ['picked' => $partner ? SearchController::partnerJson($partner) : null, 'c' => null, 'lines' => []]);
    }

    /** Fix a wrong courtesy entry (same modal, prefilled). */
    public function edit(CourtesyShipment $courtesy): View
    {
        $courtesy->load(['items.book', 'partner.district.division']);

        return view('courtesy.create', [
            'c' => $courtesy,
            'picked' => $courtesy->partner ? SearchController::partnerJson($courtesy->partner) : null,
            'lines' => $courtesy->items->filter(fn ($i) => $i->book)->map(fn ($i) => ['bookId' => $i->book->code, 'qty' => $i->qty])->values(),
        ]);
    }
}
