<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Call;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\Partner;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    private const STATUS = ['open' => 'খোলা', 'progress' => 'কাজ চলছে', 'resolved' => 'সমাধান হয়েছে'];

    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'partnerId' => ['required', 'integer', 'exists:partners,id'],
            'orderId' => ['nullable', 'string', 'exists:orders,order_no'],
            'subject' => ['required', 'string', 'max:200'],
            'detail' => ['nullable', 'string', 'max:3000'],
            'priority' => ['required', Rule::in(['high', 'medium', 'low'])],
        ]);

        $complaint = Complaint::create([
            'partner_id' => $v['partnerId'],
            'order_id' => ! empty($v['orderId']) ? Order::query()->where('order_no', $v['orderId'])->value('id') : null,
            'subject' => trim($v['subject']),
            'detail' => $v['detail'] ?? null,
            'priority' => $v['priority'],
            'status' => 'open',
            'user_id' => $request->user()->id,
        ]);
        ActivityLog::record('নতুন অভিযোগ — '.Partner::query()->whereKey($v['partnerId'])->value('name').': '.$complaint->subject);

        return response()->json(['complaint' => Present::complaint($complaint)], 201);
    }

    public function update(Request $request, Complaint $complaint): JsonResponse
    {
        $v = $request->validate([
            'status' => ['required', Rule::in(array_keys(self::STATUS))],
            'priority' => ['nullable', Rule::in(['high', 'medium', 'low'])],
            'resolution' => ['nullable', 'string', 'max:3000'],
        ]);
        if ($v['status'] === 'resolved' && blank($v['resolution'] ?? null)) {
            $this->fail('resolution', 'কীভাবে সমাধান হলো তা লিখুন।');
        }

        $resolved = $v['status'] === 'resolved';
        if ($v['status'] !== $complaint->status) {
            $complaint->updates()->create([
                'note' => (string) ($v['resolution'] ?? ''), 'from_status' => $complaint->status, 'to_status' => $v['status'],
                'user_id' => $request->user()->id, 'created_at' => now(),
            ]);
        }
        $complaint->update([
            'status' => $v['status'],
            'priority' => $v['priority'] ?? $complaint->priority,
            'resolution' => $v['resolution'] ?? null,
            'resolved_by' => $resolved ? ($complaint->resolved_by ?? $request->user()->id) : null,
            'resolved_at' => $resolved ? ($complaint->resolved_at ?? now()) : null,
        ]);
        ActivityLog::record('অভিযোগ: '.self::STATUS[$v['status']].' — '.$complaint->subject);

        return response()->json(['complaint' => Present::complaint($complaint)]);
    }

    /**
     * EM-14: add a follow-up to the complaint's timeline. A note, a status change or
     * both; closing as resolved needs a note. "Told the client by …" also goes to the call log.
     */
    public function addUpdate(Request $request, Complaint $complaint): JsonResponse
    {
        $v = $request->validate([
            'note' => ['nullable', 'string', 'max:3000'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUS))],
            'channel' => ['nullable', Rule::in(['phone', 'whatsapp', 'sms'])],
            'priority' => ['nullable', Rule::in(['high', 'medium', 'low'])],
        ]);
        $note = trim((string) ($v['note'] ?? ''));
        $to = ($v['status'] ?? null) !== $complaint->status ? ($v['status'] ?? null) : null;
        $priority = ! empty($v['priority']) && $v['priority'] !== $complaint->priority ? $v['priority'] : null;
        if ($priority && $note === '' && ! $to) {
            $note = 'অগ্রাধিকার: '.label('priority', $priority);
        }
        if ($note === '' && ! $to) {
            $this->fail('note', 'আপডেট লিখুন অথবা অবস্থা বদলান।');
        }
        if ($to === 'resolved' && $note === '') {
            $this->fail('note', 'সমাধান হিসেবে বন্ধ করতে কী করা হলো তা লিখুন।');
        }
        if ($complaint->status === 'resolved' && $to && $note === '') {
            $this->fail('note', 'আবার খুলতে চাইলে কারণ লিখুন।');
        }
        $user = $request->user();
        $channel = $v['channel'] ?? null;

        DB::transaction(function () use ($complaint, $note, $to, $channel, $user, $priority) {
            $from = $complaint->status;
            if ($priority) {
                $complaint->update(['priority' => $priority]);
            }
            if ($to) {
                $resolved = $to === 'resolved';
                $complaint->update([
                    'status' => $to,
                    'resolution' => $resolved ? $note : $complaint->resolution,
                    'resolved_by' => $resolved ? $user->id : null,
                    'resolved_at' => $resolved ? now() : null,
                ]);
            }
            $complaint->updates()->create([
                'note' => $note, 'from_status' => $to ? $from : null, 'to_status' => $to, 'channel' => $channel,
                'user_id' => $user->id, 'created_at' => now(),
            ]);
            if ($channel) {
                Call::create([
                    'partner_id' => $complaint->partner_id, 'channel' => $channel, 'direction' => 'out',
                    'note' => "অভিযোগ “{$complaint->subject}”: ".($note !== '' ? $note : self::STATUS[$to]),
                    'user_id' => $user->id,
                ]);
            }
        });
        ActivityLog::record('অভিযোগ আপডেট — '.$complaint->subject.($to ? ' ('.self::STATUS[$to].')' : ''));

        return response()->json([
            'complaint' => Present::complaint($complaint->fresh()),
            'message' => $to === 'resolved' ? 'অভিযোগ সমাধান হিসেবে বন্ধ হয়েছে' : 'আপডেট যোগ হয়েছে',
        ]);
    }
}
