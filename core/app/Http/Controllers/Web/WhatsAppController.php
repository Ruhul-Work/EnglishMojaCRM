<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Broadcast;
use App\Models\Partner;
use App\Tables\BroadcastsTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Teachers' WhatsApp broadcast: pick teachers by class and area, write once, send one by one. */
class WhatsAppController extends Controller
{
    public function index(Request $request): View
    {
        $classes = array_values(array_intersect(explode(',', (string) $request->input('class', $request->input('classes', ''))), \App\Models\ClassCategory::names()));

        return view('whatsapp.index', [
            'classes' => $classes,
            'counts' => Partner::query()->where('kind', 'teacher')->selectRaw('class_level, count(*) as n')->groupBy('class_level')->pluck('n', 'class_level'),
            'teachers' => Partner::query()->where('kind', 'teacher')->count(),
            'books' => Book::query()->where('is_active', true)->orderBy('sort_order')->get(['title', 'price']),
        ]);
    }

    /** Recipient list (HTML) for the chosen filters. */
    public function audience(Request $request): View
    {
        $rows = $this->audienceQuery($request)->with('district:id,name')->orderBy('name')->limit(5000)->get(['id', 'name', 'phone', 'institution', 'class_level', 'district_id']);

        return view('whatsapp.audience', ['rows' => $rows]);
    }

    private function audienceQuery(Request $request): Builder
    {
        $classes = array_values(array_intersect(explode(',', (string) $request->input('classes', '')), \App\Models\ClassCategory::names()));
        $q = Partner::query()->where('kind', 'teacher')->when($classes, fn ($w) => $w->whereIn('class_level', $classes));
        $division = trim((string) $request->input('division'));
        $district = trim((string) $request->input('district'));
        $upazila = trim((string) $request->input('upazila'));
        if ($district !== '' && $upazila !== '') {
            $q->whereHas('upazila', fn ($u) => $u->where('name', $upazila)->whereHas('district', fn ($d) => $d->where('name', $district)));
        } elseif ($district !== '') {
            $q->whereHas('district', fn ($d) => $d->where('name', $district));
        } elseif ($division !== '') {
            $q->whereHas('district.division', fn ($d) => $d->where('name', $division));
        }

        return $q;
    }

    public function history(Request $request): JsonResponse
    {
        return (new BroadcastsTable($request))->json();
    }

    /** Sending queue for one broadcast. */
    public function show(Broadcast $broadcast): View
    {
        $broadcast->load(['recipients.partner:id,name,phone,institution,class_level', 'user:id,name']);

        return view('whatsapp.show', ['b' => $broadcast]);
    }
}
