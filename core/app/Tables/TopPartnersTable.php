<?php

namespace App\Tables;

use App\Models\Order;
use App\Models\Partner;
use App\Support\ReportRange;
use Illuminate\Database\Eloquent\Builder;

/** Best customers by money spent inside the report's date range (EM-12). */
class TopPartnersTable extends Table
{
    protected string $view = 'tables.top-partners';

    protected array $sorts = ['amount' => 'amount_total', 'orders' => 'orders_total', 'copies' => 'copies_total', 'due' => 'due_total'];

    protected string $defaultSort = 'amount';

    private function kind(): string
    {
        return $this->str('kind') === 'library' ? 'library' : 'teacher';
    }

    protected function query(): Builder
    {
        $r = ReportRange::fromRequest($this->request);
        $agg = $r->apply(Order::query()->live(), 'orders.created_at')->groupBy('orders.partner_id')
            ->selectRaw('orders.partner_id, count(*) as orders_total, sum(orders.total) as amount_total, sum('.Order::COPIES_SQL.') as copies_total, sum(orders.total) - sum('.Order::PAID_SQL.') as due_total')
            ->toBase();

        $q = Partner::query()->joinSub($agg, 'agg', 'agg.partner_id', '=', 'partners.id')
            ->select('partners.*', 'agg.orders_total', 'agg.amount_total', 'agg.copies_total', 'agg.due_total')
            ->with(['district:id,name,division_id', 'upazila:id,name'])
            ->where('partners.kind', $this->kind());
        $this->geo($q, 'partners.district_id');
        $this->search($q, ['partners.name', 'partners.institution'], 'partners.phone');

        return $q;
    }

    protected function extra(): array
    {
        $max = (float) (clone $this->query())->reorder()->max('agg.amount_total');

        return ['max' => max(1, $max), 'kind' => $this->kind()];
    }

    protected function isFiltered(): bool
    {
        return collect($this->request->only(['q', 'division', 'district', 'upazila']))->filter()->isNotEmpty();
    }
}
