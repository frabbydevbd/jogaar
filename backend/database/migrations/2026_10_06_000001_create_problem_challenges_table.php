<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Can You Solve This?" curation — see docs/CAN_YOU_SOLVE_THIS_DESIGN.md.
 * A small curation table pointing at an existing Problem, not a duplicate
 * content store: title/title_bn/intro/intro_bn are optional *overrides*
 * only (falls back to the Problem's own title/description when null) —
 * the Problem itself remains the single source of truth for its content.
 * `status` is a plain string, not a boolean/enum — same convention as
 * `faqs.status`/`cms_pages.status`, the two closest existing precedents
 * for a small admin-curated, sort_order'd content list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->string('title_bn')->nullable();
            $table->text('intro')->nullable();
            $table->text('intro_bn')->nullable();
            // Defaults to inactive, not active — unlike faqs.status: an
            // admin here is mid-curation (picking a Problem, writing an
            // optional custom title/intro) before this is fit to show
            // publicly, so an explicit activation step is the safer
            // default, matching the task's own "create it, then
            // activate/deactivate it" framing as two distinct steps.
            $table->string('status')->default('inactive');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('status');
            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_challenges');
    }
};
