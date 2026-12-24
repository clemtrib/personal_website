<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Numérotation des factures propre à chaque utilisateur (suite sans trou ni doublon).
 * Les factures existantes gardent leur numéro actuel (leur id) : aucune n'est renumérotée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (! Schema::hasColumn('bills', 'number')) {
                $table->string('number', 40)->nullable()->after('id');
            }
        });

        DB::table('bills')->whereNull('number')->update(['number' => DB::raw('CAST(id AS CHAR)')]);

        Schema::table('bills', function (Blueprint $table) {
            $table->unique(['user_id', 'number']);
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'invoice_prefix')) {
                $table->string('invoice_prefix', 20)->nullable();
                $table->unsignedInteger('invoice_next_number')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'number']);
            $table->dropColumn('number');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['invoice_prefix', 'invoice_next_number']);
        });
    }
};
