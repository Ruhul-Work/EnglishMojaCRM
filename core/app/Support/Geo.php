<?php

namespace App\Support;

use App\Models\Division;
use App\Models\Upazila;

/** Division → districts and district → upazilas maps (read once per request). */
class Geo
{
    private ?array $map = null;

    private ?array $upazilas = null;

    public function map(): array
    {
        return $this->map ??= Division::query()
            ->with(['districts' => fn ($q) => $q->orderBy('sort_order')->orderBy('name')])
            ->orderBy('sort_order')->get()
            ->mapWithKeys(fn ($d) => [$d->name => $d->districts->pluck('name')->all()])
            ->all();
    }

    /** @return array<string, string[]> district name => থানা / উপজেলা names */
    public function upazilas(): array
    {
        if ($this->upazilas === null) {
            $this->upazilas = [];
            $rows = Upazila::query()->join('districts', 'districts.id', '=', 'upazilas.district_id')
                ->orderBy('upazilas.name')->get(['districts.name as district', 'upazilas.name']);
            foreach ($rows as $r) {
                $this->upazilas[$r->district][] = $r->name;
            }
        }

        return $this->upazilas;
    }

    public function forget(): void
    {
        $this->upazilas = null;
    }
}
