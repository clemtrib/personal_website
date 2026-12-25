# Plan de travail — Mise en production du SaaS

Créé le 2026-12-24. Suivi global et feuille de route : [commercialisation.md](commercialisation.md), § 0.

## Contexte

La mise en production consiste à **fusionner la branche `saas` dans `main`**. Le push sur `main` déclenche le workflow [deploy.yml](../.github/workflows/deploy.yml).

État au 2026-12-24 :
- `saas` a **33 commits d'avance** sur `main`, plus le travail non commité (notes de crédit, radiations, historique, échecs de paiement, sauvegardes).
- **30 migrations** n'ont jamais tourné en production. Elles vont de `2026_06_16_000001` à `2026_12_25_000003`.
- C'est le **premier déploiement du SaaS** : abonnements Stripe, multi-comptes, facturation des utilisateurs.

Ce que fait le workflow :
1. Il régénère tout le `.env` à partir des secrets et variables GitHub, puis l'envoie par FTP.
2. Il compile le front et envoie `public/build` par FTP.
3. Il appelle les webhooks `/deploy/run-migrations` (sauvegarde puis migrations), `/deploy/clear-cache` et `/deploy/storage-link`.

---

## 1. Bloquants à corriger avant la mise en production (code / CI)

- [ ] **Variables absentes du workflow.** Le `.env` est réécrit à chaque déploiement, mais ces variables n'y sont pas écrites, donc elles manqueront en production :
  - **Stripe :** `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `CASHIER_CURRENCY`, `CASHIER_CURRENCY_LOCALE`, `STRIPE_PRICE_STARTER_MONTHLY`, `STRIPE_PRICE_STARTER_ANNUAL`. Sans elles, ni abonnement ni webhook Cashier.
  - **Sauvegardes :** `BACKUP_PASSWORD` et, plus tard, `BACKUP_DISK` / `BACKUP_DISK_PATH`. Sans `BACKUP_PASSWORD`, le webhook **refuse de migrer** (erreur 500).
  - **Sentry :** `SENTRY_LARAVEL_DSN`, `VITE_SENTRY_DSN`.
  - **Nom du produit :** `SAAS_NAME`, `VITE_SAAS_NAME`. Sinon le nom par défaut, « clemtrib », est utilisé.
  - **À faire :** ajouter ces lignes dans l'étape « Create .env file » et créer les secrets ou variables correspondants dans GitHub (environnement `production`).
- [ ] **`LOG_LEVEL=debug`** dans le workflow : passer à `warning` ou `error`. Sinon les journaux grossissent vite et peuvent contenir des données personnelles.
- [ ] **Envoi du code PHP :** le workflow n'envoie par FTP que le `.env` et `public/build`. Vérifier comment le code PHP et `vendor/` arrivent sur le serveur (déploiement Git d'OVH sur `main` ?), et que ce mécanisme passe **avant** l'appel du webhook des migrations.

## 2. Préparation (J-7 à J-2)

### Serveur OVH
- [ ] **Version de PHP :** ≥ 8.2. Si elle est ≥ 8.3, retirer `config.platform.php` de `composer.json`.
- [ ] **Extension `zip` avec AES :** `ZipArchive::EM_AES_256`, libzip ≥ 1.2. Sinon `backup:run` échoue, et les migrations du déploiement avec.
- [ ] **Durée maximale d'exécution PHP** suffisante pour la sauvegarde lancée par le webhook. L'archive locale fait environ 65 Mo ; en production, elle dépend de `storage/app`.
- [ ] **Tâche planifiée** : `* * * * * php artisan schedule:run`. Elle porte :
  - les relances de factures (8 h) ;
  - les rappels d'essai (9 h) ;
  - la purge des comptes supprimés (3 h) ;
  - la sauvegarde (2 h 30).
- [ ] **Credentials Google** : `storage/app/google/credentials.json` est présent sur le serveur. Le fichier est ignoré par git ; il sert à Google Meet et à « Continuer avec Google ».
- [ ] **Espace disque** pour 30 jours de sauvegardes.

### Secrets et clés
- [ ] **Sauvegarde de `APP_KEY` hors du serveur**, par exemple dans un gestionnaire de mots de passe. Les clés Stripe des utilisateurs sont chiffrées avec elle : la perdre les rend illisibles.
- [ ] **`BACKUP_PASSWORD`** : en générer un long, le conserver hors du serveur et le mettre dans les secrets GitHub.
- [ ] **Changer `MIGRATION_WEBHOOK_TOKEN`**, dans les secrets GitHub (le `.env` en découle).

### Stripe (mode live)
- [ ] **Produit et prix :** le produit « Starter » existe avec ses deux prix, 9 $/mois et 90 $/an en CAD. Reporter leurs identifiants `price_…` dans les secrets.
- [ ] **Webhook `/api/stripe/webhook`** (paiement des factures) : événement `checkout.session.completed`.
- [ ] **Webhook `/api/stripe/cashier-webhook`** (abonnements), avec les événements :
  - `customer.subscription.created`, `customer.subscription.updated`, `customer.subscription.deleted` ;
  - `customer.updated`, `customer.deleted` ;
  - `invoice.payment_action_required`, `invoice.payment_succeeded`, `payment_method.automatically_updated`, **`invoice.payment_failed`**.
  - Raccourci : `php artisan cashier:webhook --url=https://…/api/stripe/cashier-webhook` crée l'endpoint avec les événements de Cashier. Il faut ensuite ajouter `invoice.payment_failed` à la main.
