<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Supporting proof attached to a Problem — see
 * docs/PROBLEM_DOMAIN_DESIGN.md §2.3. Not polymorphic: evidence is
 * specifically about problems, no second entity needs it today.
 *
 * `status` is not in the original domain design's column list — added here
 * because the approved admin API for this phase
 * (PUT /admin/problems/{id}/evidence/{evidenceId}/status) needs something
 * to toggle. See the Phase 4B final report §L.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_id')->constrained('problems')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            // Plain string — see ProblemEvidence::TYPE_*.
            $table->string('type');
            $table->string('file_path')->nullable();
            $table->string('url')->nullable();
            $table->text('description')->nullable();
            // Plain string — see ProblemEvidence::STATUS_*. No delete
            // endpoint, same deactivate-instead-of-delete convention as
            // Users/Categories/Industries/Locations.
            $table->string('status')->default('visible');
            $table->timestamps();

            $table->index('problem_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_evidence');
    }
};
