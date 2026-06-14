## Présentation de l'application

Cette application est une **Single Page Application** combinant un site vitrine professionnel et un **SaaS de gestion pour travailleurs autonomes**, accessible sur abonnement Stripe.

### Fonctionnalités principales

- **Frontoffice** (public) :
  - Présentation du profil (sections éditables : Hero, Formation, Compétences, Expériences, Loisirs, TJM).
  - Formulaire de contact.
  - Prise de rendez-vous avec génération automatique d'une invitation **Google Meet**.
  - Génération du **CV au format PDF**.

- **Abonnement** :
  - Page de tarification avec deux plans : **Starter 9 $/mois** et **Starter 90 $/an**.
  - Checkout et portail de gestion via **Stripe**.

- **Backoffice** (réservé aux abonnés) :
  - Gestion des **clients** : créer, modifier, supprimer.
  - Création de **factures** : export PDF, envoi par email avec génération automatique d'un **lien de paiement Stripe**.
  - Marquage automatique des factures comme payées via webhook Stripe.
  - Export **CSV** des factures par année.
  - **Gestionnaire de projets et tâches**.
  - Tableau de bord : ventes par année et par mois.

### Multi-tenancy

Chaque utilisateur abonné gère ses propres clients, factures et projets de façon isolée.

### Exemple en ligne

[https://clementtribouillard.com](https://clementtribouillard.com)

### Aperçu visuel

Captures d'écran disponibles sur [https://clementtribouillard.com/screenshoots](https://clementtribouillard.com/screenshoots).

![Frontoffice - Hero](./public/screenshoots/001_frontoffice_hero.png)
![Frontoffice - Prendre rendez-vous avec Google Meet](./public/screenshoots/002_frontoffice_meet.png)
![Backoffice - Dashboard](./public/screenshoots/101_backoffice_dashboard.png)

---

## Développement

```bash
# Créer le fichier .env à la racine du projet
composer run dev
```

### Variables d'environnement Stripe

Ajouter dans `.env` :

```env
STRIPE_KEY=pk_live_...
STRIPE_SECRET=sk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...
CASHIER_CURRENCY=cad
CASHIER_CURRENCY_LOCALE=fr_CA
STRIPE_PRICE_STARTER_MONTHLY=price_...
STRIPE_PRICE_STARTER_ANNUAL=price_...
```

Créer les deux prix dans le [dashboard Stripe](https://dashboard.stripe.com), puis configurer les webhooks vers :
- `POST /api/stripe/webhook` — paiement de factures
- `POST /api/stripe/cashier-webhook` — gestion des abonnements

---

## Déploiement en production

```bash
npm install
npm run build
php artisan migrate
```

Sans accès SSH, utiliser le workflow GitHub Actions : `.github/workflows/deploy.yml`.
