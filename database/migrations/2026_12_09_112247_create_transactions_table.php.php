<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('payment_channel')->nullable();
            $table->string('terminal_id')->nullable();
            $table->string('transaction_reference')->index();
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('amount_due_origin_state', 15, 2)->default(0);
            $table->decimal('amount_due_destination_state', 15, 2)->default(0);
            $table->decimal('amount_due_consultant', 15, 2)->default(0);
            $table->decimal('terminal_holder', 15, 2)->default(0);
            $table->decimal('integrator_fee', 15, 2)->default(0);
            $table->decimal('amount_due_enforcement', 15, 2)->default(0);
            $table->dateTime('transaction_date')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};