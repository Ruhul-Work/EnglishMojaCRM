<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Order;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Steadfast (packzy) status check by invoice (= our order number, the same
 * value the courier report's Excel uploads). A "manual cron": one run asks
 * Steadfast about every open order and moves the CRM order along:
 *   delivered         → delivered + the due amount recorded as paid (COD)
 *   partial_delivered → delivered, money left for a person to check
 *   cancelled         → cancelled (before shipping) / returned (after)
 *   anything else     → shipped (it is with the courier)
 * Orders Steadfast does not know (404) are left alone.
 * Only the status changes here: stock is NOT given back to the website.
 */
class Steadfast
{
    public const COURIER = 'স্টেডফাস্ট (Steadfast)';

    /** Orders still open with the courier. */
    public const OPEN = ['new', 'processing', 'shipped'];

    public function configured(): bool
    {
        return (string) config('services.steadfast.api_key') !== '' && (string) config('services.steadfast.secret_key') !== '';
    }

    /**
     * delivery_status per invoice; null = not found / no answer.
     *
     * @param  string[]  $invoices
     * @return array<string, ?string>
     */
    public function statuses(array $invoices): array
    {
        $out = [];
        $base = rtrim((string) config('services.steadfast.url'), '/');
        $headers = ['Api-Key' => (string) config('services.steadfast.api_key'), 'Secret-Key' => (string) config('services.steadfast.secret_key')];
        foreach (array_chunk(array_values($invoices), 10) as $chunk) {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn ($inv) => $pool->as($inv)->withHeaders($headers)->acceptJson()->timeout((int) config('services.steadfast.timeout', 15))
                    ->get($base.'/status_by_invoice/'.rawurlencode($inv)),
                $chunk,
            ));
            foreach ($chunk as $inv) {
                $r = $responses[$inv] ?? null;
                $status = $r instanceof Response && $r->successful() ? $r->json('delivery_status') : null;
                $out[$inv] = is_string($status) && $status !== '' && $status !== '404' ? strtolower($status) : null;
            }
        }

        return $out;
    }

    /**
     * Check open orders from the last $days days and update them.
     *
     * @return array{checked:int, notFound:int, delivered:int, shipped:int, cancelled:int, returned:int, same:int, changes:array}
     */
    public function sync(?int $userId, int $days = 90): array
    {
        $orders = Order::query()->withTotals()->whereIn('orders.status', self::OPEN)
            ->where('orders.created_at', '>=', now()->subDays($days)->startOfDay())
            ->orderBy('orders.id')->get()->keyBy('order_no');
        $sum = ['checked' => $orders->count(), 'notFound' => 0, 'delivered' => 0, 'shipped' => 0, 'cancelled' => 0, 'returned' => 0, 'same' => 0, 'changes' => []];
        if ($orders->isEmpty()) {
            return $sum;
        }

        foreach ($this->statuses($orders->keys()->all()) as $no => $sf) {
            $order = $orders[$no];
            if ($sf === null) {
                $sum['notFound']++;

                continue;
            }
            $to = $this->apply($order, $sf, $userId);
            $to ? $sum[$to]++ : $sum['same']++;
            if ($to) {
                $sum['changes'][] = ['order' => $no, 'steadfast' => $sf, 'status' => $to];
            }
        }

        return $sum;
    }

    /** Move one order by the Steadfast status. Returns the new CRM status, or null when nothing changed. */
    public function apply(Order $order, string $sf, ?int $userId): ?string
    {
        $note = 'Steadfast: '.$sf;
        $to = match (true) {
            $sf === 'delivered', $sf === 'partial_delivered' => 'delivered',
            $sf === 'cancelled' => $order->status === 'shipped' ? 'returned' : 'cancelled',
            default => $order->status === 'shipped' ? null : 'shipped',
        };
        if ($to === null || $to === $order->status) {
            return null;
        }

        DB::transaction(function () use ($order, $to, $sf, $note, $userId) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! in_array($locked->status, self::OPEN, true)) {
                return;
            }
            $changes = ['status' => $to];
            if (! $locked->courier) {
                $changes['courier'] = self::COURIER;
            }
            $locked->update($changes);
            $text = $sf === 'partial_delivered' ? $note.' — আংশিক ডেলিভারি: টাকা ও ফেরত বই মিলিয়ে নিন' : $note;
            $locked->history()->create(['status' => $to, 'note' => $text, 'user_id' => $userId, 'created_at' => now()]);

            // COD: Steadfast collected whatever was still due.
            if ($sf === 'delivered' && ($due = round($locked->dueAmount(), 2)) > 0) {
                $locked->payments()->create(['amount' => $due, 'method' => 'cash', 'note' => 'Steadfast COD', 'user_id' => $userId, 'paid_at' => now()]);
            }
            $order->setRawAttributes($locked->getAttributes(), true);
        });
        if ($order->status !== $to) {
            return null; // changed by someone else meanwhile
        }

        ActivityLog::record("{$order->order_no} অবস্থা: ".label('order', $to)." ({$note})");

        return $to;
    }
}
