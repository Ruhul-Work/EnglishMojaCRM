<?php

namespace App\Tables;

use App\Models\CourtesyShipment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Every courtesy copy in one list: separate sample shipments plus the courtesy
 * copies given with orders (EM-04). Order rows come straight from the order, so
 * nothing is stored twice; their id is negative (-orders.id) and their status
 * follows the order's status.
 */
class CourtesyTable extends Table
{
    protected string $view = 'tables.courtesy';

    protected array $sorts = ['date' => 'courtesy_shipments.sent_on', 'copies' => 'courtesy_shipments.copies'];

    protected string $defaultSort = 'date';

    public ?int $partnerId = null;

    public const ORDER_STATUS = "case o.status when 'shipped' then 'sent' when 'delivered' then 'delivered' else 'preparing' end";

    protected function query(): Builder
    {
        $source = $this->str('source');
        $shipments = DB::table('courtesy_shipments as cs')
            ->selectRaw("cs.id, cs.partner_id, cs.sent_on, cs.status, cs.tracking_no, cs.note, cs.user_id, null as order_id, null as order_no, 'cz' as src")
            ->selectRaw('(select coalesce(sum(ci.qty), 0) from courtesy_items ci where ci.courtesy_shipment_id = cs.id) as copies');
        $orders = DB::table('orders as o')
            ->selectRaw('-o.id as id, o.partner_id, date(o.created_at) as sent_on, '.self::ORDER_STATUS.' as status, o.tracking_no, null as note, o.user_id, o.id as order_id, o.order_no, \'order\' as src')
            ->selectRaw('(select coalesce(sum(oi.courtesy_qty), 0) from order_items oi where oi.order_id = o.id) as copies')
            ->whereNotIn('o.status', ['cancelled', 'returned'])
            ->whereExists(fn ($w) => $w->selectRaw('1')->from('order_items as oi')->whereColumn('oi.order_id', 'o.id')->where('oi.courtesy_qty', '>', 0));
        $union = match ($source) {
            'separate' => $shipments,
            'order' => $orders,
            default => $shipments->unionAll($orders),
        };

        $q = CourtesyShipment::query()->fromSub($union, 'courtesy_shipments')->select('courtesy_shipments.*')
            ->with(['partner:id,name,institution,phone', 'items.book:id,code,title', 'orderItems.book:id,code,title', 'user:id,name'])
            ->join('partners', 'partners.id', '=', 'courtesy_shipments.partner_id');

        if ($this->partnerId) {
            $q->where('courtesy_shipments.partner_id', $this->partnerId);
        }
        if (in_array($this->str('status'), ['preparing', 'sent', 'delivered'], true)) {
            $q->where('courtesy_shipments.status', $this->str('status'));
        }
        $this->month($q, 'courtesy_shipments.sent_on');

        $s = $this->str('q');
        if ($s !== '') {
            $q->where(function (Builder $w) use ($s) {
                $w->where('partners.name', 'like', "%{$s}%")->orWhere('partners.institution', 'like', "%{$s}%")
                    ->orWhere('courtesy_shipments.order_no', 'like', "%{$s}%")
                    ->orWhereHas('items.book', fn ($b) => $b->where('title', 'like', "%{$s}%"))
                    ->orWhereHas('orderItems.book', fn ($b) => $b->where('title', 'like', "%{$s}%"));
                if (strlen(phone_digits($s)) >= 3 && preg_match('/^[\d\s+\-০-৯]+$/u', $s)) {
                    $w->orWhere('partners.phone', 'like', '%'.phone_digits($s).'%');
                }
            });
        }

        return $q;
    }

    protected function extra(): array
    {
        return ['compact' => (bool) $this->partnerId];
    }
}
