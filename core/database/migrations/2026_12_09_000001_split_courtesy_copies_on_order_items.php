<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * EM-03: courtesy copies are given on top of the paid copies, not inside them.
 * Before: qty = all copies sent, free_qty = the free part of qty.
 * After:  qty = paid copies, courtesy_qty = free copies sent in addition.
 * orders.subtotal becomes the price of the paid copies only, so total
 * (subtotal - extra_discount) stays the same. free_value keeps the value of
 * the courtesy copies for information. Copies sent and stock are unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('order_items', 'courtesy_qty')) {
            return;
        }
        DB::table('order_items')->update(['qty' => DB::raw('qty - free_qty')]);
        Schema::table('order_items', function (Blueprint $table) {
            $table->renameColumn('free_qty', 'courtesy_qty');
        });
        DB::table('orders')->update(['subtotal' => DB::raw('subtotal - free_value')]);
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->renameColumn('courtesy_qty', 'free_qty');
        });
        DB::table('order_items')->update(['qty' => DB::raw('qty + free_qty')]);
        DB::table('orders')->update(['subtotal' => DB::raw('subtotal + free_value')]);
    }
};
