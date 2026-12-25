# Plan de travail — Commercialisation du SaaS

Créé le 2026-12-23. Mis à jour le 2026-12-24 : voir **§ 0** pour l'état d'avancement et la liste de ce qu'il reste à faire.

## Objectif

Rendre l'application exploitable commercialement auprès de travailleurs autonomes au Québec et au Canada. Il faut :
- corriger les failles bloquantes ;
- respecter les obligations légales et fiscales ;
- fiabiliser l'exploitation ;
- compléter les fonctionnalités qui font payer.

Les points juridiques et fiscaux sont des pistes de travail. Ils doivent être validés par un juriste (Loi 25, CGU) et par un comptable (taxes, conservation des pièces).

---

## 0. État d'avancement et reste à faire (mis à jour le 2026-12-24)

### Fait
- **Phase 1 complète** (C1 à C6) : clés Stripe chiffrées, prix d'abonnement déduits côté serveur, webhooks de déploiement durcis, numérotation des factures par utilisateur, export complet du compte et suppression douce (purge après 6 ans), double authentification TOTP avec **QR code** (lib npm `qrcode`, générée dans le navigateur), obligatoire pour l'admin.
- **Cookies (Loi 25)** : avis d'information à la place du bandeau accepter / refuser, qui n'avait aucun effet ; Sentry sans rejeu de session ; mention reCAPTCHA sous les formulaires protégés.
- **Exports comptables** (`/dashboard/exports`) : factures, paiements reçus, récapitulatif TPS/TVQ mensuel, clients, sur une période ; CSV UTF-8 avec BOM.
- **Soumissions** (phase 4, point 1) : envoi, signature électronique, conversion en facture.
- Projets : numéro de contrat en saisie libre ou repris d'un contrat de l'application.
- Paramètres › Profil en onglets (informations, export, suppression).
- Dépendances PHP et JS à jour (versions mineures) ; Node 22 au déploiement.
- **Notes de crédit** (C9, 2026-12-24) : `credit_notes` (NC-0001 par utilisateur), émises sur une facture envoyée, lignes et taxes figées, plafonnées au montant encore créditable, PDF et envoi au client. Statut de facture `credited` ; une note partielle passe par le lien du solde. Une facture envoyée ne s'annule plus (note de crédit obligatoire). Prises en compte dans les mises en demeure, les exports (CSV dédié, TPS/TVQ nettes) et l'export du compte. Plafond = reste dû (impossible sur une facture réglée).
- **Radiations de créance** (2026-12-24) : écriture interne (RAD-0001) pour la part non recouvrable d'une facture (entente, jugement), saisie en pourcentage payé par le client ou en montant ; taxes au prorata de la facture, PDF interne, jamais envoyée au client. Exports : colonne `radiations`, type dans le CSV des notes. **À valider avec le comptable** : ajustement de TPS/TVQ pour créance irrécouvrable (période de la radiation).
- **Échecs de paiement de l'abonnement** (2026-12-24) : `past_due` garde l'accès (Cashier `keepPastDueSubscriptionsActive`), bandeau et courriel à chaque tentative échouée (`invoice.payment_failed`). Abonnement suspendu ou terminé, essai expiré : **lecture seule** (consultation, PDF, exports) au lieu du blocage.
- **Sauvegardes** (C10, 2026-12-24) : `backup:run` sans dépendance (export SQL PHP + storage/app, ZIP AES-256), quotidienne à 2 h 30, rotation 30 jours, et **avant chaque migration** lancée par le déploiement (pas de migration si la sauvegarde échoue). Restauration testée.

### À faire hors code (Clément)
Déroulé complet de la mise en production (bloquants du workflow, Stripe, OVH, recette, retour arrière) : [mise-en-production.md](mise-en-production.md).

