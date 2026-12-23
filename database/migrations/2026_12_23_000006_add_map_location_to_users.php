<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Position du freelance sur la carte du répertoire.
 * Coordonnées volontairement approximatives (arrondies à ~1 km, niveau ville) : jamais d'adresse précise.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('latitude', 8, 5)->nullable()->after('freelancer_location');
            $table->decimal('longitude', 8, 5)->nullable()->after('latitude');
            $table->boolean('show_on_map')->default(false)->after('longitude');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'show_on_map']);
        });
    }
};
