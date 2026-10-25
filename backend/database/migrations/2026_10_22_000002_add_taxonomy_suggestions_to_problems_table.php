<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Free-text "Others" answers from the submit form, for when a submitter
 * can't find their category/location in the list. Held here until an
 * admin either approves it (a real Category/Location is created and
 * assigned) or dismisses it — see docs/PROBLEM_DOMAIN_DESIGN.md §7.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            $table->string('suggested_category', 100)->nullable()->after('category_id');
            $table->string('suggested_location', 100)->nullable()->after('location_id');
        });
    }

    public function down(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            $table->dropColumn(['suggested_category', 'suggested_location']);
        });
    }
};
