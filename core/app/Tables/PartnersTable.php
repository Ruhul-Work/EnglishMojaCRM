<?php

namespace App\Tables;

use App\Models\Partner;
use App\Support\PartnerStats;
use Illuminate\Database\Eloquent\Builder;

/** Teachers or libraries (?kind=teacher|library) with their order totals. */
class PartnersTable extends Table
{
    protected string $view = 'tables.partners';

    protected array $sorts = [
        'name' => 'partners.name',
        'orders' => 'orders_total',
        'amount' => 'amount_total',
        'courtesy' => 'courtesy_total',
        'due' => 'due_total',
        'last' => 'last_call_at',
        'added' => 'partners.created_at',
    ];

    protected string $defaultSort = 'added';

    protected function kind(): string
    {
        return $this->str('kind') === 'library' ? 'library' : 'teacher';
    }

    protected function query(): Builder
    {
        $q = PartnerStats::apply(Partner::query())
            ->with(['district:id,name,division_id', 'district.division:id,name', 'upazila:id,name', 'addedBy:id,name'])
            ->where('partners.kind', $this->kind());

        if ($this->kind() === 'teacher' && in_array($this->str('class'), \App\Models\ClassCategory::names(), true)) {
            $q->where('partners.class_level', $this->str('class'));
        }
        $this->geo($q, 'partners.district_id');
        $this->search($q, ['partners.name', 'partners.institution'], 'partners.phone');

        return $q;
    }

    protected function isFiltered(): bool
    {
        return collect($this->request->only(['q', 'class', 'division', 'district', 'upazila']))->filter()->isNotEmpty();
    }

    protected function extra(): array
    {
        return ['kind' => $this->kind(), 'money' => $this->request->user()->can('orders.view')];
    }

    protected function csvHeader(): array
    {
        return ['নাম', 'মোবাইল', 'প্রতিষ্ঠান', 'ক্লাস', 'শিক্ষার্থী', 'বিভাগ', 'জেলা', 'থানা / উপজেলা', 'ঠিকানা', 'ইমেইল', 'অর্ডার', 'কেনা কপি', 'মোট কেনা', 'বকেয়া', 'সৌজন্য কপি', 'শেষ যোগাযোগ', 'যুক্ত করেছেন', 'যুক্তের তারিখ'];
    }

    protected function csvRow($p): array
    {
        $money = $this->request->user()->can('orders.view');

        return [
            $p->name, $p->phone, $p->institution, $p->class_level, $p->students, $p->district?->division?->name, $p->district?->name, $p->upazila?->name,
            $p->address, $p->email, (int) $p->orders_total, (int) $p->copies_total, $money ? (float) $p->amount_total : '',
            $money ? max(0, (float) $p->due_total) : '', (int) $p->courtesy_total, $p->last_call_at ? substr($p->last_call_at, 0, 10) : '',
            $p->addedBy?->name, $p->created_at?->toDateString(),
        ];
    }
}
