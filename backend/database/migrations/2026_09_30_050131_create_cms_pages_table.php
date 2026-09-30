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
        Schema::create('cms_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('title_bn');
            $table->string('slug')->unique();
            $table->longText('body');
            $table->longText('body_bn');
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            // Plain string, not a DB enum — same reasoning as
            // categories.status/users.status (docs/DATABASE_DESIGN.md §10's
            // own sketch proposed a DB enum here; deviated to match this
            // project's established convention instead).
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cms_pages');
    }
};
