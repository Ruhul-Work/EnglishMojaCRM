<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Upazila;
use App\Support\Geo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** “+ তালিকায় নেই”: a থানা / উপজেলা missing from the bundled list, added from a form. */
class UpazilaController extends Controller
{
    public function store(Request $request, Geo $geo): JsonResponse
    {
        $v = $request->validate([
            'division' => ['required', 'string'],
            'district' => ['required', 'string'],
            'name' => ['required', 'string', 'max:80'],
        ], ['name.required' => 'থানা / উপজেলার নাম লিখুন।']);
        $district = $this->district($v['division'], $v['district']);
        $name = trim(preg_replace('/\s+/u', ' ', $v['name']));

        $existing = Upazila::query()->where('district_id', $district->id)->get()
            ->first(fn ($u) => mb_strtolower($u->name) === mb_strtolower($name));
        $created = ! $existing;
        $upazila = $existing ?? Upazila::create(['district_id' => $district->id, 'name' => $name, 'sort_order' => 0]);
        if ($created) {
            ActivityLog::record("নতুন থানা / উপজেলা — {$name}, {$district->name}");
        }
        $geo->forget();

        return response()->json([
            'name' => $upazila->name,
            'district' => $district->name,
            'list' => $geo->upazilas()[$district->name] ?? [],
            'message' => $created ? "“{$name}” যুক্ত হয়েছে" : "“{$upazila->name}” আগেই তালিকায় আছে",
        ], $created ? 201 : 200);
    }
}
