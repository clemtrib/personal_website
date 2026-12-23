<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            // Identifiant Stripe du lien de la facture complète, pour pouvoir le désactiver
            // (renseigné à la création ; retrouvé via l'API pour les factures existantes)
            $table->string('stripe_payment_link_id')->nullable()->after('stripe_payment_link');
            $table->boolean('stripe_payment_link_active')->default(true)->after('stripe_payment_link_id');
            // Date d'envoi au client du lien « solde restant » actuel
            $table->timestamp('balance_link_sent_at')->nullable()->after('stripe_balance_amount');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['stripe_payment_link_id', 'stripe_payment_link_active', 'balance_link_sent_at']);
        });
    }
};
