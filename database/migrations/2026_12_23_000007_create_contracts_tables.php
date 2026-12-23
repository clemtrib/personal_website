<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contrats de service : NEQ des parties, contrats (coordonnées figées + clauses) et bibliothèque de clauses personnelles.
 * Les clauses génériques ne sont pas en base : elles sont versionnées dans App\Support\ContractClauses.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Numéro d'entreprise du Québec (10 chiffres) : prestataire et clients
        Schema::table('users', function (Blueprint $table) {
            $table->string('neq', 10)->nullable()->after('no_tvq');
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->string('neq', 10)->nullable()->after('company');
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('number'); // séquence propre à chaque utilisateur
            $table->string('title');
            $table->string('status', 20)->default('draft'); // draft | finalized
            $table->date('effective_date')->nullable();
            $table->json('provider');      // coordonnées du prestataire, figées à la création (modifiables en brouillon)
            $table->json('customer');      // coordonnées du client, idem
            $table->json('clauses');       // [{uid, title, body, source}]
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'number']);
        });

        Schema::create('contract_clauses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_clauses');
        Schema::dropIfExists('contracts');
        Schema::table('customers', fn (Blueprint $table) => $table->dropColumn('neq'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('neq'));
    }
};
