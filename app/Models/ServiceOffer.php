<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceOffer extends Model
{
    use HasFactory;

    public const DEFAULT_TITLE = 'Services';

    /** Icônes proposées dans le formulaire (correspondance lucide côté front). */
    public const ICONS = ['code', 'wrench', 'search', 'rocket', 'layers', 'shield', 'gauge', 'users', 'lightbulb', 'message'];

    public const MAX_DELIVERABLES = 6;

    protected $fillable = [
        'user_id',
        'title',
        'audience',
        'summary',
        'deliverables',
        'process',
        'icon',
        'is_featured',
        'is_visible',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'deliverables' => 'array',
            'is_featured'  => 'boolean',
            'is_visible'   => 'boolean',
            'order'        => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    /**
     * Offres publiées d'un utilisateur, dans l'ordre d'affichage (champs publics uniquement).
     */
    public static function publicFor(?int $userId)
    {
        if (!$userId) {
            return collect();
        }

        return static::query()
            ->where('user_id', $userId)
            ->visible()
            ->orderBy('order')
            ->orderBy('id')
            ->get(['id', 'title', 'audience', 'summary', 'deliverables', 'process', 'icon', 'is_featured']);
    }

    /**
     * Offres suggérées pour démarrer (modifiables ensuite).
     */
    public static function suggestions(): array
    {
        return [
            [
                'title'        => 'Application web sur mesure',
                'audience'     => 'PME, startups et organismes avec un besoin métier précis',
                'summary'      => "Vous avez un processus à outiller ou un produit à lancer ? Je conçois et développe votre application de A à Z, du cadrage à la mise en production, avec un code propre et maintenable.",
                'deliverables' => [
                    'Atelier de cadrage et maquettes',
                    'Application Laravel / Vue.js',
                    'Paiements, emails, intégrations (Stripe, Google…)',
                    'Mise en production et documentation',
                ],
                'process'      => 'Cadrage, puis livraisons itératives toutes les 2 semaines',
                'icon'         => 'rocket',
                'is_featured'  => true,
            ],
            [
                'title'        => 'Reprise et évolution d\'application',
                'audience'     => 'Équipes dont l\'application est difficile à faire évoluer ou sans développeur attitré',
                'summary'      => "Votre application existante fonctionne mais devient difficile à maintenir ? Je la reprends en main, la stabilise et la fais évoluer sans tout réécrire.",
                'deliverables' => [
                    'Diagnostic de départ',
                    'Corrections et dette technique priorisée',
                    'Nouvelles fonctionnalités',
                    'Mises à jour Laravel / PHP / dépendances',
                ],
                'process'      => 'Mission ponctuelle ou accompagnement récurrent',
                'icon'         => 'wrench',
                'is_featured'  => false,
            ],
            [
                'title'        => 'Audit et accompagnement technique',
                'audience'     => 'Dirigeants et équipes qui veulent un regard extérieur avant de décider',
                'summary'      => "Avant d'investir ou de recruter, faites le point : sécurité, performance, architecture et qualité du code, avec des recommandations concrètes.",
                'deliverables' => [
                    'Rapport d\'audit (sécurité, performance, architecture)',
                    'Plan d\'action priorisé',
                    'Séance de restitution',
                ],
                'process'      => 'Quelques jours selon la taille du projet',
                'icon'         => 'search',
                'is_featured'  => false,
            ],
        ];
    }
}
