# Plan de travail — Gestion multilingue

> Statut : **phases 1 à 3 implémentées** (2026-12-23) — phases 4 et 5 à venir

## Objectif

Rendre l'application multilingue, avec une **liste de langues configurable dans le backoffice** (admin).
Au démarrage, une seule langue active : **`fr_CA`**. Ajouter une langue plus tard doit se faire sans refonte : configuration dans le backoffice, puis traduction de l'interface et des contenus.

Principe : tant qu'une seule langue est active, **rien ne change pour les visiteurs** (pas de sélecteur, pas de préfixe d'URL). Les briques sont posées pour activer une 2ᵉ langue sans nouveau chantier.

Conventions du projet respectées : solutions **natives Laravel / Vue**, sans nouvelle dépendance (pas de `vue-i18n`, `spatie/laravel-translatable` ni `mcamara/laravel-localization`).

---

## 1. État des lieux

| Élément | Constat |
|---|---|
| Table `languages` | Existe (`code` string(5) unique, `name`) avec `fr` et `en`. Sert uniquement à `customers.communication_language` (relances FR/EN). |
| Validation client | `communication_language` validé par `in:fr,en`, en dur dans `CustomerController`. |
| Emails clients | Gabarits dupliqués par langue (`bill_reminder_fr` / `_en`, `bill_balance_fr` / `_en`), choisis avec des `=== 'en'` en dur. |
| Locale Laravel | `APP_LOCALE=en` → `<html lang="en">` alors que le site est en français (SEO, accessibilité) ; **messages de validation en anglais** (ex. « The communication language field is required »). Aucun dossier `lang/`. |
| Interface | Textes français en dur dans 136 composants Vue, 19 vues Blade, 11 mailables, 114 messages flash dans les contrôleurs. |
| Formats | 22 occurrences de `fr-CA` / `fr_CA` / `'fr'` en dur (dates, nombres). Extension PHP `intl` disponible. |
| Contenus en base | Textes mono-langue : `pages` (Hero, SEO), `educations`, `work_experiences`, `skills`, `hobbies`, `landing_contents`, `legal_pages`, `service_offers`, réglages `users.services_*`, profils freelances (`headline`, `bio`, `profile_*`). |
| Documents | Facture PDF (`pdf/bill.blade.php`) et CV PDF en français. |

---

## 2. Concepts

Trois usages distincts d'une langue, à ne pas confondre :

1. **Langue d'interface** : textes de l'application (boutons, libellés, emails système, validation). Traductions dans des **fichiers versionnés** (`lang/fr_CA.json`, `lang/fr_CA/validation.php`).
2. **Langue de contenu** : textes saisis dans le backoffice (portfolio, landing, pages légales, offres). Traductions **en base**, une valeur par langue active.
3. **Langue de communication d'un client** : langue des emails envoyés au client (factures, relances, solde). Choisie sur la fiche client.

Les trois s'appuient sur **un seul registre** : la table `languages`.

### Format des codes
- Stockage et Laravel : `fr_CA` (`app()->setLocale('fr_CA')`, `lang/fr_CA.json`).
- HTML / JS : `fr-CA` (`<html lang>`, `Intl.DateTimeFormat`, `toLocaleDateString`), dérivé par `str_replace('_', '-')`.
- URL (si plusieurs langues) : segment court configurable par langue (`fr`, `en`).

---

## 3. Registre des langues (backoffice admin)

### 3a. Migration `rework_languages_table`
Faire évoluer la table existante (pas de nouvelle table) :

```
code              string(10) unique     fr_CA, en_CA…        (élargi de 5 à 10)
name              string                Français (Canada)    (nom affiché dans le backoffice)
native_name       string                Français             (nom affiché dans le sélecteur public)
url_prefix        string(10) unique     fr, en
is_active         boolean               langue proposée pour l'interface et les contenus
is_default        boolean               une seule ; langue de repli
for_communication boolean               proposée comme langue de communication des clients
order             unsigned int
```

