<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sales flow: order intakes (requests collected by the communication team)
 * become orders, which have line items, payments and a status history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intakes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->text('note')->nullable();
            $table->enum('status', ['waiting', 'placed', 'rejected'])->default('waiting')->index();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('intake_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intake_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('qty');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 30)->unique();
            $table->foreignId('partner_id')->constrained()->restrictOnDelete();
            $table->foreignId('intake_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20)->nullable();
            $table->string('address', 500);
            $table->foreignId('district_id')->constrained()->restrictOnDelete();
            $table->enum('payment_method', ['bkash', 'nagad', 'rocket', 'bank', 'cash']);
            $table->enum('delivery_type', ['normal', 'consignment'])->default('normal');
            $table->enum('status', ['new', 'processing', 'shipped', 'delivered', 'cancelled'])->default('new')->index();
            // Stored totals (computed server-side from the line items) for fast reporting.
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('free_value', 12, 2)->default(0);
            $table->decimal('extra_discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('note')->nullable();
            $table->string('courier', 120)->nullable();
            $table->string('tracking_no', 120)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::table('intakes', function (Blueprint $table) {
            $table->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('qty');
            $table->unsignedInteger('free_qty')->default(0);
            $table->decimal('line_total', 12, 2);
        });

        Schema::create('order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->enum('method', ['bkash', 'nagad', 'rocket', 'bank', 'cash']);
            $table->string('note', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['new', 'processing', 'shipped', 'delivered', 'cancelled']);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('intakes', fn (Blueprint $table) => $table->dropForeign(['order_id']));
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('intake_items');
        Schema::dropIfExists('intakes');
    }
};
