<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->string('stripe_balance_payment_link')->nullable()->after('stripe_payment_link');
            $table->string('stripe_balance_payment_link_id')->nullable()->after('stripe_balance_payment_link');
            $table->decimal('stripe_balance_amount', 10, 2)->nullable()->after('stripe_balance_payment_link_id');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['stripe_balance_payment_link', 'stripe_balance_payment_link_id', 'stripe_balance_amount']);
        });
    }
};
