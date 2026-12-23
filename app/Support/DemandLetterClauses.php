<?php

namespace App\Support;

/**
 * Paragraphes génériques de lettre de mise en demeure pour factures impayées (droit québécois).
 *
 * Même fonctionnement que ContractClauses :
 * - le texte est copié dans la lettre au moment de l'insertion ;
 * - [ … ] : passage à compléter, signalé avant la finalisation ;
 * - {{variable}} : valeur calculée automatiquement (voir VARIABLES) ;
 * - `block` : élément spécial sans texte (ici le tableau des factures impayées), positionnable comme un paragraphe.
 *
 * Modèles fournis à titre indicatif : ils ne remplacent pas l'avis d'un juriste.
 */
class DemandLetterClauses
{
    public const CATEGORIES = [
        'facts'        => 'Rappel des faits',
        'demand'       => 'Mise en demeure',
        'consequences' => 'Conséquences',
        'closing'      => 'Formules de clôture',
    ];

    /** Paragraphes insérés par défaut dans une nouvelle lettre (et par « Insérer les indispensables ») */
    public const ESSENTIALS = ['facts', 'bills_table', 'balance', 'formal_notice', 'interest', 'payment_methods', 'legal_action', 'reservation', 'act_accordingly', 'politeness'];

    /** Variables calculées, remplacées à l'affichage et dans le PDF */
    public const VARIABLES = [
        'montant_du'      => 'Solde total des factures visées',
        'nombre_factures' => 'Nombre de factures visées',
        'contrat'         => 'Contrat de référence (numéro et titre)',
        'date_contrat'    => 'Date du contrat (signature ou entrée en vigueur)',
        'delai'           => 'Délai accordé (jours)',
        'date_limite'     => 'Date limite de paiement',
    ];

