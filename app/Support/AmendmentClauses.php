<?php

namespace App\Support;

/**
 * Clauses d'avenant à un contrat de service. Variables {{contrat}} et {{date_contrat}} : contrat modifié.
 * Mêmes conventions que ContractClauses. Modèles fournis à titre indicatif.
 */
class AmendmentClauses
{
    public const CATEGORIES = [
        'essentials' => 'Les indispensables',
        'changes'    => 'Modifications courantes',
    ];

    public const ESSENTIALS = ['reference', 'changes', 'other_terms', 'effective'];

    public const VARIABLES = [
        'contrat'      => 'Contrat modifié (numéro et titre)',
        'date_contrat' => 'Date du contrat (signature ou entrée en vigueur)',
    ];

    /** @return list<array{key: string, category: string, title: string, body: string, hint: string|null}> */
    public static function all(): array
    {
        return [
            [
                'key'      => 'reference',
                'category' => 'essentials',
                'title'    => 'Contrat modifié',
                'body'     => '<p>Le présent avenant modifie le contrat {{contrat}} conclu entre les parties le {{date_contrat}} (ci-après « le Contrat »). Les termes définis dans le Contrat ont le même sens dans le présent avenant.</p>',
                'hint'     => 'Choisissez le contrat modifié à la création de l\'avenant.',
            ],
            [
                'key'      => 'changes',
                'category' => 'essentials',
                'title'    => 'Modifications',
                'body'     => '<p>Les parties conviennent de modifier le Contrat comme suit :</p><ul><li>[article ou élément modifié] : [nouvelle rédaction]</li></ul>',
                'hint'     => 'Citez l\'article visé et donnez sa nouvelle rédaction complète : évitez les formulations ambiguës.',
            ],
            [
                'key'      => 'other_terms',
                'category' => 'essentials',
                'title'    => 'Maintien des autres conditions',
                'body'     => '<p>Toutes les autres dispositions du Contrat demeurent inchangées et continuent de s\'appliquer. En cas de contradiction, le présent avenant l\'emporte sur le Contrat.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'effective',
                'category' => 'essentials',
                'title'    => 'Prise d\'effet',
                'body'     => '<p>Le présent avenant prend effet à la date de sa signature par les deux parties, ou le [date] si cette date est postérieure.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'scope_extension',
                'category' => 'changes',
                'title'    => 'Ajout de services',
                'body'     => '<p>Les services suivants sont ajoutés à la portée du Contrat : [description des services ajoutés]. Livrables : [livrables].</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'fees_change',
                'category' => 'changes',
                'title'    => 'Prix',
                'body'     => '<p>En contrepartie, le prix prévu au Contrat est [augmenté de / porté à] [montant] $, taxes en sus, payable selon les modalités du Contrat.</p>',
                'hint'     => 'Indiquez toujours l\'impact financier, même nul (« sans frais supplémentaires »).',
            ],
            [
                'key'      => 'rate_change',
                'category' => 'changes',
                'title'    => 'Taux horaire ou journalier',
                'body'     => '<p>À compter du [date], le taux applicable aux services est de [montant] $ par [heure / jour], taxes en sus.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'schedule_change',
                'category' => 'changes',
                'title'    => 'Échéancier',
                'body'     => '<p>La date de livraison prévue au Contrat est reportée au [date]. Ce report résulte de [cause] et ne constitue pas un manquement du Prestataire.</p>',
                'hint'     => 'Précisez la cause du report pour éviter un reproche de retard ultérieur.',
            ],
            [
                'key'      => 'term_extension',
                'category' => 'changes',
                'title'    => 'Prolongation',
                'body'     => '<p>La durée du Contrat est prolongée jusqu\'au [date], aux mêmes conditions.</p>',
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
            ['title' => 'Avenant verbal', 'text' => 'Un changement de portée accepté par courriel ou oralement est difficile à prouver : formalisez-le.'],
            ['title' => 'Prix oublié', 'text' => 'Toute modification de portée doit préciser son effet sur le prix et l\'échéancier.'],
        ];
    }
}
