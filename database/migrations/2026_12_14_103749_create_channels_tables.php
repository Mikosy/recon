<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The list of channels (an admin will be able to add more later)
        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g. CCA, Fortis
            $table->string('name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // A batch's totals per channel (same fields as the batch totals)
        Schema::create('batch_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained()->cascadeOnDelete();
            $table->json('totals');
            $table->timestamps();

            $table->unique(['batch_id', 'channel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_channels');
        Schema::dropIfExists('channels');
    }
};