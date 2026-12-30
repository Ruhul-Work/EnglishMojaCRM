<?php

use App\Models\Upazila;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * থানা / উপজেলা under each district (division → district → upazila), on
 * partners, orders and courtesy shipments. Nullable: older rows have none;
 * the forms require it from now on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upazilas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unique(['district_id', 'name']);
        });

        foreach (['partners', 'orders', 'courtesy_shipments'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->foreignId('upazila_id')->nullable()->after('district_id')->constrained()->nullOnDelete();
            });
        }

        // An existing database already has its districts (a fresh one gets them from ReferenceSeeder).
        Upazila::seedDefaults();
    }

    public function down(): void
    {
        foreach (['partners', 'orders', 'courtesy_shipments'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropConstrainedForeignId('upazila_id');
            });
        }
        Schema::dropIfExists('upazilas');
    }
};
