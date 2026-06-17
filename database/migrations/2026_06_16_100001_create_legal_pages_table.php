<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->longText('content');
            $table->timestamps();
        });

        // Seed du contenu initial
        DB::table('legal_pages')->insert([
            [
                'slug'       => 'terms',
                'title'      => 'Conditions générales d\'utilisation',
                'content'    => '<p>Contenu des CGU à rédiger.</p>',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slug'       => 'privacy',
                'title'      => 'Politique de confidentialité',
                'content'    => '<p>Contenu de la politique de confidentialité à rédiger.</p>',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_pages');
    }
};
