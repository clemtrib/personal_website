<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Liens entre documents :
 * - contract_bill : factures rattachées à un contrat (la facture émise n'est pas modifiée)
 * - contracts.related_contract_id : contrat de référence cité par une mise en demeure
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_bill', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['contract_id', 'bill_id']);
        });

        Schema::table('contracts', function (Blueprint $table) {
            $table->foreignId('related_contract_id')->nullable()->after('customer_id')->constrained('contracts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('related_contract_id');
        });
        Schema::dropIfExists('contract_bill');
    }
};
