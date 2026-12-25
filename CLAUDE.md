# CLAUDE.md

Contexte du projet pour Claude Code. Ce fichier décrit l'application, sa stack et les conventions à respecter.

## Vue d'ensemble

Application web multi-tenant combinant :
- Un **site vitrine** (SPA publique) présentant le parcours de Clément Tribouillard.
- Un **SaaS de gestion freelance** — facturation, clients, projets, tâches — accessible sur abonnement Stripe.

Version en ligne : https://clementtribouillard.com

## Stack technique

- **Backend** : Laravel (PHP) + Laravel Cashier (Stripe)
- **Frontend** : SPA — Vue.js + Vite + Inertia.js
- **Build** : npm / Vite
- **Dépendances** : Composer (PHP), npm (JS)
- **PDF** : génération de CV et de factures (barryvdh/laravel-dompdf)
- **Paiements** : Stripe — abonnements (Cashier) + Payment Links (paiement de factures)
- **Intégrations externes** : Google Meet (génération automatique d'invitations lors de la prise de rendez-vous)
- **Cartographie** : carte du répertoire `/freelancers` avec Leaflet (seule dépendance JS ajoutée pour cela, chargée à la demande) et fonds OpenStreetMap ; géocodage des villes via Nominatim (`App\Services\Geocoder`, résultats en cache, 1 requête/s max). Positions arrondies à ~1 km, affichées seulement si le freelance coche « Apparaître sur la carte »
- **Déploiement** : GitHub Actions (`.github/workflows/deploy.yml`) pour les serveurs sans accès SSH

## Architecture fonctionnelle

### Frontoffice (public)
- Présentation du profil (sections éditables : Hero, Services, Formation, Compétences, Expériences, Loisirs, TJM)
- Formulaire de contact
- Prise de rendez-vous avec génération d'un lien Google Meet
- Génération du CV au format PDF

### Abonnement (auth + non-abonné)
- Page de tarification `/subscription/pricing` : plans Starter mensuel (9 $/mois) et annuel (90 $/an)
- Checkout Stripe (`/subscription/checkout`)
- Page de succès post-souscription
- Portail de gestion de l'abonnement (Stripe Billing Portal)

### Backoffice (auth + abonné)
Protégé par le middleware `EnsureSubscribed` — redirige vers la page de tarification si pas d'abonnement actif.

- Gestion des clients : créer, modifier, supprimer (scopé par utilisateur)
- Création de factures : export PDF ou envoi par email au client
  - À l'envoi, un **Stripe Payment Link** est automatiquement généré et inclus dans le mail
- Notes de crédit (`credit_notes`, `App\Models\CreditNote::issue`, NC-0001 par utilisateur) : seule façon de corriger une facture envoyée (qui ne s'annule plus) ; lignes et taxes figées, plafond = montant encore créditable ; statut `credited` si tout est crédité, sinon le solde passe par le lien du solde ; PDF (`CreditNotePdfService`) et envoi au client
- Radiations de créance (`CreditNote::writeOff`, `credit_notes.kind` = `write_off`, RAD-0001) : écriture interne sur le reste dû (entente, jugement), taxes au prorata de la facture, PDF interne, jamais envoyée au client (`creditNotes.send` refusé) ; colonne `radiations` dans les exports, « Ajustement convenu » dans le courriel du solde
- Historique d'une facture (`bills.history`, `App\Services\BillHistory`) : émission, paiements, notes de crédit, radiations et relances avec solde courant, PDF ou CSV (`?format=csv`) ; document interne, jamais envoyé
- Exports comptables CSV (`/dashboard/exports`, `App\Services\AccountingExports`) sur une période : factures, paiements reçus (date d'encaissement), récapitulatif TPS/TVQ mensuel (date de facture), clients ; UTF-8 avec BOM via `App\Support\Csv` ; liens annuels du tableau de bord conservés
- Contrats de service (`/dashboard/contracts`) : document prérempli (prestataire depuis Paramètres › Facturation, client depuis sa fiche, NEQ inclus) et clauses glissées depuis une bibliothèque (vuedraggable)
  - Clauses génériques versionnées dans `App\Support\ContractClauses` (droit québécois) ; clauses personnelles dans `contract_clauses` (scopées)
  - Le texte des clauses est copié dans le contrat et nettoyé (`App\Support\HtmlSanitizer`) ; un contrat finalisé n'est plus modifiable (dupliquer pour une nouvelle version) ; export PDF (dompdf)
  - Signature électronique des contrats, NDA, avenants et soumissions (`App\Services\ContractSigning`, LCCJTI) : PDF original figé + SHA-256 au premier envoi ; lien public `/sign/{token}` (jeton haché, 30 jours) ; identité du client par code à 6 chiffres envoyé par courriel ; nom + consentement + tracé facultatif (canvas natif) ; le prestataire signe depuis son espace ; PDF signé avec certificat (IP, navigateur, dates, empreintes) envoyé aux deux parties ; statut `signed`, ni modifiable ni supprimable. Tables `contract_signatures`, `document_sends` (historique des envois)
- Mises en demeure (`/dashboard/demand-letters`) : même moteur que les contrats (table `contracts`, colonne `type` = `demand_letter`, numérotation MD-0001 séparée)
  - Factures visées = factures envoyées, non annulées, non payées du client, paiements partiels déduits (`Contract::unpaidBillsFor`) ; montants relus en base à chaque enregistrement et figés à la finalisation
  - Paragraphes dans `App\Support\DemandLetterClauses` ; variables `{{montant_du}}`, `{{date_limite}}`, `{{delai}}`, `{{nombre_factures}}` ; bloc glissable « Tableau des factures impayées » ; mention « Sous toutes réserves » et mode d'envoi dans `meta`
  - Front partagé : `components/legal/*` (ClauseLibrary, DocumentClauses, DocumentToolbar), `composables/useLegalDocumentForm.ts`, `lib/legalDocuments.ts`
  - Bouton « Mise en demeure » sur les factures en retard (`demand-letters.fromBill`) : rouvre le brouillon du client ou crée la lettre préremplie
- Autres types sur le même moteur (`Contract::TYPES`, route déduite du nom) : ententes de confidentialité `/dashboard/ndas` (NDA-0001, `NdaClauses`), avenants `/dashboard/amendments` (AV-0001, `AmendmentClauses`, cite un contrat finalisé via `related_contract_id`), soumissions `/dashboard/quotes` (SO-0001, `QuoteClauses`, lignes chiffrées dans `meta.lines`, taxes comme les factures, conversion en facture via le formulaire prérempli `bills.create?quote=`)
- Envoi par courriel de tout document finalisé (`{type}.send`, PDF joint, cc) ; historique dans `document_sends`
- Liens : factures ↔ contrat/soumission (pivot `contract_bill`, la facture n'est pas modifiée, badge dans la liste des factures) ; une mise en demeure cite un contrat (`related_contract_id`, variables `{{contrat}}`, `{{date_contrat}}`)
- Gestionnaire de projets et tâches ; numéro de contrat d'un projet en saisie libre ou repris d'un contrat de l'application (`task_projects.contract_id`, facultatif, retiré si le contrat est supprimé)
- Offres de service : titre de section, introduction et TJM paramétrables ; affichées sur le portfolio (admin) et sur le profil public `/freelancers/{slug}` (abonnés)
- Page publique : choix du template (`users.portfolio_template` : classic, column, mosaic — `resources/js/lib/portfolioTemplates.ts`), appliqué au portfolio `/me` et aux profils freelances ; couleurs alternées selon les blocs affichés
- Tableau de bord :
  - Sommes facturées par année (3 dernières années)
  - Sommes facturées par mois (13 derniers mois)

### Paiement de factures (public)
- Page de confirmation `/pay/{hash}/confirm` accessible par le client après paiement Stripe
- Webhook `POST /api/stripe/webhook` : marque la facture comme payée à la réception de `checkout.session.completed`

## Sécurité et données des comptes

- Clés Stripe des utilisateurs chiffrées (cast `encrypted`, dépend de `APP_KEY`).
- Abonnement : le client envoie `plan=monthly|annual`, le prix Stripe est déduit côté serveur (`SubscriptionController::planPrices`).
- Webhooks de déploiement `/deploy/*` : POST, jeton dans l'en-tête `X-Deploy-Token` (`hash_equals`), limités en débit.
- Numéro de facture propre à chaque utilisateur (`bills.number`, unique par `user_id`), attribué sous verrou par `Bill::reserveNumber` (préfixe `users.invoice_prefix`, compteur `users.invoice_next_number`) ; afficher `$bill->displayNumber()`, jamais l'`id`.
- Export complet du compte (`App\Services\AccountExporter`, ZIP) ; suppression douce (`User::closeAccount`, identifiants effacés), pièces conservées `User::RETENTION_YEARS` ans puis purgées par `accounts:purge-deleted` (planifiée).
- Abonnement : `User::subscriptionAccess()` — `past_due` garde l'accès (bandeau + courriel sur `invoice.payment_failed`) ; abonnement suspendu/terminé ou essai expiré = lecture seule (requêtes GET sûres uniquement, `EnsureSubscribed`).
- Sauvegardes : `backup:run` (`App\Services\BackupService`, export SQL PHP + storage/app, ZIP AES-256 avec `BACKUP_PASSWORD`), quotidienne et avant toute migration du webhook de déploiement.
- Double authentification TOTP native (`App\Support\Totp`, `TwoFactorChallengeController`, `Settings\TwoFactorController`) ; obligatoire pour l'administration (`EnsureAdmin`).
- Cookies : uniquement nécessaires, donc simple avis d'information (`components/CookieNotice.vue`, monté dans `app.ts`), sans consentement ; Sentry sans rejeu de session ; mention reCAPTCHA sous les formulaires protégés (`RecaptchaNotice.vue`). Tout ajout d'outil de mesure d'audience ou de traceur exige un vrai consentement désactivé par défaut (Loi 25).

## Multi-tenancy

Toutes les données métier (clients, factures, projets) sont scopées par `user_id`. Chaque utilisateur ne voit et ne peut modifier que ses propres données. Les contrôleurs utilisent `abort_if($model->user_id !== auth()->id(), 403)` pour les mutations.

## Langues (multilingue)

- Registre des langues : table `languages`, géré dans **Admin › Langues** (active, par défaut, langue de communication client). Seule `fr_CA` est active ; `en_CA` sert uniquement de langue de communication (emails et factures clients).
- Service `App\Services\Locales`, middleware `SetLocale` ; langue de l'utilisateur dans `users.locale`, langue d'une facture figée dans `bills.locale`.
- **Les clés de traduction sont les textes français** (langue source `fr_CA`) : `__('Texte')` côté PHP/Blade, `$t('Texte')` / `t('Texte')` côté Vue (`resources/js/composables/useTrans.ts`). Formats de date et de montant : `resources/js/composables/useFormat.ts`.
- Après tout ajout de texte : `php artisan lang:check --sync` (régénère `lang/fr_CA.json`). Traductions dans `lang/{code}.json` ; une clé absente retombe sur le français.
- Plan et phases restantes : `plans/multilingue.md`.

## Contenu éditable

Les sections suivantes sont gérées dynamiquement et modifiables via le backoffice : **Hero, Services, Formation, Compétences, Expériences, Loisirs, TJM**.
Le TJM est stocké dans `users.daily_rate` ; `config('site.tjm')` sert de valeur par défaut pour le portfolio.

## Variables d'environnement Stripe

```env
STRIPE_KEY=pk_live_...
STRIPE_SECRET=sk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...
CASHIER_CURRENCY=cad
CASHIER_CURRENCY_LOCALE=fr_CA
STRIPE_PRICE_STARTER_MONTHLY=price_...
STRIPE_PRICE_STARTER_ANNUAL=price_...
```

Les webhooks Stripe doivent pointer vers :
- `/api/stripe/webhook` — paiement de factures
- `/api/stripe/cashier-webhook` — événements d'abonnement (Cashier)

## Commandes

### Développement
```bash
# Créer le fichier .env à la racine du projet au préalable
composer run dev
```

### Déploiement / production
```bash
npm install
npm run build
php artisan migrate
```

## Conventions et préférences

- Privilégier les solutions natives Laravel / Vue plutôt que d'ajouter de nouvelles dépendances.
- Code et commentaires : le projet est bilingue (interface FR, doc partiellement EN). Garder le français pour les contenus métier.
- Respecter la séparation frontoffice (public) / abonnement / backoffice (abonné).
- Toute nouvelle ressource métier doit inclure `user_id` et être scopée dans les controllers.
- Migrations versionnées via Laravel ; ne pas modifier le schéma directement en base.

## Feuille de route

État d'avancement, reste à faire et priorités : `plans/commercialisation.md`, **§ 0** (à tenir à jour en fin de session). Multilingue : `plans/multilingue.md`.

## Liens

- Production : https://clementtribouillard.com
- Captures d'écran : https://clementtribouillard.com/screenshoots
