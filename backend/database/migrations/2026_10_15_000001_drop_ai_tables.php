<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The AI structuring pipeline (ai_providers / ai_jobs / ai_logs) was
 * removed from the product — problems are structured by owner/admin edits
 * only. The create migrations are gone, so on a fresh database this is a
 * no-op; it only cleans up databases migrated before the removal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('ai_logs');
        Schema::dropIfExists('ai_jobs');
        Schema::dropIfExists('ai_providers');
    }

    public function down(): void
    {
        //
    }
};
