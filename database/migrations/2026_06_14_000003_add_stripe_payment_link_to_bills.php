<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (!Schema::hasColumn('bills', 'stripe_payment_link')) {
                $table->string('stripe_payment_link')->nullable()->after('is_cancelled');
            }
            if (!Schema::hasColumn('bills', 'stripe_payment_intent_id')) {
                $table->string('stripe_payment_intent_id')->nullable()->after('stripe_payment_link');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['stripe_payment_link', 'stripe_payment_intent_id']);
        });
    }
};
