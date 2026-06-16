<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'profile_photo')) {
                $table->string('profile_photo')->nullable()->after('hourly_rate_min');
            }
            if (!Schema::hasColumn('users', 'public_email')) {
                $table->string('public_email')->nullable()->after('profile_photo');
            }
            if (!Schema::hasColumn('users', 'public_phone')) {
                $table->string('public_phone', 50)->nullable()->after('public_email');
            }
            if (!Schema::hasColumn('users', 'public_website')) {
                $table->string('public_website')->nullable()->after('public_phone');
            }
            if (!Schema::hasColumn('users', 'public_linkedin')) {
                $table->string('public_linkedin')->nullable()->after('public_website');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['profile_photo', 'public_email', 'public_phone', 'public_website', 'public_linkedin']);
        });
    }
};
