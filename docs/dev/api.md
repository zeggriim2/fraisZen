# API

## Routes API principales

### Auth

| Méthode | Route | Description |
|---|---|---|
| POST | `/api/auth/login` | Connexion JWT |
| POST | `/api/auth/register` | Inscription |
| GET | `/api/auth/me` | Profil courant |
| PATCH | `/api/auth/me` | Mise à jour profil. Si l’email change, la réponse contient un nouveau `token` : l’ancien n’est plus valable |
| PATCH | `/api/auth/me/password` | Mise à jour mot de passe |
| DELETE | `/api/auth/me` | Suppression du compte |
| POST | `/api/auth/forgot-password` | Demande de reset password |
| POST | `/api/auth/reset-password` | Exécution du reset password |

### Personnes et trajets favoris

| Méthode | Route | Description |
|---|---|---|
| GET | `/api/persons` | Liste des personnes |
| POST | `/api/persons` | Création d’une personne |
| GET | `/api/persons/{id}` | Détail d’une personne |
| PUT | `/api/persons/{id}` | Mise à jour d’une personne |
| DELETE | `/api/persons/{id}` | Suppression d’une personne |
| GET | `/api/persons/{personId}/favorite-routes` | Liste des trajets favoris |
| POST | `/api/persons/{personId}/favorite-routes` | Création d’un trajet favori |
| PUT | `/api/persons/{personId}/favorite-routes/{id}` | Mise à jour d’un trajet favori |
| DELETE | `/api/persons/{personId}/favorite-routes/{id}` | Suppression d’un trajet favori |

### Dépenses

| Méthode | Route | Description |
|---|---|---|
| GET | `/api/expenses` | Liste des dépenses filtrée par période et personne |
| POST | `/api/expenses` | Création d’une dépense |
| PATCH | `/api/expenses/{id}` | Mise à jour d’une dépense |
| DELETE | `/api/expenses/{id}` | Suppression d’une dépense |
| POST | `/api/expenses/bulk-travel` | Création en masse de trajets |
| GET | `/api/expenses/summary` | Résumé annuel JSON |
| GET | `/api/expenses/summary/pdf` | Export PDF |
| GET | `/api/expenses/summary/csv` | Export CSV |
| GET | `/api/expenses/distance` | Calcul de distance |
| GET | `/api/expenses/fiscal-config/{year}` | Valeurs fiscales annuelles utilisées par les dépenses |
| GET | `/api/baremes/{year}` | Barème kilométrique public pour une année |
| POST | `/api/expenses/{id}/receipt` | Upload justificatif parking |
| GET | `/api/expenses/{id}/receipt` | Téléchargement justificatif parking |
| DELETE | `/api/expenses/{id}/receipt` | Suppression justificatif parking |

### Billing

| Méthode | Route | Description |
|---|---|---|
| POST | `/api/billing/checkout` | Création session checkout Stripe ; 409 si l’abonnement est déjà `active` ou `past_due` |
| POST | `/api/billing/portal` | Création session portail client Stripe |
| POST | `/api/billing/webhook` | Réception webhooks Stripe |

### Admin

Les routes admin sont préfixées par `/api/admin/` et protégées par `ROLE_ADMIN`. Elles couvrent les utilisateurs, les statistiques, la configuration fiscale et les barèmes kilométriques.

`GET /api/admin/users` accepte `search` (email), `page` (20 comptes par page) et `status`. `status=none` renvoie les comptes sans abonnement (statut `null`), distincts de `status=inactive`.

### Jours fériés

`/api/public-holidays/{year}` expose les jours fériés d’une année via le `SharedKernel`.

