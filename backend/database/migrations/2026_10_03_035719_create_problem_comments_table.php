<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * See docs/COMMENT_DOMAIN_DESIGN.md §13. Deliberate deviations from the
 * original docs/DATABASE_DESIGN.md §4 sketch — both resolved in that
 * design review, not carried forward unexamined:
 * - No `deleted_at` — hard delete only (§9), matching every other
 *   Problem-child content table (problem_evidence/problem_reports/
 *   problem_validations/problem_builders/solution_feedback all hard-delete
 *   or use `status`, never SoftDeletes; soft delete is reserved for
 *   `problems` itself).
 * - `status` is `visible`/`hidden` only (§6), not the sketch's three-state
 *   `visible|hidden|flagged` — matches problem_evidence's exact shape.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_id')->constrained('problems')->cascadeOnDelete();
            // No explicit onDelete — matches problem_evidence.user_id/
            // problem_reports.user_id/problem_validations.user_id's
            // established convention (users are deactivated, not deleted).
            $table->foreignId('user_id')->constrained('users');
            // Self-referencing, one level deep (enforced in the service/
            // Form Request, not the schema — same as Category's two-level
            // cap). cascadeOnDelete so deleting a top-level comment always
            // removes its replies at the DB level, never an application
            // loop that could leave orphans on a failure — per the user's
            // confirmed 2026-10-03 decision (docs/COMMENT_DOMAIN_DESIGN.md §9).
            $table->foreignId('parent_id')->nullable()->constrained('problem_comments')->cascadeOnDelete();
            $table->text('body');
            // Plain string, not a DB enum — see ProblemComment::STATUS_*.
            $table->string('status')->default('visible');
            $table->timestamps();

            $table->index('problem_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_comments');
    }
};
