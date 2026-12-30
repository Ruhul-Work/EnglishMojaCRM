<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Call;
use App\Models\Partner;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CallController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'partnerId' => ['required', 'integer', 'exists:partners,id'],
            'channel' => ['required', Rule::in(['phone', 'whatsapp', 'sms', 'email'])],
            'direction' => ['required', Rule::in(['in', 'out'])],
            'note' => ['required', 'string', 'max:2000'],
            'followUp' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $call = Call::create([
            'partner_id' => $v['partnerId'],
            'channel' => $v['channel'],
            'direction' => $v['direction'],
            'note' => trim($v['note']),
            'follow_up_on' => $v['followUp'] ?? null,
            'user_id' => $request->user()->id,
        ]);

        $name = Partner::query()->whereKey($v['partnerId'])->value('name');
        ActivityLog::record(($v['channel'] === 'whatsapp' && $v['direction'] === 'out' ? 'WhatsApp বার্তা — ' : 'কল লগ — ').$name);

        return response()->json(['call' => Present::call($call)], 201);
    }

    public function done(Call $call): JsonResponse
    {
        if (! $call->follow_up_done) {
            $call->update(['follow_up_done' => true, 'follow_up_done_at' => now()]);
            ActivityLog::record('ফলো-আপ সম্পন্ন — '.$call->partner?->name);
        }

        return response()->json(['call' => Present::call($call)]);
    }
}
