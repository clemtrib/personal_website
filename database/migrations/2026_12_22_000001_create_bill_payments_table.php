<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bill_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->date('paid_at');
            $table->string('method', 20);          // stripe | interac | other
            $table->string('type', 20);            // full | partial
            $table->string('stripe_session_id')->nullable()->unique();
            $table->string('stripe_payment_intent_id')->nullable()->index();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('unpaid')->after('is_paid'); // unpaid | partial | paid
        });

        // Reprise de l'existant : les factures déjà payées reçoivent le statut "paid"
        // et un paiement complet dans l'historique.
        DB::table('bills')->where('is_paid', true)->update(['payment_status' => 'paid']);

        DB::table('bills')
            ->where('is_paid', true)
            ->whereNotNull('user_id')
            ->orderBy('id')
            ->each(function ($bill) {
                DB::table('bill_payments')->insert([
                    'user_id'                  => $bill->user_id,
                    'bill_id'                  => $bill->id,
                    'amount'                   => $bill->total,
                    'paid_at'                  => substr((string) ($bill->updated_at ?? $bill->created_at ?? now()), 0, 10),
                    'method'                   => $bill->stripe_payment_intent_id ? 'stripe' : 'other',
                    'type'                     => 'full',
                    'stripe_payment_intent_id' => $bill->stripe_payment_intent_id,
                    'note'                     => 'Repris de l\'ancien statut "payée"',
                    'created_at'               => now(),
                    'updated_at'               => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_payments');

        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn('payment_status');
        });
    }
};
