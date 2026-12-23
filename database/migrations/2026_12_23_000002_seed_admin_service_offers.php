<?php

use App\Models\ServiceOffer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Contenu de départ du portfolio : les offres suggérées sont créées pour le compte admin
 * s'il n'en a encore aucune. Elles restent modifiables depuis le backoffice.
 */
return new class extends Migration
{
    public function up(): void
    {
        $adminId = DB::table('users')->where('is_admin', true)->orderBy('id')->value('id');
        if (!$adminId || DB::table('service_offers')->where('user_id', $adminId)->exists()) {
            return;
        }

        foreach (ServiceOffer::suggestions() as $index => $offer) {
            DB::table('service_offers')->insert([
                'user_id'      => $adminId,
                'title'        => $offer['title'],
                'audience'     => $offer['audience'],
                'summary'      => $offer['summary'],
                'deliverables' => json_encode($offer['deliverables'], JSON_UNESCAPED_UNICODE),
                'process'      => $offer['process'],
                'icon'         => $offer['icon'],
                'is_featured'  => $offer['is_featured'],
                'is_visible'   => true,
                'order'        => $index + 1,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Contenu éditorial : rien à annuler automatiquement
    }
};
