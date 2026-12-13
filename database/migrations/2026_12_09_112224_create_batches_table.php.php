<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_no')->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status')->default('pending')->index();
            $table->string('source')->default('web'); // web | api
            $table->foreignId('created_by')->constrained('users');
            $table->string('original_filename')->nullable();
            $table->string('stored_path')->nullable();
            $table->json('file_totals')->nullable();
            $table->json('system_totals')->nullable();
            $table->json('differences')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};