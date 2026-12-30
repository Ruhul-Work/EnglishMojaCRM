<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partners are teachers and libraries (bookshops) who buy or promote books.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->enum('kind', ['teacher', 'library'])->index();
            $table->string('name', 150);
            // Stored normalised (digits only, local 01XXXXXXXXX format) so lookups by phone are exact.
            $table->string('phone', 20)->unique();
            $table->string('institution', 200);
            $table->string('class_level', 60)->nullable()->index();
            $table->unsignedInteger('students')->default(0);
            $table->foreignId('district_id')->constrained()->restrictOnDelete();
            $table->string('address', 500)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('note')->nullable();
            $table->enum('source', ['manual', 'call'])->default('manual');
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('partner_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->string('original_name', 255);
            $table->string('path', 500);
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_documents');
        Schema::dropIfExists('partners');
    }
};
