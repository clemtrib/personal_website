<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach ([
                'billing_name', 'billing_address_line_1', 'billing_address_line_2',
                'billing_zip_code', 'billing_city', 'billing_province',
                'billing_country', 'billing_phone', 'billing_website',
            ] as $col) {
                if (!Schema::hasColumn('users', $col)) {
                    match ($col) {
                        'billing_zip_code'   => $table->string($col, 10)->nullable(),
                        'billing_province',
                        'billing_country'    => $table->string($col, 2)->nullable(),
                        default              => $table->string($col)->nullable(),
                    };
                }
            }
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
