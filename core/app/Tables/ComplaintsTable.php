<?php

namespace App\Tables;

use App\Models\Complaint;
use Illuminate\Database\Eloquent\Builder;

class ComplaintsTable extends Table
{
    protected string $view = 'tables.complaints';

    protected array $sorts = [
        // unresolved first, then by priority, then newest
        'priority' => "(case when complaints.status = 'resolved' then 1 else 0 end) asc, (case complaints.priority when 'high' then 0 when 'medium' then 1 else 2 end)",
        'date' => 'complaints.created_at',
    ];

    protected string $defaultSort = 'priority';

    protected string $defaultDir = 'asc';

    protected function query(): Builder
    {
        $q = Complaint::query()->select('complaints.*')
            ->with(['partner:id,name,phone,kind', 'order:id,order_no', 'user:id,name', 'updates.user:id,name'])->withCount('updates')
            ->leftJoin('partners', 'partners.id', '=', 'complaints.partner_id');

        $tab = $this->request->input('tab', 'active');
        match ($tab) {
            'active' => $q->where('complaints.status', '!=', 'resolved'),
            'open', 'progress', 'resolved' => $q->where('complaints.status', $tab),
            default => null,
        };
        if (in_array($this->str('priority'), ['high', 'medium', 'low'], true)) {
            $q->where('complaints.priority', $this->str('priority'));
        }
        $this->search($q, ['complaints.subject', 'complaints.detail', 'partners.name'], 'partners.phone');

        return $q;
    }

    protected function sorted(Builder $query, string $sort, string $dir): Builder
    {
        if ($sort === 'priority') {
            // the expression carries its own first direction; the priority order follows $dir
            $query->orderByRaw($this->sorts['priority'].' '.$dir)->orderBy('complaints.created_at', 'desc');

            return $query->orderBy('complaints.id', 'desc');
        }

        return parent::sorted($query, $sort, $dir);
    }

    protected function isFiltered(): bool
    {
        return $this->str('q') !== '' || $this->str('priority') !== '';
    }

    protected function extra(): array
    {
        return ['tab' => $this->request->input('tab', 'active')];
    }
}
