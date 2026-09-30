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
        Schema::table('problems', function (Blueprint $table) {
            // Homepage curation — see docs/PROBLEM_DOMAIN_DESIGN.md.
            // Indexed: the homepage/list query filters on it.
            $table->boolean('is_featured')->default(false)->after('affected_people_count')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            $table->dropColumn('is_featured');
        });
    }
};
