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

            // Sent by the settlement engine
            $table->string('batch_no')->unique();                    // 1, 2, 3...
            $table->date('start_date');
            $table->date('end_date');
            $table->json('system_totals')->nullable();               // the engine's totals
            $table->unsignedInteger('revision')->default(1);         // times the engine sent this batch
            $table->timestamp('received_at')->nullable();            // when the engine last sent it
            $table->string('origin')->default('engine');
            $table->foreignId('created_by')->constrained('users');

            // Result of checking an uploaded file against the batch
            $table->string('status')->default('pending')->index();   // pending | matched | flagged
            $table->string('original_filename')->nullable();
            $table->string('stored_path')->nullable();
            $table->json('file_totals')->nullable();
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