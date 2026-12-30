<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Partner;
use App\Tables\ComplaintsTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplaintPageController extends Controller
{
    public function index(Request $request): View
    {
        $counts = Complaint::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('complaints.index', [
            'counts' => $counts,
            'high' => Complaint::query()->where('status', '!=', 'resolved')->where('priority', 'high')->count(),
            'tab' => in_array($request->input('tab'), ['active', 'open', 'progress', 'resolved', 'all'], true) ? $request->input('tab') : 'active',
        ]);
    }

    public function table(Request $request): JsonResponse
    {
        return (new ComplaintsTable($request))->json();
    }

    public function create(Request $request): View
    {
        $partner = $request->filled('partner') ? Partner::query()->with('district.division')->find((int) $request->input('partner')) : null;

        return view('complaints.create', [
            'picked' => $partner ? SearchController::partnerJson($partner) : null,
            'orders' => $partner ? $partner->orders()->latest()->limit(30)->get(['order_no', 'created_at']) : collect(),
        ]);
    }

    public function edit(Complaint $complaint): View
    {
        return view('complaints.edit', ['k' => $complaint->load(['partner', 'order', 'user:id,name', 'resolver:id,name', 'updates.user:id,name', 'updates.order:id,order_no'])]);
    }
}
