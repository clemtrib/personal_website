<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('audience')->nullable();      // « Pour qui »
            $table->text('summary');                      // accroche
            $table->json('deliverables')->nullable();     // liste de livrables
            $table->string('process')->nullable();        // déroulement / durée
            $table->string('icon', 50)->nullable();       // icône (liste fermée)
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'is_visible', 'order']);
        });

        Schema::table('users', function (Blueprint $table) {
            // Paramètres de la section « Offres de service »
            $table->string('services_title', 100)->nullable();
            $table->string('services_intro', 500)->nullable();
            // TJM (CAD / jour) — pour l'admin, config('site.tjm') sert de valeur par défaut
            $table->unsignedInteger('daily_rate')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_offers');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['services_title', 'services_intro', 'daily_rate']);
        });
    }
};
