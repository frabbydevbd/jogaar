<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The single authoritative Problem record — raw submission and structured
 * fields on one table, per docs/PROBLEM_DOMAIN_DESIGN.md §2.1/§3 (option B).
 * `raw_submission` is write-once: set at creation, never touched by AI
 * (which writes only to ai_jobs.output_payload) or by any later edit.
 *
 * Columns present in the domain design but deliberately NOT added this
 * phase — see docs/PROBLEM_DOMAIN_DESIGN.md §12 and the Phase 4B final
 * report §L for the full reasoning:
 *   - solution_demand_count / willing_to_pay_count: their only writer,
 *     problem_validations, is out of scope this phase.
 *   - is_featured / duplicate_of_id: no endpoint in this phase's approved
 *     admin API operationalizes either (no feature/merge action requested).
 *   - opportunity_score + component scores: already deferred by the domain
 *     design itself (needs the AI opportunity pipeline + settings weights).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problems', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');

            // What the user said — immutable once written.
            $table->text('raw_submission');

            // What the record currently says — structured, admin/AI-editable.
            $table->string('title')->nullable();
            $table->string('title_bn')->nullable();
            $table->string('slug')->nullable()->unique();
            $table->text('description')->nullable();
            $table->text('description_bn')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('industry_id')->nullable()->constrained('industries')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            // Plain strings, not DB enums — see Problem::FREQUENCY_*/SEVERITY_*.
            $table->string('frequency')->nullable();
            $table->string('severity')->nullable();
            $table->text('current_workaround')->nullable();
            $table->text('current_workaround_bn')->nullable();
            $table->unsignedInteger('affected_people_count')->nullable();

            // Lifecycle — see Problem::STATUS_*.
            $table->string('status')->default('draft');
            $table->text('rejection_reason')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->softDeletes();
            $table->timestamps();

            $table->index('status');
            $table->index('category_id');
            $table->index('industry_id');
            $table->index('location_id');
            $table->index('published_at');
            $table->index('created_at');
            $table->index(['status', 'published_at']);
        });

        // FULLTEXT is MySQL-only and cheapest added at creation time (see
        // docs/PROBLEM_DOMAIN_DESIGN.md §11) — guarded so the sqlite test
        // database (phpunit.xml) still boots cleanly.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE problems ADD FULLTEXT problems_title_description_fulltext (title, description)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('problems');
    }
};
