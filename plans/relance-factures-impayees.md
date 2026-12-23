# Plan de travail — Système de relance factures impayées

## 1. Migrations base de données

### 1a. Table `languages` (nouvelle)
```
id, code (fr/en), name (Français/English)
```
Données initiales seedées : `fr` et `en`.

### 1b. Modifier la table `customers`
- `auto_reminder` boolean, default `false`
- `communication_language` string (FK souple vers `languages.code`), default `fr`

### 1c. Modifier la table `bills`
- `sent_at` timestamp nullable — horodatage de l'envoi par mail (le champ `is_send` existe mais pas la date)
- `first_reminder_sent_at` timestamp nullable
- `second_reminder_sent_at` timestamp nullable

### 1d. Modifier la table `users`
- `reminder_delay_1` int nullable — jours après l'envoi initial avant la 1re relance
- `reminder_delay_2` int nullable — jours après la 1re relance avant la 2e relance
- `reminder_message_fr` text nullable — message par défaut en français
- `reminder_message_en` text nullable — message par défaut en anglais

---

## 2. Modèles

**`Language`** — modèle simple, pas de soft delete.

**`Customer`** — ajouter `auto_reminder`, `communication_language` dans le `$fillable` + relation `language()`.

**`Bill`** — ajouter `sent_at`, `first_reminder_sent_at`, `second_reminder_sent_at` dans `$fillable` et `$casts` (datetime). Ajouter un accessor calculé `reminder_status` retournant `none | first_sent | second_sent`. Mettre à jour `sent_at` dans `BillController::sendByMail()`.

---

## 3. Mail

**`BillReminderMailable`** — nouvelle classe Mailable.
- Reçoit le `Bill`, le numéro de relance (1 ou 2) et la langue du client.
- Corps du mail : message personnalisé issu des settings de l'utilisateur (`reminder_message_fr` / `reminder_message_en`), avec le lien de paiement Stripe et le PDF de la facture en pièce jointe.
- Sujet bilingue : `"Rappel de paiement — Facture #XXX"` / `"Payment reminder — Invoice #XXX"`.

---

## 4. Commande Artisan

**`app/Console/Commands/SendBillReminders.php`**

Logique quotidienne :
1. Pour chaque utilisateur, récupérer ses settings (`reminder_delay_1`, `reminder_delay_2`).
2. Sélectionner les factures : `payment_status = 'unpaid'`, `is_cancelled = false`, `is_send = true`, client avec `auto_reminder = true`.
   > **Mis à jour (2026-12-22)** : le critère `is_paid = false` est remplacé par `payment_status = 'unpaid'` — une facture **payée partiellement** ne reçoit plus de relance (voir [paiements-partiels.md](paiements-partiels.md)).
3. **1re relance** : `sent_at + reminder_delay_1 jours <= today` ET `first_reminder_sent_at IS NULL` → envoyer + mettre à jour `first_reminder_sent_at`.
4. **2e relance** : `first_reminder_sent_at + reminder_delay_2 jours <= today` ET `second_reminder_sent_at IS NULL` → envoyer + mettre à jour `second_reminder_sent_at`.
5. Logger les envois.

Enregistrement dans `routes/console.php` : `->daily()`.

---

## 5. Backend — nouvelles routes & controller

**`BillController`** — deux nouvelles actions :
- `POST /dashboard/bills/{bill}/send-reminder/1` — envoie manuellement la 1re relance
- `POST /dashboard/bills/{bill}/send-reminder/2` — envoie manuellement la 2e relance

Les deux vérifient l'ownership (`user_id`) et mettent à jour les timestamps correspondants.
Elles refusent (422) toute facture dont `payment_status` n'est pas `unpaid` (mis à jour 2026-12-22).

**`CustomerController`** — mettre à jour `store()` et `update()` pour accepter `auto_reminder` et `communication_language`.

**`SettingsController`** — ajouter la sauvegarde de `reminder_delay_1`, `reminder_delay_2`, `reminder_message_fr`, `reminder_message_en`.

---

## 6. Frontend Vue.js

**`CustomerForm.vue`** (création/édition client)
- Toggle switch `auto_reminder`
- Select `communication_language` alimenté par les langues disponibles (`languages` table)

**`Settings/Billing.vue`** (page paramètres existante)
- Section "Relances" avec :
  - Champ int `reminder_delay_1` (ex : "Envoyer la 1re relance X jours après l'envoi de la facture")
  - Champ int `reminder_delay_2` (ex : "Envoyer la 2e relance X jours après la 1re relance")
  - Pour chaque langue (FR / EN) : textarea du message par défaut

**`BillsList.vue`** (liste des factures)
- Indicateur visuel sur chaque ligne : `●` gris (aucune relance), `●` orange (1re relance envoyée), `●` rouge (2e relance envoyée).
- Indicateur et boutons affichés uniquement pour les factures `payment_status = 'unpaid'` (mis à jour 2026-12-22).
- Deux boutons "Relance 1" / "Relance 2" :
  - Si `auto_reminder = false` ET la période n'est pas atteinte : bouton désactivé + Tooltip indiquant la date prévue d'ouverture de la période.
  - Si la période est atteinte (même sans auto_reminder) : bouton actif → déclenche l'envoi manuel.
  - Si la relance a déjà été envoyée : bouton remplacé par la date d'envoi.

---

## 7. Ordre d'exécution

| Étape | Tâche |
|---|---|
| 1 | Migrations (languages, customers, bills, users) + seeder languages |
| 2 | Modèles mis à jour |
| 3 | `BillReminderMailable` |
| 4 | Routes + actions `BillController` (envoi manuel) |
| 5 | Commande `SendBillReminders` + scheduling |
| 6 | Settings form (Billing.vue) — champs relance |
| 7 | CustomerForm.vue — auto_reminder + langue |
| 8 | BillsList.vue — indicateurs + boutons relance |

---

## 8. Évolutions

| Date | Évolution |
|---|---|
| 2026-12-22 | Paiements partiels : plus aucune relance (auto ou manuelle) dès qu'un paiement est enregistré — voir [paiements-partiels.md](paiements-partiels.md) |
