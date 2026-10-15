<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Laravel's own standard database-notifications shape — see
 * docs/DATABASE_DESIGN.md §8 (already sketched this exact structure) and
 * docs/NOTIFICATIONS_DESIGN.md. Deliberately the framework's stock table,
 * not a custom entity — `App\Models\User` already uses `Notifiable`
 * (confirmed via audit; nothing else in this table was ever built before
 * this phase).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
