<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('billing_name')->nullable()->after('name');
            $table->string('billing_address_line_1')->nullable()->after('billing_name');
            $table->string('billing_address_line_2')->nullable()->after('billing_address_line_1');
            $table->string('billing_zip_code', 10)->nullable()->after('billing_address_line_2');
            $table->string('billing_city')->nullable()->after('billing_zip_code');
            $table->string('billing_province', 2)->nullable()->after('billing_city');
            $table->string('billing_country', 2)->nullable()->after('billing_province');
            $table->string('billing_phone')->nullable()->after('billing_country');
            $table->string('billing_website')->nullable()->after('billing_phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'billing_name', 'billing_address_line_1', 'billing_address_line_2',
                'billing_zip_code', 'billing_city', 'billing_province', 'billing_country',
                'billing_phone', 'billing_website',
            ]);
        });
    }
};
