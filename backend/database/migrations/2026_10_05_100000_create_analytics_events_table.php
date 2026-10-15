<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only product-analytics log — see docs/ANALYTICS_DESIGN.md. A
 * leaner shape than docs/DATABASE_DESIGN.md §9's original aspirational
 * sketch (which had `session_id`/`referrer`/`device`/`country` — none of
 * which this project has any mechanism to populate yet, and the task that
 * actually built this table specified a leaner field set instead).
 * `event_name` is a plain string, not a DB enum — matching this project's
 * universal "plain string status columns, never DB enums" convention
 * (categories.status, users.status, problems.status, ...), deviating
 * from that same old sketch's `event_type` enum for the same reason every
 * other domain already deviated from its own original Phase-0 sketch.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            // Nullable: problem_view/solution_view/problem_search/
            // solution_search are guest-accessible public pages — every
            // other event type requires auth already, so user_id is
            // always present for those, never forced where it can't be.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_name');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index('event_name');
            $table->index(['entity_type', 'entity_id']);
            $table->index('occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
    }
};
