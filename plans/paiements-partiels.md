# Plan de travail — Paiements partiels, historique et lien du solde

> Statut : **implémenté** sur la branche `saas` (2026-12-22), non commité.
> Lié à : [relance-factures-impayees.md](relance-factures-impayees.md)

## Objectif

- Ajouter le statut **« Payée partiellement »** à côté de « Non payée » et « Payée ».
- Lors de l'enregistrement d'un paiement : indiquer **complet / partiel**, la **somme reçue**, la **date** et le **moyen** (Stripe, Interac, Autre).
- Conserver un **historique complet** des paiements, y compris ceux reçus via Stripe.
- Une facture payée partiellement **ne reçoit plus de relance**.
- Proposer un **lien Stripe pour le solde restant**, envoyable par email, et **désactiver le lien de la facture complète** pour éviter un paiement en trop.
- Règle : **une facture émise n'est jamais modifiée** — le PDF reste inchangé (ni solde, ni nouveau lien).

---

## 1. Migrations

### 1a. `2026_12_22_000001_create_bill_payments_table`
Table `bill_payments` :
```
id, user_id (FK), bill_id (FK, cascade), amount decimal(10,2), paid_at date,
method (stripe|interac|other), type (full|partial),
stripe_session_id (unique, nullable), stripe_payment_intent_id (nullable, index),
note (nullable), timestamps
```
Colonne `bills.payment_status` (`unpaid` | `partial` | `paid`, défaut `unpaid`).

Reprise de l'existant : les factures `is_paid = true` passent en `paid` et reçoivent un paiement « complet » (montant = total, date = `updated_at`, moyen = `stripe` si `stripe_payment_intent_id`, sinon `other`, note « Repris de l'ancien statut "payée" »).

### 1b. `2026_12_22_000002_add_stripe_balance_link_to_bills`
`stripe_balance_payment_link`, `stripe_balance_payment_link_id`, `stripe_balance_amount`.

### 1c. `2026_12_22_000003_add_payment_link_tracking_to_bills`
- `stripe_payment_link_id` — identifiant du lien de la facture complète (renseigné à la création ; retrouvé via l'API Stripe par URL pour les factures existantes).
- `stripe_payment_link_active` boolean (défaut `true`).
- `balance_link_sent_at` — date d'envoi au client du lien de solde actuel.

---

## 2. Modèles

**`BillPayment`** — constantes `METHODS`, `TYPES`, relation `bill()`.

**`Bill`**
- Relation `payments()` (triée par `paid_at`).
- `recordPayment(array)` — crée le paiement puis recalcule le statut (transaction).
- `recordStripePayment(sessionId, paymentIntentId, amountCents)` — **idempotent** (session ou intent déjà historisé → ignoré) ; type `full` si le cumul atteint le total.
- `refreshPaymentStatus()` — un paiement `full` ⇒ `paid` ; sinon au moins un paiement ⇒ `partial` ; sinon `unpaid`. `is_paid` reste synchronisé (`= paid`) pour compatibilité.

---

## 3. Service `StripePaymentLinkService`

- `create(bill, amount, kind)` — crée un Payment Link (clé Stripe du freelance, metadata `bill_id` + `kind` = `full` | `balance`, limite 1 session, redirection vers `/pay/{hash}/confirm`). Utilisé aussi à la création de facture.
- `syncPaymentLinks(bill)` — appelé après chaque paiement, suppression de paiement, paiement Stripe et annulation :
  - **Lien de la facture complète** : actif seulement si `unpaid` et non annulée ; désactivé dès le premier paiement, réactivé si tous les paiements sont supprimés.
  - **Lien du solde** : existe seulement si `partial` ; recréé (ancien lien désactivé, `balance_link_sent_at` remis à null) quand le reste dû change ; supprimé quand la facture est soldée ou annulée.
- Erreurs Stripe non bloquantes (journalisées).

---

## 4. Routes / contrôleurs

| Route | Action |
|---|---|
| `POST /dashboard/bills/{bill}/payments` | `storePayment` — validation type/montant/date/moyen/note, refus si annulée ou déjà payée |
| `DELETE /dashboard/bills/{bill}/payments/{payment}` | `destroyPayment` — correction d'erreur ; paiements Stripe automatiques non supprimables |
| `POST /dashboard/bills/{bill}/send-balance` | `sendBalance` — envoie le lien du solde au client (422 si pas `partial`) |
| ~~`GET /dashboard/bills/is_paid/{bill}`~~, ~~`PATCH …/toggle-payment`~~ | supprimées |

- `sendReminder` : refuse si `payment_status ≠ unpaid`.
- `StripeWebhookController` / `BillPaymentController::confirm` : historisent le paiement Stripe via `recordStripePayment`, puis `syncPaymentLinks`. La page de confirmation accepte le montant du total **ou** du solde (lien `kind = balance`).
- Export CSV : statut « Payée partiellement » + colonne `montant_recu`.
- Commande `bills:send-reminders` : filtre `payment_status = 'unpaid'`.

---

## 5. Emails

**`BillBalanceMailable`** + vues `email/bill_balance_fr` / `bill_balance_en` (langue du client) : montant déjà reçu, solde restant, bouton de paiement, mention que le lien de la facture d'origine n'est plus valide. Facture d'origine (inchangée) en pièce jointe. CC / BCC comme les autres envois.

---

## 6. Frontend

**`RecordPaymentDialog.vue`** — fenêtre : complet/partiel, somme (pré-remplie avec le reste dû), date, moyen, note.

**`BillsList.vue`**
- Badge de statut (Non payée / Payée partiellement / Payée) à la place de l'interrupteur.
- Bouton « Enregistrer un paiement » ; « Reçu / Reste dû » pour les factures partielles.
- Historique des paiements dépliable, suppression des paiements manuels.
- Liens de la facture complète masqués dès qu'un paiement est reçu.
- Facture partielle : « Lien du solde (X $) », « Payer le solde », « Envoyer le solde par email » (affiche la date d'envoi).
- Indicateur et boutons de relance seulement pour les factures `unpaid`.

---

## 7. Tests

- `BillsTest` : paiement complet, paiements partiels successifs, validation, suppression d'un paiement, relance manuelle refusée.
- `BillReminderTest` : relance auto envoyée si non payée, jamais si partielle.
- `BillPaymentTest` : paiement Stripe historisé, sans doublon.
- `BillBalanceLinkTest` (API Stripe simulée) : création / remplacement / suppression du lien de solde, désactivation et réactivation du lien complet, recherche par URL des anciennes factures, annulation, envoi du solde par email.
- `MultitenancyTest` : impossible d'enregistrer un paiement sur la facture d'un autre utilisateur.

---

## 8. Déploiement

```bash
php artisan migrate
npm run build
```

## 9. Reste à faire / pistes

- [ ] Corriger `CustomersTest` (2 échecs antérieurs : `communication_language` obligatoire non envoyé par les tests).
- [ ] Tester de bout en bout avec un compte Stripe en mode test (webhook `checkout.session.completed` sur un lien de solde).
- [ ] Recherche par URL des anciens liens : limitée aux 2 000 liens les plus récents du compte Stripe.
- [ ] Cas marginal : un client ayant ouvert la page de paiement Stripe du lien complet **avant** sa désactivation peut encore la valider → paiement en trop (historisé, facture « Payée ») à rembourser manuellement.