    /**
     * @return list<array{key: string, category: string, title: string, body: string, hint: string|null, block?: string}>
     */
    public static function all(): array
    {
        return [
            // --- Rappel des faits ---
            [
                'key'      => 'facts',
                'category' => 'facts',
                'title'    => 'Services rendus',
                'body'     => '<p>Nous vous avons fourni des services de [nature des services] dans le cadre de [notre contrat du ___ / votre demande du ___]. Ces services vous ont été facturés comme suit :</p>',
                'hint'     => 'Restez factuel : la lettre pourra être produite devant le tribunal.',
            ],
            [
                'key'      => 'contract_reference',
                'category' => 'facts',
                'title'    => 'Contrat de référence',
                'body'     => '<p>Ces services ont été rendus en exécution du contrat {{contrat}} conclu entre nous le {{date_contrat}}, dont les conditions de paiement n\'ont pas été respectées.</p>',
                'hint'     => 'Ajouté automatiquement quand un contrat finalisé ou signé existe pour ce client. Choisissez le contrat dans le panneau latéral.',
            ],
            [
                'key'      => 'bills_table',
                'category' => 'facts',
                'title'    => 'Tableau des factures impayées',
                'body'     => '',
                'hint'     => 'Numéro, date, montant, sommes déjà reçues et solde de chaque facture visée. Les montants sont figés à la finalisation.',
                'block'    => 'bills',
            ],
            [
                'key'      => 'balance',
                'category' => 'facts',
                'title'    => 'Solde impayé',
                'body'     => '<p>Malgré nos rappels, la somme de {{montant_du}} demeure impayée à ce jour.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'payment_terms',
                'category' => 'facts',
                'title'    => 'Rappel des conditions de paiement',
                'body'     => '<p>Conformément à [l\'article ___ de notre contrat / nos conditions de paiement], nos factures sont payables dans les [30] jours suivant leur émission.</p>',
                'hint'     => null,
            ],

            // --- Mise en demeure ---
            [
                'key'      => 'formal_notice',
                'category' => 'demand',
                'title'    => 'Demande de paiement',
                'body'     => '<p>Par la présente, nous vous mettons en demeure de nous payer la somme de {{montant_du}} dans un délai de {{delai}} jours suivant la réception de la présente, soit au plus tard le {{date_limite}}.</p>',
                'hint'     => 'Cœur de la lettre : montant précis et délai raisonnable (10 jours est l\'usage).',
            ],
            [
                'key'      => 'interest',
                'category' => 'demand',
                'title'    => 'Intérêts',
                'body'     => '<p>Cette somme porte intérêt au taux annuel de [12] % prévu à notre entente ou, à défaut, au taux légal, à compter de l\'échéance de chaque facture (article 1617 du Code civil du Québec).</p>',
                'hint'     => 'Sans taux convenu par écrit, seul le taux légal s\'applique.',
            ],
            [
                'key'      => 'payment_methods',
                'category' => 'demand',
                'title'    => 'Modes de paiement',
                'body'     => '<p>Vous pouvez effectuer ce paiement par [virement Interac à l\'adresse ___ / chèque à l\'ordre de ___ / le lien de paiement joint à nos factures].</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'arrangement',
                'category' => 'demand',
                'title'    => 'Entente de paiement',
                'body'     => '<p>Si vous souhaitez convenir d\'une entente de paiement, nous vous invitons à communiquer avec nous avant l\'expiration de ce délai.</p>',
                'hint'     => 'Montre votre bonne foi, utile si le dossier va en cour.',
            ],

            // --- Conséquences ---
            [
                'key'      => 'legal_action',
                'category' => 'consequences',
                'title'    => 'Recours judiciaires',
                'body'     => '<p>À défaut de paiement dans ce délai, nous entreprendrons sans autre avis les procédures judiciaires appropriées afin de recouvrer cette somme, avec les intérêts et les frais, notamment devant la Division des petites créances de la Cour du Québec.</p>',
                'hint'     => 'Petites créances : réclamations jusqu\'à 15 000 $. La mise en demeure en est un préalable.',
            ],
            [
                'key'      => 'suspension',
                'category' => 'consequences',
                'title'    => 'Suspension des services',
                'body'     => '<p>Nous suspendons par ailleurs toute prestation de services jusqu\'au paiement complet des sommes dues.</p>',
                'hint'     => 'Seulement si votre contrat le prévoit, ou si les services sont encore en cours.',
            ],
            [
                'key'      => 'intellectual_property',
                'category' => 'consequences',
                'title'    => 'Propriété intellectuelle non cédée',
                'body'     => '<p>Nous vous rappelons que, conformément à notre contrat, la cession des droits de propriété intellectuelle sur les livrables n\'intervient qu\'au paiement complet. D\'ici là, toute utilisation des livrables au-delà de la licence prévue au contrat se fait sans droit.</p>',
                'hint'     => 'Seulement si votre contrat prévoit une cession au paiement complet.',
            ],
            [
                'key'      => 'collection_costs',
                'category' => 'consequences',
                'title'    => 'Frais de recouvrement',
                'body'     => '<p>Les frais engagés pour le recouvrement de cette somme pourront vous être réclamés, dans la mesure prévue par notre entente et par la loi.</p>',
                'hint'     => null,
            ],

            // --- Formules de clôture ---
            [
                'key'      => 'reservation',
                'category' => 'closing',
                'title'    => 'Réserve des droits',
                'body'     => '<p>La présente est sans préjudice de nos autres droits et recours, que nous nous réservons expressément.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'act_accordingly',
                'category' => 'closing',
                'title'    => 'Veuillez agir en conséquence',
                'body'     => '<p>Veuillez agir en conséquence.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'politeness',
                'category' => 'closing',
                'title'    => 'Salutations',
                'body'     => '<p>Veuillez agréer, Madame, Monsieur, l\'expression de nos salutations distinguées.</p>',
                'hint'     => null,
            ],
        ];
    }

    public static function find(string $key): ?array
    {
        return collect(self::all())->firstWhere('key', $key);
    }

    /** Bonnes pratiques affichées dans l'éditeur */
    public static function watchList(): array
    {
        return [
            ['title' => 'Preuve de réception', 'text' => 'Envoyez la lettre par un moyen qui laisse une preuve : courrier recommandé, huissier, ou courriel avec accusé de réception.'],
            ['title' => 'Délai raisonnable', 'text' => '10 jours est l\'usage. Un délai trop court peut vous être reproché.'],
            ['title' => 'Ton factuel', 'text' => 'Restez précis et courtois, sans menace ni exagération : la lettre peut être produite devant le tribunal.'],
            ['title' => 'Copie et preuve d\'envoi', 'text' => 'Conservez une copie signée et la preuve d\'envoi : elles vous seront demandées aux petites créances.'],
        ];
    }
}
