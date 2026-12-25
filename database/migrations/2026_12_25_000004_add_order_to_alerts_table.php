<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alerts', function (Blueprint $table) {
            $table->unsignedInteger('order')->default(0)->after('scope');
        });

        // Ordre initial : celui affiché jusqu'ici (la plus récente en premier)
        DB::table('alerts')->orderByDesc('created_at')->orderByDesc('id')->pluck('id')
            ->each(fn ($id, $index) => DB::table('alerts')->where('id', $id)->update(['order' => $index + 1]));
    }

    public function down(): void
    {
        Schema::table('alerts', function (Blueprint $table) {
            $table->dropColumn('order');
        });
    }
};
