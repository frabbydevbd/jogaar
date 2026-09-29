<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foundation only — see docs/SOLUTION_DOMAIN_DESIGN.md. A Solution is a
 * user's own structured description of an approach to a specific published
 * Problem; ownership is via user_id directly, deliberately NOT coupled to
 * problem_builders (§6/§8 of that document) — retracting a builder
 * commitment must never affect an existing Solution.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_id')->constrained('problems')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');

            $table->string('title');
            $table->string('title_bn');
            $table->string('slug')->unique();
            $table->text('description');
            $table->text('description_bn');
            $table->string('website_url')->nullable();
            $table->string('demo_url')->nullable();

            // Plain string, not a DB enum — see Solution::STATUS_*.
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();

            $table->softDeletes();
            $table->timestamps();

            $table->index('problem_id');
            $table->index('user_id');
            $table->index('status');
            $table->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solutions');
    }
};
