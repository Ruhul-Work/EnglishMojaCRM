<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * EM-07: teacher class categories become editable (were config('crm.class_levels')).
 * partners.class_level keeps the name as text; a rename updates it in place.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        $names = collect(['ক্লাস ৬-৭', 'ক্লাস ৮-৯', 'ক্লাস ৯-১০', 'HSC/অ্যাডমিশন'])
            ->merge(DB::table('partners')->whereNotNull('class_level')->where('class_level', '<>', '')->distinct()->pluck('class_level'))
            ->unique()->values();
        DB::table('class_categories')->insert($names->map(fn ($n, $i) => ['name' => $n, 'sort' => $i + 1, 'created_at' => now(), 'updated_at' => now()])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('class_categories');
    }
};
