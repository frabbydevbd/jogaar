<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-managed AI provider/model configuration — see docs/AI_ARCHITECTURE.md §2-3
 * and docs/DATABASE_DESIGN.md §7. Not redesigned here, only implemented for the
 * first time: Problems (this migration set) is the first real consumer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Plain string, not a DB enum — same reasoning as every other
            // status/type column in this project. See AiProvider::DRIVER_*.
            $table->string('driver');
            $table->string('model');
            $table->text('api_key_encrypted')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index('is_active');
            $table->index('is_default');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_providers');
    }
};
