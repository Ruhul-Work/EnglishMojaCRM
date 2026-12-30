<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Intake;
use App\Models\Partner;
use App\Tables\IntakesTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IntakePageController extends Controller
{
    public function index(Request $request): View
    {
        $counts = Intake::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('intakes.index', [
            'counts' => ['waiting' => (int) ($counts['waiting'] ?? 0), 'placed' => (int) ($counts['placed'] ?? 0), 'rejected' => (int) ($counts['rejected'] ?? 0)],
            'status' => in_array($request->input('status'), ['waiting', 'placed', 'rejected', 'all'], true) ? $request->input('status') : 'waiting',
        ]);
    }

    public function table(Request $request): JsonResponse
    {
        return (new IntakesTable($request))->json();
    }

    /** "Order intake" modal: who wants which books. */
    public function create(Request $request): View
    {
        $partner = $request->filled('partner') ? Partner::query()->with('district.division')->find((int) $request->input('partner')) : null;

        return view('intakes.create', ['picked' => $partner ? SearchController::partnerJson($partner) : null]);
    }
}
