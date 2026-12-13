<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('row_key');
            $table->unsignedInteger('file_line')->nullable();
            $table->string('field')->nullable();
            $table->decimal('file_value', 15, 2)->nullable();
            $table->decimal('system_value', 15, 2)->nullable();
            $table->index(['batch_id', 'type']);
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->unsignedInteger('issue_count')->default(0)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn('issue_count');
        });
        Schema::dropIfExists('batch_issues');
    }
};