<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lien facultatif d'un projet vers un contrat créé dans l'application.
 * Le numéro de contrat (texte libre) reste la donnée affichée ; supprimer le contrat retire seulement le lien.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_projects', function (Blueprint $table) {
            $table->foreignId('contract_id')->nullable()->after('contract_number')->constrained('contracts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('task_projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contract_id');
        });
    }
};
