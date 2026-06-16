<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'no_tps')) {
                $table->string('no_tps')->nullable()->after('is_admin');
            }
            if (!Schema::hasColumn('users', 'no_tvq')) {
                $table->string('no_tvq')->nullable()->after('no_tps');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['no_tps', 'no_tvq']);
        });
    }
};
