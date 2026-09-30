<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->string('question_bn');
            $table->text('answer');
            $table->text('answer_bn');
            // Free-text grouping label — deliberately NOT a FK to the
            // Problem-domain `categories` table; an unrelated concept, not
            // conflated with it (see docs/DATABASE_DESIGN.md §10 note).
            $table->string('category')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            // Plain string, not a boolean — docs/DATABASE_DESIGN.md §10's
            // own sketch proposed `is_active` boolean; deviated to match
            // categories.status's established string convention instead.
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index('status');
            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
