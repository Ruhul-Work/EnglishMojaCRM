<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Intake;
use App\Models\Partner;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IntakeController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'partnerId' => ['required', 'integer', 'exists:partners,id'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.bookId' => ['required', 'string'],
            'items.*.qty' => ['required', 'integer', 'min:0', 'max:100000'],
            'items.*.courtesy' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $v['items'] = array_values(array_filter($v['items'], fn ($i) => (int) $i['qty'] + (int) ($i['courtesy'] ?? 0) > 0));
        if (! $v['items']) {
            $this->fail('items', 'অন্তত একটি বইয়ের কপি দিন।');
        }
        $books = $this->bookIds(array_column($v['items'], 'bookId'));

        $intake = DB::transaction(function () use ($v, $books, $request) {
            $intake = Intake::create([
                'partner_id' => $v['partnerId'],
                'note' => $v['note'] ?? null,
                'status' => 'waiting',
                'user_id' => $request->user()->id,
            ]);
            foreach ($v['items'] as $item) {
                $intake->items()->create(['book_id' => $books[$item['bookId']], 'qty' => $item['qty'], 'courtesy_qty' => (int) ($item['courtesy'] ?? 0)]);
            }

            return $intake;
        });
        ActivityLog::record('অর্ডার রিসিভ — '.Partner::query()->whereKey($v['partnerId'])->value('name'));

        // Someone who can place orders does not wait for "admin approval": the intake
        // opens straight in the order form, prefilled, to set prices and place it.
        if ($request->user()->can('orders.create')) {
            return response()->json([
                'intake' => Present::intake($intake->load('items')),
                'message' => 'রিসিভ হয়েছে — দর ঠিক করে অর্ডার প্লেস করুন',
                'redirect' => route('orders.create', ['intake' => $intake->id]),
            ], 201);
        }

        return response()->json(['intake' => Present::intake($intake->load('items'))], 201);
    }

    public function reject(Request $request, Intake $intake): JsonResponse
    {
        if ($intake->status !== 'waiting') {
            $this->fail('status', 'এই রিসিভটি আর অপেক্ষায় নেই।');
        }
        $intake->update(['status' => 'rejected', 'processed_by' => $request->user()->id, 'processed_at' => now()]);
        ActivityLog::record('অর্ডার রিসিভ বাতিল — '.$intake->partner?->name);

        return response()->json(['intake' => Present::intake($intake->load('items'))]);
    }
}
