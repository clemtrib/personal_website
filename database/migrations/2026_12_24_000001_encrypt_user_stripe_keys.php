<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chiffre les clés Stripe secrètes des utilisateurs (cast `encrypted` sur User).
 * Le chiffré est plus long qu'une clé : la colonne passe en TEXT.
 * Idempotente : seules les valeurs encore en clair (sk_… / rk_…) sont chiffrées.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('payment_stripe_secret_key')->nullable()->change();
        });

        DB::table('users')
            ->whereNotNull('payment_stripe_secret_key')
            ->where(fn ($q) => $q->where('payment_stripe_secret_key', 'like', 'sk\_%')
                ->orWhere('payment_stripe_secret_key', 'like', 'rk\_%'))
            ->select('id', 'payment_stripe_secret_key')
            ->orderBy('id')
            ->each(function ($row) {
                DB::table('users')->where('id', $row->id)->update([
                    'payment_stripe_secret_key' => Crypt::encryptString($row->payment_stripe_secret_key),
                ]);
            });
    }

    public function down(): void
    {
        DB::table('users')
            ->whereNotNull('payment_stripe_secret_key')
            ->select('id', 'payment_stripe_secret_key')
            ->orderBy('id')
            ->each(function ($row) {
                try {
                    $plain = Crypt::decryptString($row->payment_stripe_secret_key);
                } catch (\Throwable) {
                    return; // déjà en clair
                }
                DB::table('users')->where('id', $row->id)->update(['payment_stripe_secret_key' => $plain]);
            });
    }
};
