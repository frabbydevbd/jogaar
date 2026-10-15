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
        Schema::table('users', function (Blueprint $table) {
            // Free-form, not validated against a fixed format — phone
            // numbering varies too much (country code, mobile operator
            // prefixes) to usefully constrain beyond "is a string" at the
            // DB layer; format checks, if any, belong in the request.
            $table->string('phone')->nullable()->after('email');

            // Relative storage path on the "public" disk, same convention
            // as ProblemEvidence::file_path — the resource computes a full
            // URL from it (Storage::disk('public')->url()), never stored
            // as an absolute URL here (avoids baking a host/port into the
            // DB, see the APP_URL/port-mismatch issue this project already
            // hit once with evidence attachments).
            $table->string('avatar_path')->nullable()->after('phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'avatar_path']);
        });
    }
};
