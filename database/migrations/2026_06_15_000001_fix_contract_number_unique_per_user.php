<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_projects', function (Blueprint $table) {
            try { $table->dropUnique('task_projects_contract_number_unique'); } catch (\Exception $e) {}
            try { $table->unique(['customer_id', 'contract_number']); } catch (\Exception $e) {}
        });
    }

    public function down(): void
    {
        Schema::table('task_projects', function (Blueprint $table) {
            $table->dropUnique(['customer_id', 'contract_number']);
            $table->unique('contract_number');
        });
    }
};
