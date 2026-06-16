<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'billing_person_name')) {
                $table->string('billing_person_name')->nullable()->after('billing_name');
            }
            if (!Schema::hasColumn('users', 'billing_payment_instructions')) {
                $table->text('billing_payment_instructions')->nullable()->after('billing_product_name');
            }
        });

        Schema::table('bills', function (Blueprint $table) {
            if (!Schema::hasColumn('bills', 'provider_person_name')) {
                $table->string('provider_person_name')->nullable()->after('provider_name');
            }
            if (!Schema::hasColumn('bills', 'payment_instructions')) {
                $table->text('payment_instructions')->nullable()->after('provider_logo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['billing_person_name', 'billing_payment_instructions']);
        });
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['provider_person_name', 'payment_instructions']);
        });
    }
};
