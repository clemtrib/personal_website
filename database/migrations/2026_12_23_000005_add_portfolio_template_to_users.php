<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Template de la page publique : portfolio /me (admin) et profil /freelancers/{slug} (abonnés)
        Schema::table('users', function (Blueprint $table) {
            $table->string('portfolio_template', 20)->default('classic')->after('services_intro');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('portfolio_template'));
    }
};