- [ ] Changer `MIGRATION_WEBHOOK_TOKEN` dans les secrets GitHub et sur le serveur.
- [ ] Sauvegarder `APP_KEY` à part.
- [ ] Activer la double authentification sur le compte admin en production.
- [ ] Lancer les migrations au déploiement (numérotation, suppression douce, 2FA, `task_projects.contract_id`).
- [ ] Vérifier la version de PHP chez OVH (si ≥ 8.3, retirer `config.platform.php` de `composer.json`).
- [ ] Mettre à jour la politique de confidentialité dans l'admin : cookies, sous-traitants (Bunny Fonts, OpenStreetMap, Nominatim), conservation 6 ans, export, double authentification.
- [ ] Faire relire CGU et politique de confidentialité par un juriste (conservation 6 ans, entente de traitement des données).
- [ ] Consulter un comptable : seuil de 30 000 $, taxes sur l'abonnement (D3), taxes par province.
- [ ] Définir `BACKUP_PASSWORD` en production (et le conserver hors du serveur) ; sans lui, la sauvegarde refuse de tourner et **les migrations du déploiement sont bloquées**.
- [ ] Vérifier que la tâche planifiée (`schedule:run`) tourne chez OVH, et la durée maximale d'exécution PHP (archive de ~65 Mo en local).
- [ ] Choisir une copie hors serveur des sauvegardes (`BACKUP_DISK` : S3, SFTP… — demande l'adaptateur Flysystem correspondant) ; à défaut, télécharger régulièrement une archive.
- [ ] Stripe : activer les Smart Retries et choisir l'issue après échec (abonnement « impayé » ou annulé) ; ajouter `invoice.payment_failed` aux événements du webhook Cashier.
- [ ] Tester une restauration chaque mois (procédure dans `App\Services\BackupService`).

### Prochaines étapes de code, par priorité
1. [x] ~~Notes de crédit~~ — fait.
2. [x] ~~Sauvegarde avant migration et quotidienne~~ — fait (copie hors serveur à configurer).
3. [x] ~~Échecs de paiement de l'abonnement~~ — fait.
4. [ ] **Taxes selon la province du client** (C8, § 2.3) : requis pour vendre hors Québec.
5. [ ] **Taxes sur l'abonnement** (C7, § 2.2) : selon la décision D3 et l'avis du comptable.
6. [ ] **Loi 25** (§ 2.1) : registre des incidents, inventaire des transferts hors Québec.
7. [ ] **Surveillance** (tâches planifiées, disponibilité), **emails** (SPF, DKIM, DMARC), **journal d'audit**, `composer audit` / `npm audit` dans la CI.
8. [ ] Phase 4 : factures récurrentes → suivi du temps → dépenses et reçus → formats QuickBooks / Sage / Wave → version anglaise ([multilingue.md](multilingue.md), phases 4 et 5).
9. [ ] Phase 5 : paliers Starter / Pro (D6), tableau de bord admin (MRR, désabonnements), parcours de résiliation, nom et domaine propres.

### Dette technique
- [ ] `vue-tsc` ne fonctionne pas (configuration `vue/tsx`) : aucune vérification de types côté front.
- [ ] Versions majeures à migrer une par une : Laravel 13, Inertia 3, Vite 8, Tailwind 4, lucide 1.0, TypeScript 7, ESLint 10, stripe-php 21.
- [ ] Quill 2.0.3 : faille XSS de faible gravité dans l'export HTML, sans correctif publié.

### Version commercialisable minimale (MVP)
Indispensable avant de faire payer des inconnus : les actions hors code ci-dessus et la relecture juridique. Le code de la version minimale (notes de crédit, sauvegardes, échecs de paiement) est **fait** depuis le 2026-12-24. Une vente limitée au **Québec** permet de reporter les taxes par province ; sous le seuil de 30 000 $, les taxes sur l'abonnement peuvent attendre (à confirmer avec le comptable).

---

## 1. État des lieux (constats dans le code)

| # | Constat | Où | Gravité |
|---|---------|----|---------|
| C1 ✅ | Les clés Stripe secrètes des utilisateurs sont stockées **en clair**. Elles sont masquées dans le JSON (`$hidden`) mais pas chiffrées. | `users.payment_stripe_secret_key`, [User.php](../app/Models/User.php) | Bloquant |
| C2 ✅ | Le checkout d'abonnement accepte **n'importe quel `price_id`** envoyé par le client. Un utilisateur peut donc souscrire à un autre prix du compte Stripe : prix de test, prix archivé, prix moins cher. | [SubscriptionController::checkout](../app/Http/Controllers/SubscriptionController.php) | Bloquant |
| C3 ✅ | Supprimer un compte **efface ses factures**, clients et paiements (cascade sur `user_id`), sans proposer d'export. Les pièces doivent être conservées 6 ans (ARC / Revenu Québec). | migrations `add_user_id_to_customers_and_bills`, `create_bill_payments_table`, `ProfileController::destroy` | Bloquant |
| C4 ✅ | Le numéro de facture est l'`id` **global** de la table `bills`. La numérotation n'est pas continue pour un même utilisateur et elle dévoile le volume d'activité des autres utilisateurs. | [pdf/bill.blade.php](../resources/views/pdf/bill.blade.php), [BillPdfService](../app/Services/BillPdfService.php) | Élevée |
| C5 ✅ | Les webhooks de déploiement sont des **GET** avec le jeton dans l'URL : il apparaît dans les journaux d'accès. La comparaison utilise `!==` au lieu de `hash_equals`, et le workflow les appelle avec `curl -k`, qui ne vérifie pas le certificat. | [OvhController](../app/Http/Controllers/OvhController.php), [deploy.yml](../.github/workflows/deploy.yml) | Élevée |
| C6 ✅ | Pas de double authentification, alors que les comptes contiennent des factures, des données clients et des clés Stripe. | — | Élevée |
| C7 | Le prix de l'abonnement est encaissé sans TPS/TVQ (pas de Stripe Tax ni de `tax_rates`). | `SubscriptionController::checkout` | Selon le revenu (seuil de 30 000 $) |
| C8 | Seules la TPS et la TVQ sont calculées sur les factures des utilisateurs. Pas de TVH, pas de TPS seule hors Québec, pas de détaxation hors Canada. | `bills.tps`, `bills.tvq` | Élevée hors Québec |
| C9 ✅ | Pas de note de crédit : une facture émise ne se modifie pas, mais on ne peut pas non plus l'annuler ou la corriger proprement. | — | Élevée |
| C10 ✅ | Les migrations sont lancées en production à chaque déploiement, sans préproduction ni sauvegarde préalable. | `deploy.yml` → `/deploy/run-migrations` | Moyenne |

Points déjà en place :
- isolation des données par utilisateur ;
- essai gratuit de 14 jours avec rappels (`trial:reminders`) ;
- relances de factures impayées ;
- paiements partiels ;
- exports comptables CSV par période (factures, paiements, TPS/TVQ, clients) ;
- Sentry ;
- avis d'information sur les cookies (cookies nécessaires uniquement), CGU et pages légales ;
- architecture multilingue (phases 1 à 3) ;
- support et signalements dans l'admin.

---

## 2. Phase 1 — Sécurité et intégrité (bloquant, avant toute commercialisation)

> **Fait le 2026-12-24** (C1 à C6). Restent des actions hors code :
> - changer `MIGRATION_WEBHOOK_TOKEN` dans les secrets GitHub (l'ancien a pu être journalisé) ;
> - sauvegarder `APP_KEY` à part : sans elle, les clés Stripe chiffrées sont illisibles ;
> - activer la double authentification sur le compte admin (l'administration la réclame désormais) ;
> - faire valider par un juriste la conservation de 6 ans après suppression (D5).
> Choix retenus : D1 = TOTP natif (`App\Support\Totp`) ; QR code ajouté ensuite avec la lib npm `qrcode` (clé et lien `otpauth://` toujours proposés) ;
> D4 = préfixe libre + compteur réglables dans Paramètres › Facturation › Factures ; D5 = conservation par le SaaS
> (suppression douce, purge planifiée `accounts:purge-deleted`).

### 1.1 Chiffrer les clés Stripe des utilisateurs (C1)
- Ajouter le cast `'payment_stripe_secret_key' => 'encrypted'` dans `User::casts()`.
- Migration de données : lire chaque clé en clair, la réenregistrer chiffrée. La colonne passe en `text`, car le chiffré est plus long.
- Documenter que perdre `APP_KEY` rend les clés illisibles. Sauvegarder `APP_KEY` à part et prévoir une rotation avec `APP_PREVIOUS_KEYS`.
- Tests :
  - la valeur brute en base n'est pas la clé ;
  - `BillPaymentController` crée toujours le Payment Link.

### 1.2 Restreindre les prix d'abonnement (C2)
- Valider `price_id` avec `Rule::in([config('services.stripe.price_monthly'), config('services.stripe.price_annual')])`.
- Mieux : le client envoie `plan=monthly|annual` et le serveur en déduit le prix.
- Test : un `price_id` arbitraire est refusé.

### 1.3 Durcir les webhooks de déploiement (C5)
- Passer les routes en `POST`.
- Transmettre le jeton dans un en-tête (`X-Deploy-Token`) et le comparer avec `hash_equals`.
- Limiter les appels par IP (throttle).
- Retirer `-k` des appels `curl` dans `deploy.yml`.
- Changer le jeton actuel, qui a pu être journalisé.

### 1.4 Export avant suppression et conservation légale (C3)
- Ajouter un export complet du compte : archive ZIP avec les factures PDF, des CSV (factures, paiements, clients) et un JSON des données du profil.
- Proposer cet export dans le flux de suppression.
- Suppression douce (`deleted_at`) : l'accès est coupé et l'abonnement annulé tout de suite. Les pièces comptables sont conservées 6 ans, puis anonymisées ou purgées par une commande planifiée.
- Mettre à jour les CGU et la politique de confidentialité en conséquence.

### 1.5 Numérotation des factures par utilisateur (C4)
- Ajouter `bills.number` (unique par `user_id`) et des réglages de numérotation : préfixe configurable (ex. `2027-`) et prochain numéro.
- Attribuer le numéro dans une transaction avec verrou, pour garantir une suite sans trou ni doublon.
- Les factures existantes gardent leur numéro actuel (`id`) dans `number`, sans renumérotation.
- Les nouvelles factures suivent la suite de l'utilisateur.
- Utiliser `number` partout : PDF, nom de fichier, emails, liste, export CSV.

### 1.6 Double authentification (C6)
- Codes TOTP (application d'authentification) et codes de récupération.
- Implémentation native : secret chiffré et vérification RFC 6238 sans dépendance, ou une petite bibliothèque TOTP si on accepte une dépendance.
- Optionnelle pour les utilisateurs, **obligatoire pour les comptes admin**.

---

## 3. Phase 2 — Conformité légale et fiscale

### 2.1 Loi 25 (protection des renseignements personnels, Québec)
- Désigner le responsable de la protection des renseignements personnels et publier son titre et ses coordonnées sur le site.
- Tenir un registre des incidents de confidentialité. Il peut être simple : une table et une page admin.
- Droit d'accès et de portabilité : réutiliser l'export de 1.4.
- Inventorier les données transférées hors Québec et les évaluer : hébergement, Stripe, Sentry, Google (Meet), Nominatim et fonds OpenStreetMap, reCAPTCHA. Envisager un hébergement au Canada.
- Vérifier les consentements : cookies (déjà en place), carte du répertoire (déjà opt-in), emails marketing éventuels.

### 2.2 Taxes sur l'abonnement SaaS (C7)
- Seuil de petit fournisseur : 30 000 $ sur quatre trimestres consécutifs. À valider avec un comptable.
- Activer Stripe Tax sur le checkout (`automatic_tax`) ou appliquer des `tax_rates` TPS/TVQ.
- Collecter l'adresse de facturation des abonnés.
- Afficher les numéros de TPS/TVQ de l'entreprise sur les reçus d'abonnement.

### 2.3 Taxes des factures des utilisateurs (C8)
- Modéliser les taxes selon la province du client :
  - QC : TPS + TVQ ;
  - ON : TVH 13 % ;
  - Maritimes : TVH 15 % ;
  - autres provinces : TPS 5 % seule ;
  - hors Canada : détaxé.
- Une table `tax_rates` (province, taxe, taux, dates d'effet) plutôt que des taux codés en dur.
- **Ne pas recalculer les factures émises** : les taxes appliquées restent figées sur la facture.

### 2.4 Notes de crédit (C9)
- Nouveau document lié à une facture d'origine, avec sa propre numérotation (ex. `NC-2027-0001`).
- Il permet un remboursement total ou partiel, il est intégré au solde de la facture et aux exports, et il a son propre PDF.
- La facture d'origine reste intacte.

### 2.5 Documents juridiques
- Faire relire les CGU : limitation de responsabilité, disponibilité du service, résiliation, sort des données à la résiliation, droit applicable (Québec).
- Ajouter une entente de traitement des données : l'utilisateur est responsable des données de ses clients, et le SaaS agit comme sous-traitant.

---

## 4. Phase 3 — Fiabilité et exploitation

- **Sauvegardes** :
  - sauvegarde quotidienne chiffrée de la base et de `storage/app`, stockée hors du serveur ;
  - conservation de 30 jours ;
  - test de restauration chaque mois ;
  - sauvegarde automatique avant chaque migration de production (C10).
- **Préproduction** : un environnement avec une copie anonymisée des données. Le déploiement passe par la préproduction avant la production.
- **Surveillance** :
  - disponibilité externe des pages clés (accueil, connexion, `/pay/{hash}`) ;
  - surveillance des tâches planifiées (`bills:send-reminders`, `trial:reminders`) et des files d'attente (`QUEUE_CONNECTION=database`), avec une alerte si une tâche ne s'exécute pas.
- **Délivrabilité des emails** : SPF, DKIM et DMARC sur le domaine d'envoi. Traiter les rebonds et les plaintes, et adopter un fournisseur transactionnel (Postmark, SES…).
- **Journal d'audit** : connexions, changements de mot de passe et de clés Stripe, envoi et suppression de factures, actions des admins.
- **Dépendances** : `composer audit` et `npm audit` dans la CI, avec des mises à jour régulières. Mise à jour mineure faite le 2026-12-24.

---

## 5. Phase 4 — Fonctionnalités qui font payer

Par ordre de valeur perçue pour un freelance :

1. ✅ **Soumissions (devis)** — fait (envoi, signature électronique, conversion en facture) :
   - création et envoi par email ;
   - acceptation en ligne par le client (lien signé, nom et date d'acceptation) ;
   - conversion en facture en un clic.
2. **Factures récurrentes** : modèle avec périodicité (mensuelle…), génération et envoi automatiques par une commande planifiée.
3. **Suivi du temps** : minuterie ou saisie sur les tâches existantes, puis transformation des heures non facturées en lignes de facture. On peut s'appuyer sur « Tâches à effectuer » et « Tâches facturées ».
4. **Dépenses et reçus** : téléversement des reçus et catégories. Rapport de taxes payées (crédits de taxe sur intrants) et perçues, pour préparer la déclaration TPS/TVQ.
5. **Export comptable** : formats QuickBooks, Sage ou Wave. L'écran d'exports CSV par période est fait (`/dashboard/exports`).
6. **Version anglaise** : phases 4 et 5 de [multilingue.md](multilingue.md). Elle ouvre le reste du Canada.

---

## 6. Phase 5 — Croissance et pilotage

- **Échecs de paiement de l'abonnement** :
  - activer les Smart Retries et les emails de Stripe ;
  - traiter le webhook `invoice.payment_failed` (bannière et email) ;
  - période de grâce avant de couper l'accès, avec lecture seule plutôt que blocage total.
- **Offres par paliers** : par exemple Starter limité (N clients, N factures par mois) et Pro sans limite (relances, récurrence, soumissions). Middleware ou policy de limites, avec une page de comparaison.
- **Tableau de bord de suivi (admin)** :
  - revenu mensuel récurrent (MRR) ;
  - nouveaux abonnés et désabonnements ;
  - conversion de l'essai gratuit ;
  - revenu moyen par utilisateur ;
  - utilisateurs actifs.
- **Parcours de résiliation** : demander le motif et proposer une alternative (pause, passage à l'annuel).
- **Image de marque** : nom et domaine propres au SaaS, séparés du portfolio personnel ; centre d'aide ou FAQ ; page de statut.
- **Acquisition** : SEO de la page d'accueil et des profils publics, parrainage (un mois offert), contenus (guides TPS/TVQ pour freelances).

---

## 7. Phasage proposé

| Phase | Contenu | Prérequis |
|-------|---------|-----------|
| 1 | 1.1 à 1.6 : sécurité et intégrité | — |
| 2 | 2.1 à 2.5 : conformité | Avis juriste et comptable |
| 3 | Sauvegardes, préproduction, surveillance, emails, audit | Peut avancer en parallèle de la phase 2 |
| 4 | Soumissions → récurrence → temps → dépenses → export → anglais | Phases 1 et 2 (numérotation, notes de crédit, taxes) |
| 5 | Paiements échoués, paliers, tableau de bord, résiliation, marque | Phase 1 |

Ordre conseillé dans la phase 1 :
- d'abord **1.1, 1.2 et 1.3**, de petits correctifs à fort impact ;
- puis **1.5 et 1.4**, qui touchent les factures et leurs exports ;
- enfin **1.6**.

---

## 8. Décisions à prendre

- ✅ **D1** — Double authentification : TOTP natif, QR code via `qrcode` (npm).
- **D2** — Hébergement : rester chez l'hébergeur actuel ou migrer au Canada (Loi 25, latence) ?
- **D3** — Taxes de l'abonnement : Stripe Tax (payant, automatique) ou `tax_rates` manuels ?
- ✅ **D4** — Numérotation : préfixe libre et compteur réglables par l'utilisateur.
- **D5** — Factures des comptes supprimés : conservation par le SaaS pendant 6 ans, ou export obligatoire et responsabilité transférée à l'utilisateur ? À valider avec un juriste.
- **D6** — Paliers d'abonnement : quelles limites pour Starter, quel prix pour Pro ?
