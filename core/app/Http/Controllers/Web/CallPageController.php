<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Models\Partner;
use App\Support\PartnerStats;
use App\Tables\CallsTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CallPageController extends Controller
{
    /** Call log: find the caller on the left, write the call on the right, history below. */
    public function index(Request $request): View
    {
        $partner = $request->filled('partner') ? Partner::query()->find((int) $request->input('partner')) : null;

        return view('calls.index', [
            'partner' => $partner,
            'panel' => $partner ? $this->panelData($partner) : null,
        ]);
    }

    public function table(Request $request): JsonResponse
    {
        return (new CallsTable($request))->json();
    }

    public function export(Request $request): StreamedResponse
    {
        return (new CallsTable($request))->csv('call-log.csv');
    }

    /** Matches for the number box (HTML). With no match, the quick-add form. */
    public function lookup(Request $request): View
    {
        $q = trim((string) $request->input('q'));
        $kind = in_array($request->input('kind'), ['teacher', 'library'], true) ? $request->input('kind') : null;
        $digits = phone_digits($q);
        $looksPhone = $q !== '' && (bool) preg_match('/^[\d\s+\-০-৯]+$/u', $q);

        if ($request->boolean('new')) {
            return view('calls.lookup', ['mode' => 'new', 'rows' => collect(), 'q' => $q, 'kind' => $kind, 'phone' => $looksPhone ? $q : '']);
        }
        if ($q === '') {
            $ids = Call::query()->latest()->limit(60)->pluck('partner_id')->unique();
            $recent = Partner::query()->whereIn('id', $ids)->when($kind, fn ($w) => $w->where('kind', $kind))
                ->with('district')->selectRaw('partners.*, '.PartnerStats::LAST_CALL.' as last_call_at')->get()
                ->sortBy(fn ($p) => $ids->search($p->id))->take(5);

            return view('calls.lookup', ['mode' => 'recent', 'rows' => $recent, 'q' => $q, 'kind' => $kind]);
        }
        if ($looksPhone && strlen($digits) < 3) {
            return view('calls.lookup', ['mode' => 'short', 'rows' => collect(), 'q' => $q, 'kind' => $kind]);
        }

        $rows = SearchController::partnerQuery($q, $kind)->with('district')
            ->selectRaw('partners.*, '.PartnerStats::LAST_CALL.' as last_call_at')->limit(10)->get();
        $exact = $looksPhone && strlen($digits) >= 11 && Partner::query()->where('phone', Partner::normalizePhone($q))->exists();

        return view('calls.lookup', [
            'mode' => $rows->isEmpty() ? 'new' : 'matches',
            'rows' => $rows,
            'q' => $q,
            'kind' => $kind,
            'phone' => $looksPhone ? $q : '',
            'hint' => $rows->isNotEmpty() && $looksPhone && strlen($digits) >= 11 && ! $exact,
        ]);
    }

    /** Right-hand card: who the caller is, the last contacts and the call form. */
    public function panel(Partner $partner): View
    {
        return view('calls.panel', $this->panelData($partner));
    }

    private function panelData(Partner $partner): array
    {
        $partner->load('district');

        return [
            'p' => $partner,
            's' => PartnerStats::for($partner->id),
            'recent' => $partner->calls()->with('user:id,name')->latest()->limit(3)->get(),
        ];
    }
}
