<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * See docs/WEEKLY_CHALLENGE_DESIGN.md. One row per featured week, always
 * pointing at an existing published Problem — never a copy of its data.
 *
 * Deliberate deviation from the task's own suggested schema: `problem_id`
 * is NOT NULL here, not nullable. The entire feature's value proposition
 * ("this week's challenge is based on a real problem") and every public
 * API field (problem summary, validation counts, builder count, solution
 * count) depend on a real Problem existing — a challenge with no problem
 * would be a broken row with nothing to render, not a valid state. Same
 * kind of documented, justified departure from an original sketch as
 * `analytics_events` being leaner than `DATABASE_DESIGN.md`'s original
 * proposal.
 *
 * `week_start`/`week_end` are plain `date` columns (no time component) —
 * see §3 of the design doc for why. `status` is a plain string, never a
 * DB enum, matching this project's universal convention.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_id')->constrained('problems')->cascadeOnDelete();
            $table->string('title');
            $table->string('title_bn');
            $table->text('description')->nullable();
            $table->text('description_bn')->nullable();
            $table->date('week_start');
            $table->date('week_end');
            $table->string('status')->default('draft');
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index(['week_start', 'week_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_challenges');
    }
};