**Reprise des données** :
- `fr` → `fr_CA` (`is_active`, `is_default`, `for_communication`).
- `en` → `en_CA` : `is_active = false` (pas encore d'interface en anglais), `for_communication = true` pour **ne pas casser les relances en anglais** déjà configurées. → **décision D1**.
- `customers.communication_language` : `fr` → `fr_CA`, `en` → `en_CA` ; colonne élargie à 10 caractères, défaut `fr_CA`.

### 3b. Modèle et service
- `Language` : `$fillable`, casts, scopes `active()`, `forCommunication()`, `ordered()`.
- `App\Services\Locales` (singleton, mis en cache, cache vidé à chaque modification du registre) :
  - `active()`, `default()`, `codes()`, `forCommunication()` ;
  - `isSupported($code)`, `fromUrlPrefix($prefix)` ;
  - `htmlLang($code)` (`fr_CA` → `fr-CA`).
- `config/app.php` : `locale` / `fallback_locale` = `fr_CA` (`.env` et `.env.example`), qui ne sert plus que de dernier recours si la table est vide.

### 3c. Backoffice `Admin › Langues`
Routes `admin/languages` (middleware `['auth', 'admin']`, comme les autres écrans admin) :
- liste triable (glisser-déposer), badges Active / Par défaut / Communication ;
- formulaire : code (validé par une regex `^[a-z]{2}(_[A-Z]{2})?$`, non modifiable après création), nom, nom natif, préfixe d'URL ;
- règles de gestion :
  - **une et une seule langue par défaut**, toujours active ;
  - impossible de désactiver ou supprimer la langue par défaut ;
  - impossible de supprimer une langue utilisée par des clients (on peut la désactiver) ;
  - **activer une langue exige un fichier `lang/{code}.json`** : sinon l'interface resterait dans la langue par défaut. L'écran affiche le **taux de couverture** des traductions (clés présentes / clés de `fr_CA.json`) à titre indicatif ; les clés manquantes retombent sur `fr_CA` (**D2**).
- entrée « Langues » dans le groupe **Admin** de la barre latérale.

Les langues sont un **réglage de plateforme** (admin), pas par abonné.

---

## 4. Résolution de la langue courante

Middleware `SetLocale` (groupe `web`), avant `HandleInertiaRequests` :

| Contexte | Source (par priorité) |
|---|---|
| Pages publiques (portfolio, landing, profils, pages légales, pricing) | 1. préfixe d'URL (si plusieurs langues actives) · 2. cookie `locale` · 3. `Accept-Language` parmi les langues actives · 4. langue par défaut |
| Backoffice (connecté) | 1. `users.locale` · 2. langue par défaut |
| Emails à un client | `customers.communication_language` |
| Emails à un utilisateur | `users.locale` |
| Commandes Artisan / files d'attente | locale explicite par destinataire (`Mail::to()->locale()`, `Mailable::locale()`) |

- Nouvelle colonne `users.locale` (nullable → langue par défaut), choisie dans `Paramètres › Profil` (sélecteur visible seulement si plus d'une langue est active).
- `Carbon::setLocale()` est aligné sur la langue courante.

---

## 5. Traduction de l'interface

### 5a. Backend
- `lang/fr_CA.json` : toutes les chaînes (clé = texte source français, convention JSON de Laravel).
- `lang/fr_CA/validation.php`, `auth.php`, `passwords.php`, `pagination.php` en français. → **corrige dès la phase 1 les messages de validation affichés en anglais**.
- Contrôleurs : `with('success', __('Facture créée avec succès'))`, etc. (114 messages).
- Emails : `__()` dans les vues et les sujets ; **fusion des gabarits dupliqués** (`bill_reminder_fr` + `bill_reminder_en` → `bill_reminder`, rendus avec `->locale($customer->communication_language)`).

### 5b. Frontend (sans dépendance)
- `HandleInertiaRequests` partage :
  - `locale` (`fr_CA`), `htmlLang` (`fr-CA`) ;
  - `locales` : langues actives (code, nom natif, préfixe) ;
  - `translations` : contenu de `lang/{locale}.json`, mis en cache par version de fichier (→ **décision D3** : tout envoyer ou découper public / backoffice).
- Composable `useTrans()` : `t('Texte', { name })` avec remplacement des `:name` (même syntaxe que Laravel), repli sur la clé.
- Le portfolio (`Welcome.vue`, qui charge ses données par `axios` sur `/api/spa/list`) reçoit `locale` et `translations` dans la même réponse.
- Composable `useFormat()` : `formatDate`, `formatMoney` (CAD), `formatNumber` à partir de `htmlLang` → remplace les 22 `fr-CA` en dur.

### 5c. Extraction des chaînes
Travail mécanique mais volumineux, mené **par zone** pour livrer par étapes :
1. Emails + messages flash + validation (backend).
2. Portfolio public + landing + pages légales + pricing + profils freelances.
3. Backoffice CRM (clients, facturation, paiements, offres).
4. Gestionnaire de projets.
5. Paramètres, admin, authentification.

Outil : commande `php artisan lang:check {locale}` qui liste les clés de `fr_CA.json` absentes d'une autre langue, et les appels `__()` / `t()` sans clé (utile pour le taux de couverture du § 3c et en CI).

---

## 6. Traduction des contenus en base

### 6a. Mécanisme
Trait maison `App\Models\Concerns\HasTranslations` (sans dépendance) :
- `protected array $translatable = ['title', 'summary', …]` ;
- colonnes stockées en **JSON** : `{"fr_CA": "…", "en_CA": "…"}` ;
- l'accès `$model->title` renvoie la langue courante, avec repli sur la langue par défaut ;
- `getTranslation($field, $locale)`, `setTranslation($field, $locale, $value)`, `toArray()` localisé pour l'API publique, et `getTranslations($field)` pour le backoffice.

### 6b. Tables concernées

| Table | Champs traduisibles |
|---|---|
| `pages` | `hero_title`, `hero_subtitle`, `hero_description`, `page_seo` (par langue) |
| `educations` | intitulé, établissement, description |
| `work_experiences` | poste, description |
| `skills`, `skill_categories` | libellés |
| `hobbies` | `title`, `description` |
| `service_offers` | `title`, `audience`, `summary`, `deliverables`, `process` |
| `users` | `services_title`, `services_intro` ; profil freelance (`headline`, `bio`, `profile_*`) → **décision D4** |
| `landing_contents` | tous les textes |
| `legal_pages` | titre, contenu |

### 6c. Migrations
Une migration par table : `text` → `json`, avec reprise des données (`"texte"` → `{"fr_CA": "texte"}`), dans une transaction, et un `down()` qui reprend la valeur de la langue par défaut. À tester sur une copie de la base de production avant déploiement.

### 6d. Backoffice
- Composant `TranslatableField.vue` (champ texte, textarea, éditeur riche) : **onglets par langue active**, langue par défaut obligatoire, autres facultatives (repli).
- **Avec une seule langue active, aucun onglet** : les formulaires ne changent pas visuellement.
- Indicateur « traduction manquante » dans les listes quand une langue active n'est pas renseignée.
- Validation : `required` seulement sur la langue par défaut.

### 6e. Cache du portfolio
La clé de cache (`config('app.cache_key')`) devient **par langue** (`{cache_key}:{locale}`) ; `forgetCache()` vide toutes les langues. Le CV PDF est généré par langue.

---

## 7. URL, SEO et sélecteur de langue (activé à partir de 2 langues)

- **Langue par défaut sans préfixe** (`/me`, `/freelancers/{slug}`, `/conditions-utilisation`) — les URL actuelles ne changent pas.
- Autres langues **préfixées** : `/en/me`, `/en/freelancers/{slug}`. Groupe de routes `{locale}` contraint aux préfixes actifs, généré à partir du registre.
- Backoffice et API **sans préfixe** (langue = `users.locale`).
- Balises `<link rel="alternate" hreflang="…">` et `x-default` sur les pages publiques, `<html lang>` dynamique (déjà branché sur `app()->getLocale()`).
- Sélecteur de langue dans `Navigation.vue` (portfolio), le pied de page de la landing et l'en-tête des profils : **masqué s'il n'y a qu'une langue active** ; le choix est mémorisé dans un cookie.
- Slugs (`/freelancers/{slug}`, pages légales) : identiques dans toutes les langues (pas de slug traduit dans un premier temps).

---

## 8. Documents et emails

- **Factures** : nouvelle colonne `bills.locale`, renseignée à la création avec la langue de communication du client. Le PDF est rendu dans cette langue **et ne change jamais ensuite** (une facture émise n'est jamais modifiée). Les factures existantes reçoivent `fr_CA`.
- **Emails clients** (facture, relances, solde) : langue de communication du client (`Mailable::locale()`), gabarits fusionnés (§ 5a).
- **Emails utilisateurs** (bienvenue, essai, vérification, alertes) : `users.locale`.
- **Fiche client** : le sélecteur « Langue de communication » est alimenté par `Locales::forCommunication()` au lieu de `fr` / `en` en dur ; validation `Rule::in(Locales::forCommunication()->codes())`.
- Stripe : `locale` des Payment Links / Checkout aligné sur la langue du client (`fr-CA` → `fr`, `en`), si supporté.

---

## 9. Tests

- Registre : CRUD admin, langue par défaut unique et active, désactivation interdite pour la langue par défaut, suppression interdite si utilisée, activation bloquée sans fichier de traduction, accès refusé aux non-admins.
- `SetLocale` : priorités (préfixe, cookie, `Accept-Language`, `users.locale`, défaut), langue inactive ignorée.
- `HasTranslations` : lecture / écriture, repli, sérialisation, migration de reprise (texte → JSON).
- Interface : messages de validation en français ; `<html lang="fr-CA">`.
- Emails : relance rendue dans la langue du client (fr_CA / en_CA) avec un seul gabarit.
- Factures : `bills.locale` figé à la création.
- Portfolio : cache par langue, contenu localisé avec repli.
- `lang:check` : clés manquantes détectées.
- Non-régression : suite existante verte avec une seule langue (`fr_CA`).

---

## 10. Phasage

| Phase | Contenu | Visible pour l'utilisateur |
|---|---|---|
| **1. Socle** | Registre `languages` (migration + reprise), `Locales`, backoffice Admin › Langues, `SetLocale`, `users.locale`, `APP_LOCALE=fr_CA`, `lang/fr_CA/*.php` (validation…), `<html lang="fr-CA">`, communication client branchée sur le registre | Validation en français, écran Langues, `lang="fr-CA"` |
| **2. Interface — backend** | `lang/fr_CA.json`, flash messages, emails avec `__()`, fusion des gabarits FR/EN, `bills.locale` | Aucun changement (même texte) |
| **3. Interface — frontend** | Partage des traductions, `useTrans`, `useFormat`, extraction par zone (§ 5c), `lang:check` | Aucun changement |
| **4. Contenus** | Trait `HasTranslations`, migrations JSON table par table, `TranslatableField`, cache par langue | Aucun changement tant qu'il n'y a qu'une langue |
| **5. Multi-langue public** | Routes préfixées, hreflang, sélecteur, CV PDF par langue | Seulement quand une 2ᵉ langue est activée |

Chaque phase est livrable seule et la suite de tests doit rester verte. Les phases 2 et 3 peuvent avancer en parallèle de la phase 4.

Estimation indicative : phase 1 ≈ 1-2 j · phase 2 ≈ 1-2 j · phase 3 ≈ 4-6 j (volume d'extraction) · phase 4 ≈ 3-4 j · phase 5 ≈ 2 j.

Déploiement de chaque phase : `php artisan migrate`, `npm run build`, vider le cache. Mettre `APP_LOCALE=fr_CA` et `APP_FALLBACK_LOCALE=fr_CA` dans le `.env` de production (phase 1).

---

## 11. Implémentation des phases 1 à 3 (2026-12-23)

### Phase 1 — Socle
- Migration `2026_12_23_000003_rework_languages_table` : `fr` → `fr_CA` (active, par défaut, communication), `en` → `en_CA` (inactive, communication) ; `customers.communication_language` repris et élargi (défaut `fr_CA`).
- Migration `2026_12_23_000004_add_locale_to_users_and_bills` : `users.locale` (nullable) et `bills.locale` (factures existantes → `fr_CA`).
- `App\Services\Locales` (singleton, cache vidé à chaque modification du registre) ; constante `Locales::SOURCE = 'fr_CA'` : **langue des textes source**, les clés de traduction sont les textes français.
- `App\Http\Middleware\SetLocale` (groupes `web` et `api`) : préfixe `{locale}` → `users.locale` → cookie `locale` (non chiffré) → `Accept-Language` (seulement si plusieurs langues actives) → langue par défaut. Aligne Carbon.
- `Admin › Langues` (`Admin\LanguageController`, pages `admin/Languages.vue` et `admin/LanguageEdit.vue`) : tri par glisser-déposer, couverture affichée, règles du § 3c.
- `lang/fr_CA/{validation,auth,passwords,pagination}.php` ; `APP_LOCALE` / `APP_FALLBACK_LOCALE` = `fr_CA`.
- Fiche client : langues de communication partagées par Inertia (`communicationLanguages`), validation `Rule::in(Locales::communicationCodes())`.
- `User` implémente `HasLocalePreference` : `Mail::to($user)` envoie dans `users.locale`. Choix de la langue dans `Paramètres › Profil` (visible à partir de 2 langues actives).

### Phase 2 — Interface backend
- Messages flash, erreurs de validation personnalisées et sujets d'emails passés dans `__()` / `trans_choice()`.
- Gabarits fusionnés : `email/bill_reminder` et `email/bill_balance` (les variantes `_fr` / `_en` sont supprimées). Tous les emails et le PDF de facture utilisent `__()`.
- `bills.locale` est renseigné à la création (modèle `Bill`, événement `creating`) avec la langue de communication du client. Le PDF et l'email de facture sont rendus dans cette langue. **Conséquence** : les nouvelles factures d'un client en `en_CA` sont en anglais, PDF compris. Les factures existantes restent en français.
- Les notifications admin (contact, support, signalement) partent dans la langue par défaut.
- Les messages de relance personnalisés restent deux champs (`reminder_message_fr` / `_en`) : toute langue `en*` utilise le texte anglais (`User::reminderMessageFor()`). Passage en JSON par langue prévu en phase 4.
- `lang/en_CA.json` contient les textes destinés aux clients : emails de facture, de relance et de solde, et PDF de facture. Les relances en anglais restent donc en anglais (D1).
- Montants des emails formatés selon la langue (`Locales::money()` : « 1 234,56 $ » / « $1,234.56 »).

### Phase 3 — Interface frontend
- `HandleInertiaRequests` partage `locale`, `htmlLang`, `locales` (langues actives) et `translations` (vide pour la langue source).
- `resources/js/composables/useTrans.ts` : `t()`, `tc()` (pluriel « singulier|pluriel »), `transKey()` (marqueur pour les constantes de module) ; `$t`, `$tc` et `$htmlLang` globaux dans les gabarits.
- `resources/js/composables/useFormat.ts` : `formatDate`, `formatDateTime`, `formatMoney`… selon la langue courante.
- Extraction des textes de 107 composants Vue (script d'extraction + reprise manuelle des pluriels, interpolations et gabarits JS). Les textes anglais hérités du kit de démarrage (connexion, paramètres…) sont passés en français.
- `'fr-CA'` en dur remplacé par la langue courante pour l'affichage (les usages techniques, comme le format AAAA-MM-JJ de `DateInput`, sont conservés). Les `'fr-FR'` sont conservés : ce sont des choix de format.
- `php artisan lang:check [locale] [--sync] [--list]` : extrait les clés du code, `--sync` régénère `lang/fr_CA.json` (≈ 990 clés), affiche la couverture de chaque langue.

### Tests
`tests/Feature/Admin/LanguageTest.php` (registre) et `tests/Feature/LocalizationTest.php` (lang="fr-CA", validation en français, priorités de `SetLocale`, langue inactive ignorée, `users.locale`, fiche client, `bills.locale` figé, emails en `en_CA`, repli, `lang:check`). Toute la suite est verte, et un passage dans un Chrome headless de 50 pages ne relève aucune erreur JavaScript introduite par ces changements.

### Reste à faire
- **Phase 4** : contenus en base (trait `HasTranslations`, colonnes JSON, `TranslatableField`, cache du portfolio par langue, profils et offres des abonnés multilingues — D4).
- **Phase 5** : routes préfixées, hreflang, sélecteur de langue public, CV PDF par langue (nom de fichier en cache par langue).
- Traduire `lang/en_CA.json` en entier avant d'activer l'anglais pour l'interface (`php artisan lang:check en_CA --list`).
- Convention à suivre : tout nouveau texte d'interface passe par `__()` (PHP) ou `$t()` / `t()` (Vue), puis `php artisan lang:check --sync`.

## 12. Décisions (validées le 2026-12-23)

- [x] **D1 — Anglais des relances** : `en_CA` est conservée comme langue de **communication** client, inactive pour l'interface. Les relances en anglais existantes continuent de fonctionner.
- [x] **D2 — Activation d'une langue** : pas de seuil bloquant. Une langue peut être activée dès que son fichier `lang/{code}.json` existe ; les clés manquantes **retombent sur le français** (`fr_CA`, langue de repli). Le taux de couverture est affiché à titre indicatif.
- [x] **D3 — Traductions d'interface** : **fichiers versionnés** `lang/*.json`, relus en revue et déployés avec le code.
- [x] **D4 — Profils freelances** : **oui**, les abonnés pourront saisir leur profil et leurs offres en plusieurs langues (phase 4).
- [x] **D5 — Portée** : enchaîner les phases **1, 2 et 3**.
