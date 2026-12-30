<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Division;
use App\Models\Upazila;
use Illuminate\Database\Seeder;

/**
 * Divisions/districts/upazilas of Bangladesh. Books are not seeded: they come from
 * englishmoja.com (Books → “ওয়েবসাইট থেকে সিঙ্ক” or `php artisan crm:sync-products`).
 */
class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $d = 0;
        foreach (config('crm.divisions') as $division => $districts) {
            $div = Division::updateOrCreate(['name' => $division], ['sort_order' => ++$d]);
            foreach ($districts as $i => $district) {
                District::updateOrCreate(['division_id' => $div->id, 'name' => $district], ['sort_order' => $i + 1]);
            }
        }
        Upazila::seedDefaults();
    }
}
