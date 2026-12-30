<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\StockOperation;
use App\Services\Inventory;
use App\Services\StoreApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** englishmoja.com product sync and stock actions. */
class StockController extends Controller
{
    public function __construct(private Inventory $inventory) {}

    /** Website products → book list, then current stock. */
    public function sync(): JsonResponse
    {
        try {
            $s = $this->inventory->syncProducts();
        } catch (StoreApiException $e) {
            $this->fail('sync', $e->bangla());
        }
        ActivityLog::record("ওয়েবসাইট থেকে বই সিঙ্ক — {$s['total']}টি প্রোডাক্ট, নতুন {$s['created']}, আপডেট ".($s['updated'] + $s['linked']));

        $msg = bn($s['total']).'টি প্রোডাক্ট সিঙ্ক হয়েছে — নতুন '.bn($s['created']).', আপডেট '.bn($s['updated'] + $s['linked']);
        if ($s['unlinked']) {
            $msg .= '। '.bn($s['unlinked']).'টি বই ওয়েবসাইটের সাথে লিংক নেই';
        }

        return response()->json(['message' => $msg, 'stats' => $s, 'warn' => $s['unlinked'] > 0]);
    }

    public function refresh(): JsonResponse
    {
        if (! $this->inventory->writeEnabled()) {
            $this->fail('stock', 'লাইভ স্টক বন্ধ (EM_LIVE_STOCK_LIBRARY / EM_LIVE_STOCK_TEACHER) — সব বই স্টকে আছে ধরা হচ্ছে।');
        }
        try {
            $n = $this->inventory->refreshStock();
        } catch (StoreApiException $e) {
            $this->fail('stock', $e->bangla());
        }

        return response()->json(['message' => bn($n).'টি বইয়ের স্টক আপডেট হয়েছে']);
    }

    /** Live stock for the order / courtesy / intake forms: ?books=code1,code2&kind=library|teacher (the partner's switch) */
    public function check(Request $request): JsonResponse
    {
        $codes = array_filter(explode(',', (string) $request->query('books')));
        $kind = in_array($request->query('kind'), ['library', 'teacher'], true) ? $request->query('kind') : null;
        $live = $this->inventory->writeEnabled($kind); // off: no hints, every book counts as in stock

        return response()->json([
            'enabled' => $live,
            'items' => $codes && $live ? $this->inventory->liveStock($codes) : [],
        ]);
    }

    public function retry(StockOperation $operation): JsonResponse
    {
        $op = $this->inventory->retry($operation);

        return response()->json([
            'message' => $op->status === 'done' ? 'ওয়েবসাইটে পাঠানো হয়েছে' : 'আবারও ব্যর্থ: '.$op->message,
            'warn' => $op->status !== 'done',
        ]);
    }

    /** Books physically received back: items[book_id] = copies. */
    public function returns(Request $request, Order $order): JsonResponse
    {
        $v = $request->validate(['items' => ['required', 'array'], 'items.*' => ['nullable', 'integer', 'min:0']]);
        $op = $this->inventory->returnItems($order, $v['items']);

        return response()->json([
            'message' => $op->status === 'done' ? bn($op->copies()).' কপি রিটার্ন — স্টক ওয়েবসাইটে ফেরত গেছে' : 'রিটার্ন রেকর্ড হয়েছে, কিন্তু ওয়েবসাইটে যায়নি: '.$op->message,
            'warn' => $op->status !== 'done',
        ]);
    }
}
