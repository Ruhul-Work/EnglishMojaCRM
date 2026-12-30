<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Syncs permissions from config/crm.php and makes sure the two system roles exist.
 * Safe to run again after adding permissions to the config.
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $i = 0;
        foreach (config('crm.permissions') as $slug => [$name, $group]) {
            Permission::updateOrCreate(['slug' => $slug], ['name' => $name, 'group' => $group, 'sort_order' => ++$i]);
        }
        Permission::query()->whereNotIn('slug', array_keys(config('crm.permissions')))->delete();

        Role::updateOrCreate(['slug' => Role::ADMIN], [
            'name' => 'সুপার অ্যাডমিন',
            'description' => 'সব কিছু দেখতে ও করতে পারেন — অর্ডার, দর, রিপোর্ট, স্টাফ ও রোল।',
            'color' => 'dark',
            'is_system' => true,
        ]);

        $comm = Role::firstOrCreate(['slug' => 'communication'], [
            'name' => 'কমিউনিকেশন',
            'description' => 'শিক্ষক ও লাইব্রেরির সাথে যোগাযোগ। দাম, বিক্রি ও রিপোর্ট দেখতে পান না।',
            'color' => 'green',
            'is_system' => true,
        ]);
        if ($comm->wasRecentlyCreated) {
            $comm->permissions()->sync(Permission::query()->whereIn('slug', [
                'calls.manage', 'whatsapp.send', 'complaints.manage',
                'partners.create', 'partners.update', 'intake.create',
            ])->pluck('id'));
        }
    }
}
