<?php

namespace App\Support;

/**
 * Clauses d'entente de confidentialité (NDA), droit québécois. Mêmes conventions que ContractClauses :
 * termes « le Prestataire » / « le Client », passages [ … ] à compléter, `hint` jamais imprimé.
 *
 * Modèles fournis à titre indicatif : ils ne remplacent pas l'avis d'un juriste.
 */
class NdaClauses
{
    public const CATEGORIES = [
        'essentials' => 'Les indispensables',
        'options'    => 'Options',
        'general'    => 'Dispositions générales',
    ];

    public const ESSENTIALS = ['purpose', 'definition', 'obligations', 'exclusions', 'compelled_disclosure', 'duration', 'return', 'no_license', 'remedies', 'law'];

    /** @return list<array{key: string, category: string, title: string, body: string, hint: string|null}> */
    public static function all(): array
    {
        return [
            [
                'key'      => 'purpose',
                'category' => 'essentials',
                'title'    => 'Objet',
                'body'     => '<p>Les parties envisagent ou entretiennent une relation d\'affaires concernant [description du projet] (ci-après « le Projet »). Dans ce cadre, chacune peut communiquer à l\'autre des informations confidentielles. La présente entente fixe les conditions de leur protection.</p>',
                'hint'     => 'Entente réciproque par défaut : chaque partie peut être divulgatrice et destinataire.',
            ],
            [
                'key'      => 'definition',
                'category' => 'essentials',
                'title'    => 'Informations confidentielles',
                'body'     => '<p>Sont des informations confidentielles toutes les informations, sous quelque forme que ce soit (écrite, orale, électronique, code source, maquettes, données, accès à des systèmes), communiquées par une partie à l\'autre dans le cadre du Projet, qu\'elles soient ou non identifiées comme confidentielles, dès lors qu\'une personne raisonnable comprendrait leur caractère confidentiel.</p>'
                    .'<p>Elles comprennent notamment les renseignements techniques, commerciaux, financiers, les données de clients et les renseignements personnels.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'obligations',
                'category' => 'essentials',
                'title'    => 'Obligations de la partie destinataire',
                'body'     => '<p>La partie qui reçoit des informations confidentielles s\'engage à :</p>'
                    .'<ul><li>ne les utiliser que pour les besoins du Projet ;</li>'
                    .'<li>ne les communiquer qu\'aux personnes qui ont besoin de les connaître pour le Projet et qui sont tenues à une obligation de confidentialité au moins équivalente ;</li>'
                    .'<li>les protéger avec au moins le même soin que ses propres informations confidentielles, et jamais moins qu\'un soin raisonnable ;</li>'
                    .'<li>aviser sans délai l\'autre partie de toute divulgation ou de tout accès non autorisé dont elle a connaissance.</li></ul>',
                'hint'     => null,
            ],
            [
                'key'      => 'exclusions',
                'category' => 'essentials',
                'title'    => 'Exclusions',
                'body'     => '<p>Ne sont pas visées les informations dont la partie destinataire peut démontrer qu\'elles :</p>'
                    .'<ul><li>étaient publiques au moment de leur communication ou le sont devenues sans faute de sa part ;</li>'
                    .'<li>étaient déjà légitimement en sa possession, sans obligation de confidentialité ;</li>'
                    .'<li>lui ont été transmises légitimement par un tiers non tenu à la confidentialité ;</li>'
                    .'<li>ont été développées de façon indépendante, sans utiliser les informations confidentielles.</li></ul>',
                'hint'     => 'Protège vos savoir-faire et vos outils existants.',
            ],
            [
                'key'      => 'compelled_disclosure',
                'category' => 'essentials',
                'title'    => 'Divulgation exigée par la loi',
                'body'     => '<p>Si la loi, un tribunal ou une autorité exige la divulgation d\'informations confidentielles, la partie destinataire en avise l\'autre partie au préalable lorsque la loi le permet, afin qu\'elle puisse s\'y opposer, et ne divulgue que ce qui est strictement exigé.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'duration',
                'category' => 'essentials',
                'title'    => 'Durée',
                'body'     => '<p>La présente entente prend effet à sa signature. Les obligations de confidentialité demeurent en vigueur pendant [3] ans après la fin du Projet ou de la relation d\'affaires, et sans limite de durée pour les secrets commerciaux et les renseignements personnels.</p>',
                'hint'     => 'Une durée limitée (2 à 5 ans) est plus facile à faire respecter qu\'une obligation perpétuelle, sauf pour les secrets commerciaux.',
            ],
            [
                'key'      => 'return',
                'category' => 'essentials',
                'title'    => 'Restitution et destruction',
                'body'     => '<p>À la fin du Projet ou sur demande écrite, la partie destinataire restitue ou détruit les informations confidentielles et leurs copies, y compris les accès et identifiants, et le confirme par écrit. Elle peut conserver une copie d\'archive lorsque la loi l\'exige, qui demeure soumise à la présente entente.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'no_license',
                'category' => 'essentials',
                'title'    => 'Aucune licence',
                'body'     => '<p>La communication d\'informations confidentielles ne confère aucun droit de propriété intellectuelle ni aucune licence, et n\'oblige aucune partie à conclure un contrat. Les informations sont fournies « telles quelles ».</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'remedies',
                'category' => 'essentials',
                'title'    => 'Recours',
                'body'     => '<p>Toute violation de la présente entente peut causer un préjudice difficile à réparer. La partie lésée peut, en plus des dommages-intérêts, demander une injonction ou toute autre mesure propre à faire cesser la violation.</p>',
                'hint'     => 'Évitez les pénalités forfaitaires démesurées : le tribunal peut les réduire (art. 1623 C.c.Q.).',
            ],
            [
                'key'      => 'law',
                'category' => 'essentials',
                'title'    => 'Droit applicable',
                'body'     => '<p>La présente entente est régie par les lois de la province de Québec. Les tribunaux du district judiciaire de [Montréal] sont compétents pour tout litige qui en découle.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'personal_data',
                'category' => 'options',
                'title'    => 'Renseignements personnels',
                'body'     => '<p>Lorsque des renseignements personnels sont communiqués, la partie destinataire s\'engage à respecter la Loi sur la protection des renseignements personnels dans le secteur privé, à ne les utiliser qu\'aux fins du Projet, à prendre les mesures de sécurité raisonnables et à aviser sans délai l\'autre partie de tout incident de confidentialité.</p>',
                'hint'     => 'Recommandé dès que vous accédez aux données des clients de votre client (Loi 25).',
            ],
            [
                'key'      => 'one_way',
                'category' => 'options',
                'title'    => 'Entente unilatérale',
                'body'     => '<p>Malgré ce qui précède, seules les informations communiquées par le Client au Prestataire sont visées par la présente entente.</p>',
                'hint'     => 'À utiliser quand seul le client communique des informations sensibles.',
            ],
            [
                'key'      => 'non_solicitation',
                'category' => 'options',
                'title'    => 'Non-sollicitation',
                'body'     => '<p>Pendant le Projet et [12] mois après, aucune partie ne sollicite, pour l\'embaucher, un employé de l\'autre partie avec qui elle a été en contact dans le cadre du Projet, sans son accord écrit.</p>',
                'hint'     => 'Gardez-la limitée dans le temps et aux personnes réellement côtoyées.',
            ],
            [
                'key'      => 'entire_agreement',
                'category' => 'general',
                'title'    => 'Intégralité de l\'entente',
                'body'     => '<p>La présente entente constitue l\'entente complète entre les parties quant à son objet. Toute modification doit être faite par écrit et signée par les deux parties.</p>',
                'hint'     => null,
            ],
            [
                'key'      => 'electronic',
                'category' => 'general',
                'title'    => 'Signature électronique',
                'body'     => '<p>Les parties conviennent que la présente entente peut être signée électroniquement et que cette signature a la même valeur qu\'une signature manuscrite.</p>',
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
            ['title' => 'Définition trop large', 'text' => 'Tout ce que vous apprenez, y compris vos propres méthodes : exigez les exclusions usuelles.'],
            ['title' => 'Durée perpétuelle', 'text' => 'Une obligation sans fin pour des informations banales est difficile à respecter.'],
            ['title' => 'Non-concurrence déguisée', 'text' => 'Une interdiction de travailler pour d\'autres clients n\'a pas sa place dans un NDA.'],
            ['title' => 'Pénalités fixes', 'text' => 'Des montants forfaitaires élevés par violation, sans lien avec le préjudice réel.'],
        ];
    }
}
