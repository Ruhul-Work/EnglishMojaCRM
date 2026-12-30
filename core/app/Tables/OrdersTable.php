<?php

namespace App\Tables;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable extends Table
{
    protected string $view = 'tables.orders';

    protected array $sorts = [
        'date' => 'orders.created_at',
        'total' => 'orders.total',
        'due' => '(orders.total - '.Order::PAID_SQL.')',
    ];

    protected string $defaultSort = 'date';

    public ?int $partnerId = null;

    protected function query(): Builder
    {
        $q = Order::query()->withTotals()
            ->with(['partner:id,name,phone,kind,institution', 'district:id,name,division_id', 'district.division:id,name', 'upazila:id,name', 'items.book:id,code,title', 'user:id,name', 'parent:id,order_no'])
            ->join('partners', 'partners.id', '=', 'orders.partner_id');

        if ($this->partnerId) {
            $q->where('orders.partner_id', $this->partnerId);
        }
        if (in_array($this->str('kind'), ['teacher', 'library'], true)) {
            $q->where('partners.kind', $this->str('kind'));
        }
        if (in_array($this->str('status'), Order::STATUSES, true)) {
            $q->where('orders.status', $this->str('status'));
        }
        match ($this->str('pay')) {
            'paid' => $q->live()->whereRaw('orders.total <= '.Order::PAID_SQL),
            'partial' => $q->live()->whereRaw(Order::PAID_SQL.' > 0')->whereRaw('orders.total > '.Order::PAID_SQL),
            'due' => $q->withDue(),
            'refund' => $q->whereIn('orders.status', Order::DEAD)->whereRaw(Order::PAID_SQL.' > 0'),
            default => null,
        };
        $this->month($q, 'orders.created_at');

        $s = $this->str('q');
        if ($s !== '' && preg_match('/^(em-?)?\d{3,}$/i', en_digits($s)) && ! preg_match('/^01/', en_digits($s))) {
            $q->where('orders.order_no', 'like', '%'.preg_replace('/\D/', '', en_digits($s)).'%');
        } else {
            $this->search($q, ['partners.name', 'partners.institution', 'orders.order_no'], 'partners.phone');
        }

        return $q;
    }

    protected function extra(): array
    {
        return ['compact' => (bool) $this->partnerId];
    }

    protected function csvHeader(): array
    {
        return ['অর্ডার', 'তারিখ', 'নাম', 'ধরন', 'প্রতিষ্ঠান', 'ফোন', 'বিভাগ', 'জেলা', 'থানা / উপজেলা', 'বই', 'কেনা কপি', 'সৌজন্য কপি', 'মোট দাম', 'অতিরিক্ত ছাড়', 'পরিশোধযোগ্য', 'পেমেন্ট', 'ডেলিভারি', 'অবস্থা', 'পরিশোধিত', 'বকেয়া', 'কুরিয়ার', 'ট্র্যাকিং', 'তৈরি করেছেন'];
    }

    protected function csvRow($o): array
    {
        return [
            $o->order_no, $o->created_at?->toDateString(), $o->partner?->name, label('kind', $o->partner?->kind), $o->partner?->institution,
            $o->phone ?: $o->partner?->phone, $o->district?->division?->name, $o->district?->name, $o->upazila?->name,
            $o->items->map(fn ($i) => ($i->book->title ?? '?').' x'.$i->qty.' @'.(float) $i->unit_price)->implode('; '),
            $o->copies(), $o->items->sum('courtesy_qty'), (float) $o->subtotal, (float) $o->extra_discount, (float) $o->total,
            label('payment', $o->payment_method), label('delivery', $o->delivery_type), label('order', $o->status),
            $o->paidAmount(), $o->dueAmount(), $o->courier, $o->tracking_no, $o->user?->name,
        ];
    }
}
