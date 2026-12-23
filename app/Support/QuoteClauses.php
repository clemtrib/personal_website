<?php

namespace App\Support;

/**
 * Conditions d'une soumission (devis). Les lignes chiffrées sont saisies à part (meta.lines) ;
 * variables {{total}} et {{date_validite}}. Mêmes conventions que ContractClauses. Modèles fournis à titre indicatif.
 */
class QuoteClauses
{
    public const CATEGORIES = [
        'essentials' => 'Les indispensables',
        'options'    => 'Options',
    ];

    public const ESSENTIALS = ['description', 'validity', 'payment', 'excluded', 'acceptance'];

    public const VARIABLES = [
        'total'         => 'Total de la soumission, taxes incluses',
        'date_validite' => 'Date de fin de validité',
    ];

    /** @return list<array{key: string, category: string, title: string, body: string, hint: string|null}> */
    public static function all(): array
    {
        return [
            [
                'key'      => 'description',
                'category' => 'essentials',
                'title'    => 'Description des services',
                'body'     => '<p>La présente soumission porte sur [description du projet]. Les services et livrables sont détaillés dans le tableau des prix ci-dessus.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'validity',
                'category' => 'essentials',
                'title'    => 'Validité',
                'body'     => '<p>Cette soumission, d\'un montant total de {{total}}, est valable jusqu\'au {{date_validite}}. Passé ce délai, les prix et disponibilités peuvent être révisés.</p>',
                'hint'     => 'Le délai de validité se règle sous le tableau des prix.',
            ],
            [
                'key'      => 'payment',
                'category' => 'essentials',
                'title'    => 'Modalités de paiement',
                'body'     => '<p>Un acompte de [30] % est payable à l\'acceptation. Le solde est facturé [à la livraison / selon l\'avancement] et payable dans les [30] jours suivant la réception de la facture.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'excluded',
                'category' => 'essentials',
                'title'    => 'Exclusions',
                'body'     => '<p>Ne sont pas compris : l\'hébergement, les licences de logiciels tiers, le contenu (textes, images) et tout service non mentionné dans la présente soumission, qui feront l\'objet d\'une soumission distincte.</p>',
                'hint'     => 'Ce qui n\'est pas écrit sera réclamé : listez les exclusions courantes.',
            ],
            [
                'key'      => 'acceptance',
                'category' => 'essentials',
                'title'    => 'Acceptation',
                'body'     => '<p>La signature de la présente soumission par le Client vaut acceptation de son contenu et commande des services aux prix indiqués. Un contrat de service pourra préciser les autres conditions de la collaboration.</p>',
                'hint'     => 'La signature électronique du client vaut bon de commande.',
            ],
            [
                'key'      => 'estimate',
                'category' => 'options',
                'title'    => 'Estimation en temps',
                'body'     => '<p>Les quantités exprimées en heures ou en jours sont des estimations. La facturation se fera selon le temps réellement consacré ; le Prestataire avise le Client avant tout dépassement de plus de [10] %.</p>',
                'hint'     => 'Pour un mandat en régie plutôt qu\'à forfait.',
            ],
            [
                'key'      => 'schedule',
                'category' => 'options',
                'title'    => 'Échéancier',
                'body'     => '<p>Les travaux débutent dans les [10] jours ouvrables suivant l\'acceptation et le versement de l\'acompte. Livraison prévue : [date ou durée].</p>',
                'hint'     => null,
            ],
        ];
    }

    public static function find(string $key): ?array
    {
        return collect(self::all())->firstWhere('key', $key);
    }

    /** @return list<array{title: string, text: string}> */
    public static function watchList(): array
    {
        return [
            ['title' => 'Taxes', 'text' => 'Inscrit à la TPS/TVQ ? Elles sont ajoutées automatiquement, comme sur vos factures.'],
            ['title' => 'Portée floue', 'text' => 'Une ligne « site web » sans détail ouvre la porte aux demandes illimitées.'],
        ];
    }
}
