<?php

namespace App\Support;

/**
 * Clauses génériques de contrat de service (droit québécois), proposées dans la bibliothèque de l'éditeur.
 *
 * - Versionnées dans le code : une amélioration profite à tous à la prochaine mise en production,
 *   sans modifier les contrats existants (le texte est copié dans le contrat au moment de l'insertion).
 * - Termes définis : « le Prestataire » et « le Client » (voir l'en-tête du contrat).
 * - Les passages entre crochets [ … ] sont à compléter : ils sont surlignés dans l'éditeur et signalés avant la finalisation.
 * - `hint` : conseil affiché dans la bibliothèque, jamais imprimé dans le contrat.
 *
 * Modèles fournis à titre indicatif : ils ne remplacent pas l'avis d'un juriste.
 */
class ContractClauses
{
    public const CATEGORIES = [
        'essentials' => 'Les indispensables',
        'risks'      => 'Pour limiter les risques',
        'general'    => 'Dispositions générales',
    ];

    /** Clauses ajoutées par « Insérer les indispensables » */
    public const ESSENTIALS = ['independence', 'scope', 'client_collaboration', 'changes', 'fees', 'payment', 'late_payment', 'acceptance', 'intellectual_property', 'termination'];

    /**
     * @return list<array{key: string, category: string, title: string, body: string, hint: string|null}>
     */
    public static function all(): array
    {
        return [
            // --- Les indispensables ---
            [
                'key'      => 'independence',
                'category' => 'essentials',
                'title'    => 'Statut de travailleur autonome',
                'body'     => '<p>Le Prestataire agit à titre de travailleur autonome. Il choisit librement les moyens d\'exécution des services, utilise ses propres outils et équipements, organise lui-même son horaire et demeure libre d\'offrir ses services à d\'autres clients pendant la durée du contrat.</p>'
                    .'<p>Aucun lien de subordination n\'existe entre les parties. Le présent contrat ne crée aucune relation d\'emploi, de société ou de mandat de représentation.</p>',
                'hint'     => 'La mention ne suffit pas : si, dans les faits, la subordination au client est claire, Revenu Québec peut conclure au salariat.',
            ],
            [
                'key'      => 'scope',
                'category' => 'essentials',
                'title'    => 'Objet et portée des services',
                'body'     => '<p>Le Prestataire s\'engage à réaliser les services suivants : [décrire les services].</p>'
                    .'<p>Livrables : [liste des livrables].</p>'
                    .'<p>Sont exclus de la portée : [exclusions], ainsi que tout élément qui n\'y est pas expressément mentionné.</p>'
                    .'<p>Le prix comprend [2] cycles de révision par livrable. Toute révision additionnelle est traitée comme une demande de changement.</p>',
                'hint'     => 'Livrables, exclusions explicites et nombre de révisions : la principale protection contre les dépassements.',
            ],
            [
                'key'      => 'client_collaboration',
                'category' => 'essentials',
                'title'    => 'Collaboration du Client',
                'body'     => '<p>Le Client fournit en temps utile les accès, contenus, informations et approbations nécessaires à l\'exécution des services, notamment : [accès, contenus, comptes].</p>'
                    .'<p>Il s\'engage à répondre aux demandes du Prestataire dans un délai de [3] jours ouvrables. Tout retard attribuable au Client reporte d\'autant les échéances, sans pénalité pour le Prestataire.</p>',
                'hint'     => 'Dépendances côté client : accès, contenus, délais de réponse.',
            ],
            [
                'key'      => 'changes',
                'category' => 'essentials',
                'title'    => 'Demandes de changement',
                'body'     => '<p>Toute demande qui excède la portée convenue fait l\'objet d\'une estimation écrite précisant son coût et son incidence sur l\'échéancier. Les travaux correspondants ne sont entrepris qu\'après l\'approbation écrite de cette estimation par le Client.</p>',
                'hint'     => 'Tout ajout est chiffré et approuvé par écrit avant d\'être réalisé.',
            ],
            [
                'key'      => 'fees',
                'category' => 'essentials',
                'title'    => 'Honoraires et frais',
                'body'     => '<p>Les services sont facturés [au taux horaire de ___ $ / au tarif journalier de ___ $ / au prix forfaitaire de ___ $]. Les taxes applicables, le cas échéant, sont en sus.</p>'
                    .'<p>Les frais engagés pour le compte du Client et approuvés au préalable par écrit (licences, hébergement, déplacements, etc.) lui sont refacturés au coût réel.</p>',
                'hint'     => 'Taux ou forfait. Taxes en sus seulement si vous êtes inscrit aux fichiers de la TPS et de la TVQ.',
            ],
            [
                'key'      => 'payment',
                'category' => 'essentials',
                'title'    => 'Acompte et modalités de paiement',
                'body'     => '<p>Un acompte de [30] % du prix est payable à la signature du contrat ; les travaux débutent à sa réception.</p>'
                    .'<p>Le solde est facturé selon les jalons suivants : [jalons et montants].</p>'
                    .'<p>Les factures sont payables dans les [30] jours suivant leur date d\'émission.</p>',
                'hint'     => 'Un acompte de 30 à 50 % est courant.',
            ],
            [
                'key'      => 'late_payment',
                'category' => 'essentials',
                'title'    => 'Retard de paiement',
                'body'     => '<p>Toute somme impayée à son échéance porte intérêt au taux annuel de [12] % (soit [1] % par mois), à compter de la date d\'échéance.</p>'
                    .'<p>Si un paiement demeure impayé plus de [15] jours après son échéance, le Prestataire peut, après un avis écrit, suspendre les travaux jusqu\'au paiement complet des sommes dues. Les échéances sont alors reportées d\'autant.</p>',
                'hint'     => 'Écrivez le taux annuel : un taux mensuel sans équivalent annuel peut être ramené à 5 % par an.',
            ],
            [
                'key'      => 'acceptance',
                'category' => 'essentials',
                'title'    => 'Acceptation des livrables',
                'body'     => '<p>Le Client dispose de [10] jours ouvrables suivant la remise d\'un livrable pour l\'accepter ou pour signaler par écrit toute non-conformité à la portée convenue.</p>'
                    .'<p>À défaut de commentaire écrit dans ce délai, ou dès sa mise en production ou son utilisation par le Client, le livrable est réputé accepté.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'intellectual_property',
                'category' => 'essentials',
                'title'    => 'Propriété intellectuelle',
                'body'     => '<p>Sur paiement complet des sommes dues, le Prestataire cède au Client les droits d\'auteur sur les livrables créés spécifiquement dans le cadre du présent contrat. Jusqu\'à ce paiement, le Client bénéficie d\'une licence non exclusive d\'utilisation des livrables.</p>'
                    .'<p>Sont exclus de cette cession et demeurent la propriété du Prestataire ou de leurs titulaires : le code, les outils, les bibliothèques et les méthodes préexistants ou développés indépendamment du présent contrat, ainsi que les composants à code source ouvert, qui restent soumis à leurs licences respectives. Le Prestataire accorde au Client une licence non exclusive, perpétuelle et non transférable d\'utiliser les éléments préexistants intégrés aux livrables, aux seules fins de l\'exploitation de ceux-ci.</p>'
                    .'<p>Le Prestataire peut mentionner le projet dans son portfolio, sauf avis contraire écrit du Client.</p>',
                'hint'     => 'Sans cession écrite et signée, vous gardez le droit d\'auteur. Cession au paiement complet seulement, en excluant votre code préexistant.',
            ],
            [
                'key'      => 'termination',
                'category' => 'essentials',
                'title'    => 'Résiliation',
                'body'     => '<p>Le Client peut résilier le contrat en tout temps, conformément à l\'article 2125 du Code civil du Québec, moyennant un préavis écrit de [15] jours. Le Prestataire peut le résilier pour un motif sérieux, conformément à l\'article 2126 du Code civil du Québec, moyennant le même préavis.</p>'
                    .'<p>En cas de résiliation, le Client paie les services rendus jusqu\'à la date de prise d\'effet, les frais engagés ainsi que des frais d\'annulation de [10] % du solde du prix convenu. L\'acompte versé est imputé sur ces sommes.</p>',
                'hint'     => 'Le client peut résilier sans motif (art. 2125 C.c.Q.), vous seulement pour un motif sérieux (art. 2126) : prévoyez préavis, paiement du travail fait et frais d\'annulation.',
            ],

            // --- Pour limiter les risques ---
            [
                'key'      => 'liability',
                'category' => 'risks',
                'title'    => 'Limitation de responsabilité',
                'body'     => '<p>La responsabilité totale du Prestataire découlant du présent contrat est limitée au montant des honoraires effectivement versés par le Client en vertu de celui-ci.</p>'
                    .'<p>Le Prestataire n\'est pas responsable des dommages indirects, notamment la perte de profits, de revenus, de données ou d\'occasions d\'affaires.</p>'
                    .'<p>Ces limitations ne s\'appliquent ni en cas de faute intentionnelle ou lourde, ni au préjudice corporel ou moral (article 1474 du Code civil du Québec).</p>',
                'hint'     => 'Le plafond ne peut couvrir ni la faute lourde ou intentionnelle, ni le préjudice corporel ou moral.',
            ],
            [
                'key'      => 'warranty',
                'category' => 'risks',
                'title'    => 'Garantie',
                'body'     => '<p>Le Prestataire corrige sans frais les anomalies signalées par écrit dans les [30] jours suivant l\'acceptation d\'un livrable, lorsqu\'elles constituent un écart par rapport à la portée convenue.</p>'
                    .'<p>Passé ce délai, ou pour toute anomalie résultant d\'une modification apportée par un tiers ou d\'un usage non prévu, les interventions sont facturées au taux en vigueur ou dans le cadre d\'une entente de maintenance.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'confidentiality',
                'category' => 'risks',
                'title'    => 'Confidentialité',
                'body'     => '<p>Chaque partie garde confidentielles les informations non publiques de l\'autre partie dont elle prend connaissance dans le cadre du contrat. Elle ne les utilise qu\'aux fins de celui-ci et ne les communique qu\'aux personnes qui ont besoin de les connaître.</p>'
                    .'<p>Cette obligation ne vise pas les informations publiques, déjà connues de la partie qui les reçoit ou obtenues légitimement d\'un tiers. Elle demeure en vigueur [2] ans après la fin du contrat.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'personal_information',
                'category' => 'risks',
                'title'    => 'Protection des renseignements personnels',
                'body'     => '<p>Si le Prestataire a accès à des renseignements personnels détenus par le Client, notamment en environnement de production, il s\'engage à :</p>'
                    .'<ul><li>ne les utiliser qu\'aux fins de l\'exécution des services et selon les instructions du Client ;</li>'
                    .'<li>prendre des mesures de sécurité raisonnables pour les protéger ;</li>'
                    .'<li>aviser le Client sans délai de tout incident de confidentialité ;</li>'
                    .'<li>les détruire ou les remettre au Client à la fin du contrat.</li></ul>'
                    .'<p>Les parties se conforment à la Loi sur la protection des renseignements personnels dans le secteur privé (Québec).</p>',
                'hint'     => 'Surtout si vous accédez à la production (Loi 25).',
            ],
            [
                'key'      => 'disputes',
                'category' => 'risks',
                'title'    => 'Règlement des différends et droit applicable',
                'body'     => '<p>Le présent contrat est régi par les lois applicables au Québec.</p>'
                    .'<p>En cas de différend, les parties tentent d\'abord de le régler de bonne foi par la négociation puis, à défaut d\'entente dans les [30] jours, par la médiation. Si le différend n\'est pas réglé, il est soumis aux tribunaux compétents du district judiciaire de [Montréal].</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'evidence',
                'category' => 'risks',
                'title'    => 'Preuve et communications',
                'body'     => '<p>Les avis, approbations et acceptations prévus au contrat peuvent être transmis par courriel aux adresses indiquées au présent contrat. Un courriel ainsi transmis a la même valeur qu\'un écrit signé.</p>'
                    .'<p>Le contrat peut être signé électroniquement et en plusieurs exemplaires, qui forment ensemble un seul et même document.</p>',
                'hint'     => 'Rend valides les approbations par courriel (changements, acceptations).',
            ],
            [
                'key'      => 'priority',
                'category' => 'risks',
                'title'    => 'Ordre de priorité des documents',
                'body'     => '<p>En cas de contradiction entre les documents contractuels, l\'ordre de priorité est le suivant : le présent contrat, puis la soumission ou le devis accepté, puis les autres annexes.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'non_solicitation',
                'category' => 'risks',
                'title'    => 'Non-sollicitation',
                'body'     => '<p>Pendant la durée du contrat et [12] mois après sa fin, le Prestataire s\'engage à ne pas solliciter directement les clients du Client qui lui ont été présentés dans le cadre du contrat, afin de leur offrir des services semblables.</p>'
                    .'<p>Cette clause ne restreint pas autrement la liberté du Prestataire d\'exercer ses activités.</p>',
                'hint'     => 'Alternative raisonnable à une non-concurrence large, souvent demandée par les agences.',
            ],

            // --- Dispositions générales ---
            [
                'key'      => 'entire_agreement',
                'category' => 'general',
                'title'    => 'Intégralité de l\'entente',
                'body'     => '<p>Le présent contrat, incluant ses annexes, constitue l\'entente complète entre les parties quant à son objet. Il remplace toute discussion, promesse, déclaration ou entente antérieure, verbale ou écrite, qui n\'y est pas expressément reproduite.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'amendments',
                'category' => 'general',
                'title'    => 'Modifications',
                'body'     => '<p>Toute modification au contrat, y compris à la portée, au prix ou aux échéances, doit être acceptée par écrit par les deux parties pour prendre effet. Un échange de courriels dans lequel chaque partie confirme clairement son accord suffit.</p>',
                'hint'     => null,
            ],
        ];
    }

    public static function find(string $key): ?array
    {
        return collect(self::all())->firstWhere('key', $key);
    }

    /**
     * Points à vérifier quand c'est le Client qui propose son propre contrat (aide affichée dans l'éditeur).
     *
     * @return list<array{title: string, text: string}>
     */
    public static function watchList(): array
    {
        return [
            ['title' => 'Paiement conditionnel', 'text' => 'Paiement conditionnel à celui du client final, fréquent en sous-traitance d\'agence.'],
            ['title' => 'Non-concurrence large', 'text' => 'Une non-sollicitation limitée aux clients présentés est plus raisonnable.'],
            ['title' => 'Cession de tout le code', 'text' => 'Cession de tout votre code, y compris préexistant, ou dès sa création.'],
            ['title' => 'Risques déséquilibrés', 'text' => 'Indemnisation illimitée, ou résiliation sans paiement du travail en cours.'],
        ];
    }
}
