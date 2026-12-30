<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\Call;
use App\Models\Partner;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * WhatsApp broadcast queue. Messages are sent by staff from their own WhatsApp
 * (wa.me links); the CRM records who received what and logs it as a contact.
 */
class BroadcastController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:4000'],
            'classes' => ['nullable', 'array'],
            'classes.*' => [Rule::in(\App\Models\ClassCategory::names())],
            'recipients' => ['required', 'array', 'min:1', 'max:5000'],
            'recipients.*' => ['integer', 'distinct'],
        ]);
        $ids = Partner::query()->where('kind', 'teacher')->whereIn('id', $v['recipients'])->pluck('id')->all();
        if (! $ids) {
            $this->fail('recipients', 'অন্তত একজন শিক্ষক বেছে নিন।');
        }
        $order = array_flip(array_map('intval', $v['recipients']));
        usort($ids, fn ($a, $b) => $order[$a] <=> $order[$b]);

        $broadcast = DB::transaction(function () use ($v, $ids, $request) {
            $b = Broadcast::create([
                'title' => trim($v['title']),
                'message' => $v['message'],
                'classes' => array_values($v['classes'] ?? []),
                'user_id' => $request->user()->id,
            ]);
            $b->recipients()->createMany(array_map(fn ($id) => ['partner_id' => $id], $ids));

            return $b;
        });
        ActivityLog::record('WhatsApp বার্তা তৈরি — '.$broadcast->title.', '.count($ids).' জন');

        return response()->json([
            'broadcast' => Present::broadcast($broadcast->load('recipients')),
            'message' => 'বার্তা তৈরি হয়েছে — এখন একজন একজন করে পাঠান',
            'redirect' => route('whatsapp.show', $broadcast),
        ], 201);
    }

    /** Mark one recipient as sent and log the message on that teacher's contact history. */
    public function send(Request $request, Broadcast $broadcast, Partner $partner): JsonResponse
    {
        $recipient = BroadcastRecipient::query()
            ->where('broadcast_id', $broadcast->id)->where('partner_id', $partner->id)->firstOrFail();

        $call = null;
        if (! $recipient->sent_at) {
            $call = DB::transaction(function () use ($recipient, $broadcast, $partner, $request) {
                $now = now();
                $recipient->update(['sent_at' => $now, 'sent_by' => $request->user()->id]);

                return Call::create([
                    'partner_id' => $partner->id,
                    'channel' => 'whatsapp',
                    'direction' => 'out',
                    'note' => 'WhatsApp বার্তা: '.$broadcast->title,
                    'user_id' => $request->user()->id,
                    'created_at' => $now,
                ]);
            });
        }

        return response()->json([
            'broadcast' => Present::broadcast($broadcast->load('recipients')),
            'call' => $call ? Present::call($call) : null,
        ]);
    }
}
