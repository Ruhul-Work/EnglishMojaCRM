<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EM-01 / EM-09 / EM-14:
 *  - orders.status gains "returned" (stored as a short string instead of an enum);
 *  - a status change can carry a reason (status history note);
 *  - orders can be edited before shipping (revision counter + order_revisions log);
 *  - an add-on order points at its parent order, a replacement order at its complaint.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 20)->default('new')->change();
            $table->foreignId('parent_id')->nullable()->after('intake_id')->constrained('orders')->nullOnDelete();
            $table->foreignId('complaint_id')->nullable()->after('parent_id')->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('revision')->default(0)->after('status');
        });

        Schema::table('order_status_histories', function (Blueprint $table) {
            $table->string('status', 20)->change();
            $table->string('note', 500)->nullable()->after('status');
        });

        Schema::create('order_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->text('summary');
            $table->decimal('old_total', 12, 2);
            $table->decimal('new_total', 12, 2);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_revisions');
        Schema::table('order_status_histories', function (Blueprint $table) {
            $table->dropColumn('note');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('complaint_id');
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('revision');
        });
    }
};
