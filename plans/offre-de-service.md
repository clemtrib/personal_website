# Plan de travail — Section « Offre de service » du portfolio

> Statut : **implémenté** sur la branche `saas` (2026-12-23), non commité.
>
> Décisions retenues : titre **paramétrable** · section **après le Hero** · prix = **TJM** (pas de prix par offre) · offres suggérées modifiables · **TJM éditable** (`config('site.tjm')` en valeur par défaut) · offres **ouvertes aux abonnés** sur leur profil public.

## Objectif

Le portfolio (`/me` en production, `/` sans Stripe) présente aujourd'hui un **CV** : Hero, Formation, Compétences, Expériences, Loisirs, TJM, Contact, Rendez-vous.
Il répond à « qui est Clément ? » mais pas à « que peut-il faire pour moi, et comment travailler avec lui ? ».

Ajouter une section **« Services »** qui :
- présente **2 à 3 offres** formulées selon le besoin du client (pas selon les technologies) ;
- pour chaque offre : à qui elle s'adresse, ce qui est livré, le déroulement, une indication de prix ;
- mène à l'action : **réserver un appel** (Google Meet) ou **écrire** via le formulaire de contact ;
- est **éditable depuis le backoffice**, comme Formation, Expériences ou Loisirs.

Inclus : profils publics des freelances du SaaS (`/freelancers/{slug}`) — voir § 10.

---

## 1. Migration

**`create_service_offers_table`**

```
id
user_id            FK users, cascade
title              string(255)        ex. « Application web sur mesure »
audience           string(255) null   « Pour qui » — ex. « PME, startups, organismes »
summary            text               accroche (2-3 phrases)
deliverables       json null          liste de livrables (tableau de chaînes)
process            string(255) null   déroulement / durée — ex. « Atelier de cadrage, sprints de 2 semaines »
price_label        string(100) null   ex. « À partir de 3 500 $ », « Sur devis », « Au TJM »
cta_label          string(50)  null   défaut côté front : « Réserver un appel »
icon               string(50)  null   nom d'icône lucide (liste fermée côté formulaire)
is_featured        boolean default false   offre mise en avant (une seule recommandée)
is_visible         boolean default true    brouillon / publiée
order              unsigned int default 0
timestamps
```

> Nom `ServiceOffer` / `service_offers` plutôt que `Service`, pour éviter la confusion avec `App\Services`.

---

## 2. Modèle

**`App\Models\ServiceOffer`** — `$fillable`, casts (`deliverables` → `array`, booléens), scope `visible()`, tri par `order`.

---

## 3. Backoffice (admin)

Calqué sur `HobbyController` / `routes/hobbies.php`.

**`routes/service-offers.php`** — préfixe `dashboard/service-offers`, middleware `['auth', 'verified', 'admin']`, inclus dans `routes/web.php` :

| Méthode | URI | Action |
|---|---|---|
| GET | `/list` | `index` |
| GET | `/create` | formulaire |
| POST | `/create` | `store` |
| GET | `/{offer}/edit` | `edit` |
| PUT | `/{offer}` | `update` |
| DELETE | `/{offer}` | `destroy` |
| POST | `/reorder` | `reorder` |
| PATCH | `/{offer}/toggle-visibility` | `toggleVisibility` |

**`ServiceOfferController`**
- Scopé par `user_id` ; `abort_if($offer->user_id !== auth()->id(), 403)` sur les mutations.
- Validation : `title` requis, `summary` requis (max ~600), `deliverables` tableau de 0 à 6 chaînes (max 120), `icon` dans une liste fermée, `price_label` / `cta_label` / `audience` / `process` optionnels.
- `is_featured` : passer une offre en vedette retire le drapeau des autres.
- `forgetCacheIfAdmin()` après chaque mutation (le contenu du portfolio est en cache 12 h).

**Vue**
- Pages `ServiceOffers.vue`, `ServiceOffersForm.vue` ; composants `ServiceOffersList.vue` (glisser-déposer pour l'ordre, comme Loisirs ; badge Brouillon / Publiée / En vedette) et `ServiceOffersForm.vue` (liste de livrables avec ajout / suppression de lignes, sélecteur d'icône).
- `AppSidebar.vue` : entrée « Offres de service » dans le groupe admin, après « Expériences ».

---

## 4. Portfolio public

**`SPAController::getContent()`** — ajouter :
```php
'services' => ServiceOffer::where('user_id', $adminId)->visible()->orderBy('order')->get(),
```

**`resources/js/components/front/ServicesSection.vue`** (`id="services"`)
- Titre « Services » (ou « Comment je peux vous aider », selon le ton voulu) + sous-titre court.
- Grille de 1 à 3 cartes (responsive) : icône, titre, « Pour qui », accroche, livrables (puces), déroulement, prix, bouton.
- Carte `is_featured` mise en valeur (bordure verte, badge « Le plus demandé »).
- Bouton : défile vers `#meets` s'il y a des créneaux disponibles, sinon vers `#contact`, et **pré-remplit le message** du formulaire de contact avec « Offre : {titre} » (état partagé léger ou événement, sans nouvelle dépendance).
- Même charte que les autres sections (`bg-[#0a192f]`, accent `green-400`, `data-aos`).

