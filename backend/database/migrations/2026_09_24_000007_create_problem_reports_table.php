<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abuse/moderation queue — see docs/PROBLEM_DOMAIN_DESIGN.md §2.4. An open
 * report never changes problems.status; independent, additive concern.
 * `reason` follows the domain document's approved set (spam, duplicate,
 * offensive, misleading, other) — see ProblemReport::REASON_*.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_id')->constrained('problems')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->string('reason');
            $table->text('note')->nullable();
            $table->string('status')->default('open');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index('problem_id');
            $table->index('status');
            // One open report per (problem, user) — a simple, sufficient
            // duplicate-prevention rule (docs/PROBLEM_DOMAIN_DESIGN.md §2.4:
            // "prevent obvious duplicate reports"), not a complex
            // per-reason abuse-management system.
            $table->unique(['problem_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_reports');
    }
};
