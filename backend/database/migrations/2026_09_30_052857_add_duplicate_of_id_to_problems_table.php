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
            // Set when an admin merges a confirmed duplicate into a
            // canonical problem — see docs/PROBLEM_DOMAIN_DESIGN.md §10.
            // Self-referencing, nullable, nullOnDelete per the original
            // design's exact choice.
            $table->foreignId('duplicate_of_id')->nullable()->after('is_featured')
                ->constrained('problems')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('problems', function (Blueprint $table) {
            $table->dropConstrainedForeignId('duplicate_of_id');
        });
    }
};
