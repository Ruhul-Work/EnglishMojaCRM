<?php

namespace App\Tables;

use App\Models\Partner;
use App\Support\PartnerStats;
use Illuminate\Database\Eloquent\Builder;

/** Teachers who got courtesy copies: how many copies they bought for each free one. Lowest ratio first. */
class CourtesyRatioTable extends Table
{
    protected string $view = 'tables.courtesy-ratio';

    protected array $sorts = [
        'ratio' => '('.PartnerStats::COPIES.' / nullif('.PartnerStats::COURTESY.', 0))',
        'courtesy' => 'courtesy_total',
        'copies' => 'copies_total',
        'name' => 'partners.name',
    ];

    protected string $defaultSort = 'ratio';

    protected string $defaultDir = 'asc';

    protected function query(): Builder
    {
        $q = PartnerStats::apply(Partner::query())->where('partners.kind', 'teacher')->whereRaw(PartnerStats::COURTESY.' > 0');

        match ($this->str('tag')) {
            'only' => $q->whereRaw(PartnerStats::ORDERS.' = 0'),
            'watch' => $q->whereRaw(PartnerStats::ORDERS.' > 0')->whereRaw(PartnerStats::COPIES.' < 5 * '.PartnerStats::COURTESY),
            'good' => $q->whereRaw(PartnerStats::COPIES.' >= 5 * '.PartnerStats::COURTESY),
            default => null,
        };
        $this->search($q, ['partners.name', 'partners.institution'], 'partners.phone');

        return $q;
    }

    protected function isFiltered(): bool
    {
        return $this->str('q') !== '' || $this->str('tag') !== '';
    }
}