**`Welcome.vue`** — insérer `<ServicesSection v-if="services.length" …/>` **juste après `HeroSection`** (recommandé : le visiteur voit l'offre avant le parcours). Alternative : avant `TJMSection`, pour que le TJM se lise comme le prix des offres.

**`Navigation.vue`** — lien « Services » (desktop + mobile), affiché seulement s'il y a des offres.

**CV PDF** (`CvPdfService`) — **ne pas inclure** les offres : le CV reste un CV.

**SEO (optionnel)** — données structurées JSON-LD `Service` / `OfferCatalog` dans la vue Blade du portfolio.

---

## 5. Contenu — proposition de départ (à ajuster)

| # | Offre | Pour qui | Livrables | Prix |
|---|---|---|---|---|
| 1 | **Application web sur mesure** *(en vedette)* | PME, startups, organismes qui ont un besoin métier précis | Cadrage et maquettes, application Laravel / Vue, mise en production, documentation | À partir de … $ / sur devis |
| 2 | **Reprise et évolution d'une application existante** | Équipes dont l'application est difficile à faire évoluer ou sans développeur attitré | Audit de départ, corrections, nouvelles fonctionnalités, mises à jour Laravel / PHP | Au TJM |
| 3 | **Audit et accompagnement technique** | Dirigeants ou équipes qui veulent un regard extérieur | Rapport (sécurité, performance, architecture), plan d'action priorisé, séance de restitution | Forfait |

Preuves à rattacher : le SaaS de gestion freelance (facturation, paiements Stripe, relances, projets) illustre l'offre 1 ; expériences pertinentes de la section Expériences pour les offres 2 et 3.

---

## 6. Tests

- `ServiceOfferTest` : CRUD par l'admin, réordonnancement, bascule de visibilité, une seule offre en vedette, validation (livrables, icône).
- Accès : un utilisateur non admin reçoit 403 ; un admin ne peut pas modifier l'offre d'un autre utilisateur.
- `GET /api/spa/...` (contenu du portfolio) : ne renvoie que les offres visibles, dans l'ordre ; cache vidé après modification.

---

## 7. Ordre d'exécution

| Étape | Tâche |
|---|---|
| 1 | Migration + modèle `ServiceOffer` |
| 2 | Contrôleur, routes, validation + tests backend |
| 3 | Backoffice Vue (liste, formulaire, entrée de menu) |
| 4 | `getContent()` + `ServicesSection.vue` + `Welcome.vue` + `Navigation.vue` |
| 5 | Bouton d'appel à l'action → rendez-vous / contact pré-rempli |
| 6 | Saisie du contenu réel en production via le backoffice |
| 7 | (Optionnel) JSON-LD |

Déploiement : `php artisan migrate`, `npm run build`, vider le cache du portfolio.

---

## 8. Décisions (prises le 2026-12-23)

- [x] Titre de la section : **paramétrable** (`users.services_title`, défaut « Services ») + introduction optionnelle (`users.services_intro`).
- [x] Position : **après le Hero**.
- [x] Prix : **TJM actuel** — pas de `price_label` ni de `cta_label` par offre ; une ligne sous les cartes renvoie au TJM.
- [x] Contenu : 3 offres suggérées (§ 5), créées pour l'admin par la migration `seed_admin_service_offers`, et disponibles pour tous via le bouton « Ajouter les offres suggérées ».
- [x] TJM éditable : `users.daily_rate` ; portfolio = `daily_rate` de l'admin, sinon `config('site.tjm')`.
- [x] Offres ouvertes aux abonnés : affichées sur `/freelancers/{slug}` avec leur TJM.

## 9. Implémentation réalisée (écarts avec le plan initial)

- **Schéma** : `price_label` et `cta_label` retirés (prix = TJM, bouton fixe). Ajout sur `users` de `services_title`, `services_intro`, `daily_rate`.
- **Accès** : middleware `['auth', 'verified', 'subscribed', 'onboarded']` (l'admin passe ces contrôles) au lieu de `admin`.
- **Routes** (`routes/service-offers.php`) : en plus du CRUD, `PATCH /settings` (titre, intro, TJM) et `POST /suggestions`.
- **Backoffice** : une seule page `ServiceOffers.vue` (paramètres + liste triable + état vide avec suggestions) et `ServiceOffersForm.vue`. Entrée « Offres de service » dans le groupe **CRM** de la barre latérale (visible par tous les abonnés).
- **Portfolio** : `ServicesSection.vue` ; bouton « En discuter » → pré-remplit le formulaire de contact (`useContactPrefill`, sans dépendance) ; « Réserver un appel » → `#meets` s'il y a des créneaux. Lien dans `Navigation.vue` avec le titre paramétré.
- **Profil freelance** : section des offres dans `Freelancers/Show.vue`, bouton « En discuter » → `mailto:` pré-rempli (ou site web) ; TJM affiché sous le taux horaire.
- **Partagé** : `resources/js/lib/serviceOffers.ts` (type + correspondance des icônes avec `ServiceOffer::ICONS`).
- **Tests** : `tests/Feature/ServiceOfferTest.php` (12 tests : CRUD, validation, vedette unique, suggestions, paramètres/TJM, isolation, API du portfolio, profil public).

Déploiement : `php artisan migrate` (crée la table et les offres de l'admin), `npm run build`, puis vider le cache du portfolio (`/dashboard/clear-cache`).

## 10. Pistes ultérieures

- [x] ~~Offres sur les profils publics des freelances~~ — fait.
- [x] ~~TJM éditable~~ — fait (`users.daily_rate`).
- [ ] Mettre en avant les offres dans l'annuaire `/freelancers` (ex. titre de l'offre vedette sur la carte du freelance).
- [ ] JSON-LD `Service` / `OfferCatalog` sur le portfolio et les profils publics.
- [ ] `vue-tsc` ne fonctionne pas dans le projet (erreur de configuration `vue/tsx`) : aucune vérification de types côté front.
