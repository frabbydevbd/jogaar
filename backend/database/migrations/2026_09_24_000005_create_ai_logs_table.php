<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lower-level usage/audit log, kept separate from ai_jobs so job retries
 * don't duplicate audit history — see docs/DATABASE_DESIGN.md §7.
 * `provider`/`model` are a snapshot (not a FK) so they survive provider
 * deletion.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_job_id')->constrained('ai_jobs')->cascadeOnDelete();
            $table->string('provider');
            $table->string('model');
            $table->string('request_type');
            $table->unsignedInteger('prompt_tokens')->nullable();
            $table->unsignedInteger('completion_tokens')->nullable();
            $table->unsignedInteger('total_tokens')->nullable();
            $table->string('status');
            $table->text('error')->nullable();
            $table->json('response_metadata')->nullable();
            $table->unsignedInteger('processing_time_ms')->nullable();
            $table->timestamps();

            $table->index('ai_job_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_logs');
    }
};
