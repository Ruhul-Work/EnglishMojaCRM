<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EM-05: an order intake can also note how many courtesy (free) copies the
 * partner asked for. The admin decides how many to give when placing the order.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('intake_items', 'courtesy_qty')) {
            Schema::table('intake_items', function (Blueprint $table) {
                $table->unsignedInteger('courtesy_qty')->default(0)->after('qty');
            });
        }
    }

    public function down(): void
    {
        Schema::table('intake_items', function (Blueprint $table) {
            $table->dropColumn('courtesy_qty');
        });
    }
};
