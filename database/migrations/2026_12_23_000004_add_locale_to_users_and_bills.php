<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Langue d'interface choisie par l'utilisateur (null = langue par défaut de la plateforme)
        Schema::table('users', function (Blueprint $table) {
            $table->string('locale', 10)->nullable()->after('email');
        });

        // Langue de la facture, figée à la création : une facture émise n'est jamais modifiée
        Schema::table('bills', function (Blueprint $table) {
            $table->string('locale', 10)->nullable()->after('customer_id');
        });

        DB::table('bills')->update(['locale' => 'fr_CA']);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('locale'));
        Schema::table('bills', fn (Blueprint $table) => $table->dropColumn('locale'));
    }
};
