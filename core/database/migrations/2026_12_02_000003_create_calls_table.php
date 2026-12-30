<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Communication log: phone calls, WhatsApp, SMS and email with optional follow-up.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->enum('channel', ['phone', 'whatsapp', 'sms', 'email']);
            $table->enum('direction', ['in', 'out']);
            $table->text('note');
            $table->date('follow_up_on')->nullable();
            $table->boolean('follow_up_done')->default(false);
            $table->timestamp('follow_up_done_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['follow_up_done', 'follow_up_on']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calls');
    }
};
