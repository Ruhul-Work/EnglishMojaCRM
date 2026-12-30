<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link books to englishmoja.com products and log every stock deduct/restore
 * sent to the website (see App\Services\Inventory).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->unique()->after('code');
            $table->string('product_code', 60)->nullable()->after('product_id');
            $table->string('image_url', 500)->nullable()->after('category');
            $table->decimal('mrp', 10, 2)->nullable()->after('price');
            // Last stock seen on the website (stock/check, or stock_after of a deduct/restore).
            $table->integer('stock')->nullable()->after('mrp');
            $table->string('stock_status', 30)->nullable()->after('stock');
            $table->boolean('can_order')->nullable()->after('stock_status');
            $table->timestamp('stock_checked_at')->nullable()->after('can_order');
            $table->timestamp('synced_at')->nullable()->after('stock_checked_at');
        });

        Schema::create('stock_operations', function (Blueprint $table) {
            $table->id();
            $table->string('operation_id', 120)->unique();
            $table->enum('kind', ['deduct', 'restore']);
            $table->string('reason', 40);
            $table->string('reference', 120);
            $table->string('deduction_operation_id', 120)->nullable();
            // order | courtesy
            $table->string('subject_type', 20);
            $table->unsignedBigInteger('subject_id');
            // [{book_id, product_id, quantity, free_quantity}]
            $table->json('items')->nullable();
            $table->enum('status', ['done', 'failed', 'skipped'])->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('error_code', 60)->nullable();
            $table->string('message', 500)->nullable();
            $table->string('request_id', 64)->nullable();
            $table->json('response')->nullable();
            $table->unsignedSmallInteger('attempts')->default(1);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
        });

        // none = not sent (before the integration), deducted, failed, skipped (stock_write off),
        // restored, restore_failed
        Schema::table('orders', function (Blueprint $table) {
            $table->string('stock_state', 20)->default('none')->after('status')->index();
        });
        Schema::table('courtesy_shipments', function (Blueprint $table) {
            $table->string('stock_state', 20)->default('none')->after('status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('courtesy_shipments', fn (Blueprint $t) => $t->dropColumn('stock_state'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('stock_state'));
        Schema::dropIfExists('stock_operations');
        Schema::table('books', function (Blueprint $table) {
            $table->dropUnique(['product_id']);
            $table->dropColumn(['product_id', 'product_code', 'image_url', 'mrp', 'stock', 'stock_status', 'can_order', 'stock_checked_at', 'synced_at']);
        });
    }
};
