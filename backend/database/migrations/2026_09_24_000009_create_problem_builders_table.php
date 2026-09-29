<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Supply-side signal — "I'm building this" — see
 * docs/BUILDER_DOMAIN_DESIGN.md. One row per (problem, user); no status
 * column — the row's existence is the whole state, and a retracted
 * commitment is deleted outright (§4/§5 of that document), no history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_builders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_id')->constrained('problems')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['problem_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_builders');
    }
};