- [ ] **Secret de signature** dans `STRIPE_WEBHOOK_SECRET`. Si les deux webhooks ont des secrets différents, vérifier lequel chaque contrôleur utilise.
- [ ] **Échecs de paiement :** activer les Smart Retries et choisir l'issue après le dernier échec (« impayé » ou « annulé »).
- [ ] **Portail client (Billing Portal) :** autoriser le changement de carte, la résiliation et le changement de plan mensuel ↔ annuel.
- [ ] **Courriels de reçu Stripe** activés.

### Courriel et surveillance
- [ ] **Domaine d'envoi :** SPF, DKIM et DMARC configurés. Envoyer un courriel de test vers Gmail et Outlook pour vérifier qu'il n'arrive pas en indésirables.
- [ ] **Sentry :** créer les projets PHP et JS et reporter les DSN.

### Contenu et juridique
- [ ] **Politique de confidentialité** mise à jour dans l'admin :
  - cookies nécessaires uniquement ;
  - sous-traitants : Stripe, Bunny Fonts, OpenStreetMap / Nominatim, Sentry, Google ;
  - conservation des pièces pendant 6 ans ;
  - export des données ;
  - double authentification.
- [ ] **CGU** à jour : abonnement, résiliation, lecture seule après échec de paiement.
- [ ] **Relecture** par un juriste (CGU, Loi 25) et avis d'un comptable (taxes sur l'abonnement, radiations). Elles peuvent suivre une ouverture limitée aux comptes de test et de proches.

## 3. Veille de la mise en production (J-1)

- [ ] **Commiter** le travail en cours sur `saas`.
- [ ] **Vérifier en local :**
  - `php artisan test` passe (270 tests au 2026-12-24) ;
  - `npm run build` passe ;
  - `npx eslint` ne signale rien.
- [ ] **Faire une sauvegarde manuelle de la base de production** (export phpMyAdmin ou sauvegarde OVH) et de `storage/app`. `backup:run` n'existe pas encore sur le serveur avant ce déploiement.
- [ ] **Ouvrir une pull request `saas` → `main`** et relire le diff des migrations, notamment `encrypt_user_stripe_keys`, `add_number_to_bills` et `add_soft_deletes_to_users`.
- [ ] **Prévoir un créneau calme** (soir ou fin de semaine) et prévenir les utilisateurs existants s'il y en a.

## 4. Jour J

