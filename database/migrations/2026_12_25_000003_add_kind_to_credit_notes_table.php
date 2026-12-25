<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Radiations de créance : écritures internes (jamais envoyées au client) stockées avec les notes de crédit.
 * `kind` distingue les deux ; chaque type a sa propre numérotation (NC-0001, RAD-0001).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_notes', function (Blueprint $table) {
            $table->string('kind', 20)->default('credit_note')->after('bill_id');
        });

        Schema::table('credit_notes', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'sequence']);
            $table->unique(['user_id', 'kind', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::table('credit_notes', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'kind', 'sequence']);
        });

        Schema::table('credit_notes', function (Blueprint $table) {
            $table->dropColumn('kind');
            $table->unique(['user_id', 'sequence']);
        });
    }
};
