<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per AI processing request against a problem — see
 * docs/AI_ARCHITECTURE.md and docs/DATABASE_DESIGN.md §7. `problem_id` is
 * nullable/repeatable by design so re-running AI on the same problem is
 * just another row, never an update to a prior one (output_payload is
 * immutable once written).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_id')->nullable()->constrained('problems')->cascadeOnDelete();
            $table->foreignId('ai_provider_id')->constrained('ai_providers');
            // Plain string, not a DB enum — see AiJob::REQUEST_TYPE_*. Only
            // "structuring" is produced today; other request types listed in
            // AI_ARCHITECTURE.md §2 are added by convention as each is built.
            $table->string('request_type');
            $table->string('status')->default('queued');
            $table->json('input_payload');
            $table->json('output_payload')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('processing_time_ms')->nullable();
            $table->timestamps();

            $table->index('request_type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_jobs');
    }
};