1. [ ] **Fusionner la pull request** dans `main`. Le workflow démarre.
2. [ ] **Suivre le workflow** dans l'onglet Actions. Chaque étape doit être verte.
3. [ ] **Lire la réponse de « Trigger Migrations ».** Elle doit contenir `backup` (le nom de l'archive pré-migration) et la liste des migrations exécutées.
   - Une erreur 500 « sauvegarde » signale un problème avec `BACKUP_PASSWORD` ou l'extension zip. Rien n'a été migré : corriger, puis relancer le workflow (`workflow_dispatch`).
4. [ ] **Vérifier « Clear Cache » et « Storage link ».**
5. [ ] **Activer la double authentification** sur le compte admin. Elle est obligatoire : l'admin y sera redirigé.

## 5. Recette après la mise en production (le jour même)

Site public :
- [ ] La page d'accueil et le portfolio s'affichent.
- [ ] Le formulaire de contact fonctionne (reCAPTCHA).
- [ ] La prise de rendez-vous génère un lien Google Meet.
- [ ] Le CV s'exporte en PDF.

Compte et abonnement :
- [ ] Inscription d'un compte de test, puis essai, puis page des tarifs.
- [ ] **Checkout réel** avec une vraie carte, puis remboursement dans Stripe. L'abonnement doit apparaître (webhook Cashier reçu, statut actif).
- [ ] Le portail de gestion de l'abonnement s'ouvre.

Facturation (compte de test) :
- [ ] Créer un client et une facture, puis l'envoyer. Le courriel doit arriver avec le PDF et le lien de paiement.
- [ ] **Payer un petit montant** par le lien. Le webhook doit marquer la facture comme payée, et la page de confirmation s'afficher.
- [ ] Note de crédit sur une autre facture (PDF et envoi), radiation, historique PDF et CSV, paiement complet.
- [ ] Exports comptables (CSV lisibles dans Excel) et export complet du compte (ZIP).
- [ ] Contrat : finalisation, envoi pour signature, signature par code à 6 chiffres.

Exploitation :
- [ ] Sentry reçoit une erreur de test, côté PHP et côté JS.
- [ ] Les journaux ne contiennent pas d'erreurs.

## 6. Lendemain (J+1)

- [ ] Une archive `daily` est présente dans `storage/app/backups`. Cela confirme que `schedule:run` tourne.
- [ ] Les relances de 8 h sont passées : vérifier les journaux et les dates de relance des factures.
- [ ] Télécharger une archive et la garder hors du serveur, tant que `BACKUP_DISK` n'est pas configuré.

## 7. Retour arrière

- **Code :** annuler le commit de fusion sur `main` (`git revert -m 1 <merge>`), puis pousser. Le workflow redéploie l'ancienne version.
- **Base de données : le retour arrière du code ne suffit pas.**
  - `encrypt_user_stripe_keys` chiffre les clés Stripe des utilisateurs : l'ancien code ne saurait plus les lire.
  - `add_number_to_bills` renumérote les factures.
  - Il faut donc **restaurer l'archive `pre-migration`** (procédure dans `App\Services\BackupService`) ou la sauvegarde manuelle de la veille.
- **Arbitrage :** le retour arrière coûte cher une fois des factures émises sur la nouvelle version. Au-delà de quelques heures, on corrige vers l'avant.

## 8. Dans le mois qui suit

- [ ] Copie des sauvegardes hors serveur (`BACKUP_DISK` : S3, SFTP… ; demande l'adaptateur Flysystem correspondant).
- [ ] Premier test de restauration (puis chaque mois).
- [ ] Surveillance de disponibilité (UptimeRobot ou équivalent) et des tâches planifiées.
- [ ] `composer audit` et `npm audit` dans la CI ([lint.yml](../.github/workflows/lint.yml)).
- [ ] Ouverture à de vrais clients après l'avis du juriste et du comptable. Ensuite, suivre la feuille de route de [commercialisation.md](commercialisation.md), § 0 : taxes par province, taxes sur l'abonnement, Loi 25.
