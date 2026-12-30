<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Per-partner totals as correlated sub-selects, so lists can filter, sort
 * and paginate on them in SQL. Cancelled orders never count.
 */
class PartnerStats
{
    public const ORDERS = "(select count(*) from orders o where o.partner_id = partners.id and o.status not in ('cancelled', 'returned'))";

    public const COPIES = "(select coalesce(sum(oi.qty), 0) from order_items oi join orders o on o.id = oi.order_id where o.partner_id = partners.id and o.status not in ('cancelled', 'returned'))";

    public const AMOUNT = "(select coalesce(sum(o.total), 0) from orders o where o.partner_id = partners.id and o.status not in ('cancelled', 'returned'))";

    public const PAID = "(select coalesce(sum(op.amount), 0) from order_payments op join orders o on o.id = op.order_id where o.partner_id = partners.id and o.status not in ('cancelled', 'returned'))";

    /** Courtesy copies: separate shipments plus copies given with orders (EM-04). */
    public const COURTESY = "((select coalesce(sum(ci.qty), 0) from courtesy_items ci join courtesy_shipments cs on cs.id = ci.courtesy_shipment_id where cs.partner_id = partners.id)"
        ." + (select coalesce(sum(oi.courtesy_qty), 0) from order_items oi join orders o on o.id = oi.order_id where o.partner_id = partners.id and o.status not in ('cancelled', 'returned')))";

    public const COURTESY_COUNT = "((select count(*) from courtesy_shipments cs where cs.partner_id = partners.id)"
        ." + (select count(*) from orders o where o.partner_id = partners.id and o.status not in ('cancelled', 'returned') and exists (select 1 from order_items oi where oi.order_id = o.id and oi.courtesy_qty > 0)))";

    public const LAST_CALL = '(select max(c.created_at) from calls c where c.partner_id = partners.id)';

    public const CALLS = '(select count(*) from calls c where c.partner_id = partners.id)';

    public static function apply(Builder $query): Builder
    {
        $query->getQuery()->columns ?: $query->select('partners.*');

        return $query->selectRaw(self::ORDERS.' as orders_total')
            ->selectRaw(self::COPIES.' as copies_total')
            ->selectRaw(self::AMOUNT.' as amount_total')
            ->selectRaw('('.self::AMOUNT.' - '.self::PAID.') as due_total')
            ->selectRaw(self::COURTESY.' as courtesy_total')
            ->selectRaw(self::COURTESY_COUNT.' as courtesy_count')
            ->selectRaw(self::LAST_CALL.' as last_call_at')
            ->selectRaw(self::CALLS.' as calls_total');
    }

    /** Totals for one partner (profile page). */
    public static function for(int $partnerId): object
    {
        $row = \App\Models\Partner::query()->whereKey($partnerId)->tap(fn ($q) => self::apply($q))->first();

        return (object) [
            'orders' => (int) $row->orders_total,
            'copies' => (int) $row->copies_total,
            'amount' => (float) $row->amount_total,
            'due' => max(0, (float) $row->due_total),
            'courtesy' => (int) $row->courtesy_total,
            'courtesyCount' => (int) $row->courtesy_count,
            'last' => $row->last_call_at,
            'calls' => (int) $row->calls_total,
        ];
    }
}
