<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'profile_formation')) {
                $table->text('profile_formation')->nullable()->after('payment_stripe_secret_key');
            }
            if (!Schema::hasColumn('users', 'profile_competences')) {
                $table->text('profile_competences')->nullable()->after('profile_formation');
            }
            if (!Schema::hasColumn('users', 'profile_experiences')) {
                $table->text('profile_experiences')->nullable()->after('profile_competences');
            }
            if (!Schema::hasColumn('users', 'hourly_rate_min')) {
                $table->unsignedInteger('hourly_rate_min')->nullable()->after('profile_experiences');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['profile_formation', 'profile_competences', 'profile_experiences', 'hourly_rate_min']);
        });
    }
};
