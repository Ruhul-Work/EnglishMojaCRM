<?php

namespace App\Tables;

use App\Models\District;
use App\Support\ReportRange;
use Illuminate\Database\Eloquent\Builder;

/** Sales per district for teachers or libraries. */
class DistrictSalesTable extends Table
{
    protected string $view = 'tables.district-sales';

    protected array $sorts = ['amount' => 'amount_total', 'orders' => 'orders_total', 'partners' => 'partners_total', 'name' => 'districts.name'];

    protected string $defaultSort = 'amount';

    private function kind(): string
    {
        return $this->str('kind') === 'library' ? 'library' : 'teacher';
    }

    /** EM-12: only orders inside the report's date range. */
    private function range(): string
    {
        $r = ReportRange::fromRequest($this->request);

        return "o.created_at >= '{$r->from->toDateTimeString()}' and o.created_at <= '{$r->to->toDateTimeString()}'";
    }

    private function orders(string $agg): string
    {
        return "(select {$agg} from orders o join partners p on p.id = o.partner_id where o.district_id = districts.id and o.status not in ('cancelled', 'returned') and p.kind = '{$this->kind()}' and {$this->range()})";
    }

    protected function query(): Builder
    {
        $q = District::query()->select('districts.*')->with('division:id,name')
            ->selectRaw($this->orders('coalesce(sum(o.total), 0)').' as amount_total')
            ->selectRaw($this->orders('count(*)').' as orders_total')
            ->selectRaw("(select count(*) from partners p where p.district_id = districts.id and p.kind = '{$this->kind()}') as partners_total");

        if ($this->str('empty') !== '1') {
            $q->whereRaw($this->orders('count(*)').' > 0');
        }
        if ($this->str('division') !== '') {
            $q->whereHas('division', fn ($d) => $d->where('name', $this->str('division')));
        }
        if ($this->str('q') !== '') {
            $q->where('districts.name', 'like', '%'.$this->str('q').'%');
        }

        return $q;
    }

    protected function extra(): array
    {
        $r = ReportRange::fromRequest($this->request);
        $total = (float) $r->apply(\App\Models\Order::query()->live()->join('partners', 'partners.id', '=', 'orders.partner_id')->where('partners.kind', $this->kind()), 'orders.created_at')->sum('orders.total');

        return ['total' => max(1, $total), 'kind' => $this->kind()];
    }

    protected function isFiltered(): bool
    {
        return collect($this->request->only(['q', 'division']))->filter()->isNotEmpty();
    }
}
