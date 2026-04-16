<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('file_process_logs', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->string('file_name');
            $blueprint->string('file_type')->nullable(); // CSV, JSON
            $blueprint->string('original_path');
            $blueprint->string('staging_path')->nullable();
            $blueprint->string('parquet_path')->nullable();
            $blueprint->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $blueprint->integer('row_count')->default(0);
            $blueprint->text('error_message')->nullable();
            $blueprint->json('metadata')->nullable(); // store summary or extra info
            $blueprint->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('file_process_logs');
    }
};
