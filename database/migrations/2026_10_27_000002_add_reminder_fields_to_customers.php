<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->boolean('auto_reminder')->default(false)->after('emails_cc');
            $table->string('communication_language', 5)->default('fr')->after('auto_reminder');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['auto_reminder', 'communication_language']);
        });
    }
};
