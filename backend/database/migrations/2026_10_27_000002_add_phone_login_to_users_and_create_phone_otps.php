<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phone + OTP sign-in (docs/API_DOCUMENTATION.md §2): users who sign up
 * with only a phone have no e-mail, so `email` becomes nullable (MySQL
 * allows many NULLs under a unique index). `phone_verified_at` marks a
 * number proven by an OTP — only verified numbers can log in; the free-
 * text profile phone stays unverified. One-time codes live in
 * `phone_otps`, hashed, never in plain text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->index('phone');
        });

        Schema::create('phone_otps', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20);
            // 'login' (sign in / sign up) or 'link' (add a phone to an account)
            $table->string('purpose', 20);
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['phone', 'purpose', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_otps');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropColumn('phone_verified_at');
            $table->string('email')->nullable(false)->change();
        });
    }
};
