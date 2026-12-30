<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CourtesyShipment;
use App\Models\Partner;
use App\Services\Inventory;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CourtesyController extends Controller
{
    private const STATUS = ['preparing' => 'প্রস্তুত হচ্ছে', 'sent' => 'পাঠানো হয়েছে', 'delivered' => 'পৌঁছেছে'];

    public function store(Request $request, Inventory $inventory): JsonResponse
    {
        $request->merge(['phone' => Partner::normalizePhone($request->input('phone')) ?: null]);
        $v = $request->validate([
            'partnerId' => ['required', 'integer', Rule::exists('partners', 'id')->where('kind', 'teacher')],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.bookId' => ['required', 'string'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:10000'],
            'date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', Rule::in(array_keys(self::STATUS))],
            'tracking' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'regex:/^01\d{9}$/'],
            'division' => ['nullable', 'string'],
            'district' => ['nullable', 'string'],
            'upazila' => ['nullable', 'string', 'max:80'],
        ], ['partnerId.exists' => 'সৌজন্য কপি শুধু শিক্ষককে দেওয়া যায়।', 'phone.regex' => '১১ সংখ্যার সঠিক মোবাইল নম্বর দিন।']);

        $partner = Partner::findOrFail($v['partnerId']);
        if (! empty($v['district'])) {
            $district = $this->district($v['division'] ?? '', $v['district']);
            $districtId = $district->id;
            $upazilaId = ! empty($v['upazila']) ? $this->upazila($district, $v['upazila'])->id : null;
        } else {
            [$districtId, $upazilaId] = [$partner->district_id, $partner->upazila_id];
        }
        $books = $this->bookIds(array_column($v['items'], 'bookId'));

        $shipment = DB::transaction(function () use ($v, $partner, $districtId, $upazilaId, $books, $request, $inventory) {
            $s = CourtesyShipment::create([
                'partner_id' => $partner->id,
                'sent_on' => $v['date'],
                'status' => $v['status'],
                'tracking_no' => $v['tracking'] ?? null,
                'note' => $v['note'] ?? null,
                'phone' => $v['phone'] ?? $partner->phone,
                'address' => $v['address'] ?? $partner->address,
                'district_id' => $districtId,
                'upazila_id' => $upazilaId,
                'user_id' => $request->user()->id,
            ]);
            foreach ($v['items'] as $item) {
                $s->items()->create(['book_id' => $books[$item['bookId']], 'qty' => $item['qty']]);
            }
            $inventory->deductCourtesy($s);

            return $s;
        });
        $copies = array_sum(array_column($v['items'], 'qty'));
        ActivityLog::record("সৌজন্য কপি — {$partner->name}, {$copies} কপি");

        $res = ['courtesy' => Present::courtesy($shipment->load('items'))];
        if ($shipment->stock_state === 'failed') {
            $res['warn'] = true;
            $res['message'] = 'সৌজন্য কপি যুক্ত হয়েছে, কিন্তু ওয়েবসাইটের স্টক কাটা যায়নি — বইয়ের তালিকা → স্টক লগ থেকে আবার পাঠান';
        }

        return response()->json($res, 201);
    }

    /** Fix a wrong entry: teacher, books, copies, date, status, tracking, note. */
    public function update(Request $request, CourtesyShipment $courtesy, Inventory $inventory): JsonResponse
    {
        $v = $request->validate([
            'partnerId' => ['required', 'integer', Rule::exists('partners', 'id')->where('kind', 'teacher')],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.bookId' => ['required', 'string'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:10000'],
            'date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', Rule::in(array_keys(self::STATUS))],
            'tracking' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['partnerId.exists' => 'সৌজন্য কপি শুধু শিক্ষককে দেওয়া যায়।']);
        $books = $this->bookIds(array_column($v['items'], 'bookId'));

        $ok = DB::transaction(function () use ($v, $books, $courtesy, $inventory) {
            $courtesy->load('items');
            $old = [];
            foreach ($courtesy->items as $i) {
                $old[$i->book_id] = ($old[$i->book_id] ?? 0) + $i->qty;
            }
            $fields = [
                'sent_on' => $v['date'], 'status' => $v['status'],
                'tracking_no' => $v['tracking'] ?? null, 'note' => $v['note'] ?? null,
            ];
            if ((int) $v['partnerId'] !== $courtesy->partner_id) {
                $partner = Partner::findOrFail($v['partnerId']);
                $fields += ['partner_id' => $partner->id, 'phone' => $partner->phone, 'address' => $partner->address, 'district_id' => $partner->district_id, 'upazila_id' => $partner->upazila_id];
            }
            $courtesy->update($fields);
            $courtesy->items()->delete();
            foreach ($v['items'] as $item) {
                $courtesy->items()->create(['book_id' => $books[$item['bookId']], 'qty' => $item['qty']]);
            }

            return $inventory->adjustCourtesy($courtesy, $old);
        });
        ActivityLog::record('সৌজন্য কপি সংশোধন — '.$courtesy->partner?->name);

        $res = ['courtesy' => Present::courtesy($courtesy->load('items')), 'message' => 'সৌজন্য কপি আপডেট হয়েছে'];
        if (! $ok) {
            $res['warn'] = true;
            $res['message'] = 'আপডেট হয়েছে, কিন্তু ওয়েবসাইটের স্টক মেলানো যায়নি — বইয়ের তালিকা → স্টক লগ থেকে আবার পাঠান';
        }

        return response()->json($res);
    }

    /** Delete a wrong entry; copies deducted on the website are given back first. */
    public function destroy(CourtesyShipment $courtesy, Inventory $inventory): JsonResponse
    {
        if (! $inventory->releaseCourtesy($courtesy)) {
            $this->fail('courtesy', 'ওয়েবসাইটে স্টক ফেরত যায়নি, তাই এন্ট্রি মোছা হয়নি। একটু পরে আবার চেষ্টা করুন।');
        }
        $name = $courtesy->partner?->name;
        $copies = (int) $courtesy->items()->sum('qty');
        $courtesy->delete();
        ActivityLog::record("সৌজন্য কপি মুছে ফেলা — {$name}, {$copies} কপি");

        return response()->json(['message' => 'সৌজন্য কপির এন্ট্রি মুছে ফেলা হয়েছে']);
    }

    public function status(Request $request, CourtesyShipment $courtesy): JsonResponse
    {
        $v = $request->validate(['status' => ['required', Rule::in(array_keys(self::STATUS))]]);
        $courtesy->update(['status' => $v['status']]);
        ActivityLog::record('সৌজন্য অবস্থা: '.self::STATUS[$v['status']].' — '.$courtesy->partner?->name);

        return response()->json(['courtesy' => Present::courtesy($courtesy->load('items'))]);
    }
}
