<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Documents juridiques typés : contrats de service et lettres de mise en demeure partagent la même table.
 * - type : contract | demand_letter (numérotation séparée par type : CT-0001, MD-0001)
 * - bills : factures visées par une mise en demeure (copie figée : numéro, date, total, payé, solde)
 * - meta : réglages propres au type (délai accordé, mode d'envoi, « Sous toutes réserves »…)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->string('type', 30)->default('contract')->after('user_id');
            $table->json('bills')->nullable()->after('clauses');
            $table->json('meta')->nullable()->after('bills');
        });
        // Nouvel index d'unicité d'abord : il couvre aussi la clé étrangère user_id
        Schema::table('contracts', function (Blueprint $table) {
            $table->unique(['user_id', 'type', 'number']);
        });
        Schema::table('contracts', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'number']);
        });

        Schema::table('contract_clauses', function (Blueprint $table) {
            $table->string('type', 30)->default('contract')->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('contract_clauses', fn (Blueprint $table) => $table->dropColumn('type'));
        Schema::table('contracts', function (Blueprint $table) {
            $table->unique(['user_id', 'number']);
        });
        Schema::table('contracts', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'type', 'number']);
            $table->dropColumn(['type', 'bills', 'meta']);
        });
    }
};
