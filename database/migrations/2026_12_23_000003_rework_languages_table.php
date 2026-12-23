<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Registre des langues de la plateforme (voir plans/multilingue.md).
 * - fr → fr_CA : langue active et par défaut.
 * - en → en_CA : inactive pour l'interface, conservée comme langue de communication des clients (D1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('languages', function (Blueprint $table) {
            $table->string('code', 10)->change();
            $table->string('native_name')->nullable()->after('name');
            $table->string('url_prefix', 10)->nullable()->after('native_name');
            $table->boolean('is_active')->default(false)->after('url_prefix');
            $table->boolean('is_default')->default(false)->after('is_active');
            $table->boolean('for_communication')->default(false)->after('is_default');
            $table->unsignedInteger('order')->default(0)->after('for_communication');
        });

        $now = now();

        $this->upsert('fr', [
            'code' => 'fr_CA', 'name' => 'Français (Canada)', 'native_name' => 'Français', 'url_prefix' => 'fr',
            'is_active' => true, 'is_default' => true, 'for_communication' => true, 'order' => 1,
        ], $now);

        $this->upsert('en', [
            'code' => 'en_CA', 'name' => 'Anglais (Canada)', 'native_name' => 'English', 'url_prefix' => 'en',
            'is_active' => false, 'is_default' => false, 'for_communication' => true, 'order' => 2,
        ], $now);

        Schema::table('languages', function (Blueprint $table) {
            $table->unique('url_prefix');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('communication_language', 10)->default('fr_CA')->change();
        });

        DB::table('customers')->where('communication_language', 'fr')->update(['communication_language' => 'fr_CA']);
        DB::table('customers')->where('communication_language', 'en')->update(['communication_language' => 'en_CA']);
        DB::table('customers')->whereNull('communication_language')->update(['communication_language' => 'fr_CA']);
    }

    public function down(): void
    {
        DB::table('customers')->where('communication_language', 'like', 'en%')->update(['communication_language' => 'en']);
        DB::table('customers')->where('communication_language', 'not like', 'en%')->update(['communication_language' => 'fr']);

        Schema::table('customers', function (Blueprint $table) {
            $table->string('communication_language', 5)->default('fr')->change();
        });

        DB::table('languages')->whereNotIn('code', ['fr_CA', 'en_CA'])->delete();
        DB::table('languages')->where('code', 'fr_CA')->update(['code' => 'fr', 'name' => 'Français']);
        DB::table('languages')->where('code', 'en_CA')->update(['code' => 'en', 'name' => 'English']);

        Schema::table('languages', function (Blueprint $table) {
            $table->dropUnique(['url_prefix']);
            $table->dropColumn(['native_name', 'url_prefix', 'is_active', 'is_default', 'for_communication', 'order']);
        });

        Schema::table('languages', function (Blueprint $table) {
            $table->string('code', 5)->change();
        });
    }

    private function upsert(string $legacyCode, array $values, $now): void
    {
        $updated = DB::table('languages')->where('code', $legacyCode)->update($values + ['updated_at' => $now]);

        if (!$updated && !DB::table('languages')->where('code', $values['code'])->exists()) {
            DB::table('languages')->insert($values + ['created_at' => $now, 'updated_at' => $now]);
        }
    }
};
