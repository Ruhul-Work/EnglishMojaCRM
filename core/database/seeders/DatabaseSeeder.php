<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed  -> roles, permissions, districts and the first admin.
     * No demo data. Books: php artisan crm:sync-products (englishmoja.com).
     */
    public function run(): void
    {
        $this->call([PermissionSeeder::class, ReferenceSeeder::class]);

        User::firstOrCreate(['phone' => env('ADMIN_PHONE', '01700000001')], [
            'name' => env('ADMIN_NAME', 'অ্যাডমিন'),
            'username' => env('ADMIN_USERNAME', 'admin'),
            'email' => env('ADMIN_EMAIL', 'admin@englishmoja.com'),
            'password' => env('ADMIN_PASSWORD', 'EnglishMoja@2026'),
            'role_id' => Role::query()->where('slug', Role::ADMIN)->value('id'),
            'is_active' => true,
        ]);
    }
}
