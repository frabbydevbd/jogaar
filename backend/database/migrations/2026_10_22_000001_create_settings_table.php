<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-managed key-value settings — docs/DATABASE_DESIGN.md §10's
 * original `settings` sketch, built as sketched. The only keys ever
 * written are the fixed allowlist in SiteSettingService::KEYS (SEO
 * defaults + tracking IDs, see docs/SEO_AND_TRACKING_DESIGN.md); there
 * is no generic "add any key" endpoint.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->string('group')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
