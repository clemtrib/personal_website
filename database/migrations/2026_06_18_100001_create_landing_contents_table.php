<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_contents', function (Blueprint $table) {
            $table->id();
            $table->string('badge_text');
            $table->string('hero_title_line2');
            $table->text('hero_description');
            $table->string('cta_text');
            $table->string('card1_title');
            $table->text('card1_description');
            $table->string('card2_title');
            $table->text('card2_description');
            $table->string('card3_title');
            $table->text('card3_description');
            $table->string('pricing_title');
            $table->string('pricing_subtitle');
            $table->timestamps();
        });

        DB::table('landing_contents')->insert([
            'badge_text'         => 'Fait au Québec — par Clément Tribouillard',
            'hero_title_line2'   => 'pour les travailleurs autonomes du Québec',
            'hero_description'   => 'Facturation, clients, projets — et un répertoire pour vous faire trouver.',
            'cta_text'           => "Commencer — 14 jours gratuits",
            'card1_title'        => 'clemtrib CRM',
            'card1_description'  => 'Facturation professionnelle, gestion de clients, suivi de projets et tâches — tout ce qu\'il faut pour gérer votre activité.',
            'card2_title'        => 'Répertoire freelance',
            'card2_description'  => 'Trouvez un travailleur autonome qualifié — développeurs, designers, consultants et plus.',
            'card3_title'        => 'Clément Tribouillard',
            'card3_description'  => 'Développeur web full-stack basé à Montréal. Créateur de clemtrib.',
            'pricing_title'      => 'Tarifs simples',
            'pricing_subtitle'   => "14 jours d'essai gratuit — aucune carte requise.",
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_contents');
    }
};
