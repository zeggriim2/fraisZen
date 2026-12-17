# FraisZen — Frais réels d'impôt, sans la prise de tête

[![CI](https://github.com/zeggriim2/fraisZen/actions/workflows/ci.yaml/badge.svg)](https://github.com/zeggriim2/fraisZen/actions/workflows/ci.yaml)
[![CD — Production](https://github.com/zeggriim2/fraisZen/actions/workflows/cd-prod.yml/badge.svg)](https://github.com/zeggriim2/fraisZen/actions/workflows/cd-prod.yml)
[![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php)](https://www.php.net)
[![Symfony 8](https://img.shields.io/badge/Symfony-8.0-black?logo=symfony)](https://symfony.com)
[![Vue 3](https://img.shields.io/badge/Vue-3-4FC08D?logo=vue.js)](https://vuejs.org)

**FraisZen** est une application web qui aide les salariés français à déclarer leurs frais professionnels réels aux impôts. Elle calcule automatiquement les indemnités kilométriques, suit les dépenses du quotidien et génère les documents nécessaires à la déclaration de revenus.

> Chaque année, des milliers de salariés laissent de l'argent sur la table en optant par défaut pour l'abattement forfaitaire de 10 %. FraisZen vous dit si les frais réels sont plus avantageux — et fait les calculs à votre place.

---

## Documentation

- [Guide utilisateur](https://fraiszen.zeggriim.fr/aide/) — prise en main, saisie des frais, justificatifs, récapitulatif et déclaration (sources dans `docs/guide/`). La feuille de route est dans [docs/dev/produit/](docs/dev/produit/).
- [Documentation technique](docs/dev/) — architecture, stack, API, Docker, qualité, sécurité et conventions de contribution.
- [Déploiement en production](docs/dev/deploiement/deployment.md) — Dokploy, process de release, variables, secrets, rollback et opérations courantes.

---

## Fonctionnalités

### Saisie des dépenses
- **Trajets domicile–travail** — barème kilométrique officiel (3 à 7 CV fiscaux), voiture ou moto, avec majoration +20 % pour les véhicules électriques
- **Télétravail** — déduction forfaitaire par jour (2,70 €/jour en 2025)
- **Péages, repas professionnels, parking** — saisie manuelle ou import automatique depuis un relevé bancaire CSV
- **Trajets récurrents (favoris)** — définissez vos trajets habituels en une fois, réutilisez-les en un clic
- **Calcul de distance automatique** — saisissez les adresses, la distance est calculée via OpenRouteService
- **Génération en masse** — créez des dizaines de trajets récurrents en quelques secondes via le générateur calendaire

### Analyse & intelligence
- **Seuil de rentabilité** — comparaison automatique frais réels vs forfait 10 % avec indication du gain fiscal
- **Comparaison inter-annuelle** — visualisez l'évolution de vos déductions sur 5 ans
- **Foyer fiscal multi-personnes** — gérez les dépenses de plusieurs membres du foyer depuis un seul compte

### Export & déclaration
- **Export PDF formaté** — document prêt à joindre à votre dossier, avec barème appliqué et récapitulatif par catégorie
- **Export CSV** — fichier compatible Excel avec le détail de chaque trajet
- **Aide Cerfa 2042** — affichage direct de la case à renseigner (1AK ou 1BK selon le déclarant)

### Administration
- Interface d'administration dédiée (gestion des utilisateurs, export global)
- Abonnement via Stripe avec gestion automatique des accès

---

## Stack technique

| Couche | Technologies |
|--------|-------------|
| **Backend** | PHP 8.5 · Symfony 8 · FrankenPHP (Caddy) · Doctrine ORM 3 · MySQL 8 |
| **Frontend** | Vue 3 (Composition API) · Vite · Pinia · Tailwind CSS · TypeScript |
| **Architecture** | DDD + CQRS (command.bus / query.bus via Symfony Messenger) |
| **Tests** | Pest PHP (unit) · Playwright (browser) |
| **CI/CD** | GitHub Actions → Docker image (GHCR) → déploiement Dokploy sur tag |
| **PDF** | dompdf · templates Twig |
| **Auth** | JWT (LexikJWTAuthenticationBundle) · reset password |
| **Paiement** | Stripe (webhooks · SubscriptionMiddleware) |

---

## Démarrage rapide (développement)

### Prérequis

- [Docker](https://www.docker.com/) + Docker Compose v2.10+
- [Task](https://taskfile.dev/) 3+ (`brew install go-task`) — lanceur de commandes du projet (`task --list`)
- [Node.js](https://nodejs.org/) 20+ (pour le frontend en dehors de Docker)

### Installation

```bash
# 1. Cloner le dépôt
git clone git@github.com:zeggriim2/fraisZen.git
cd fraisZen

# 2. Construire les images et démarrer les conteneurs
task start

# 3. Charger les données de test
task fixtures

# 4. Démarrer le serveur de développement frontend (dans un autre terminal)
cd frontend && npm install && npm run dev
```

L'application est accessible sur **https://localhost** (certificat TLS auto-signé).

### Comptes de test

| Email | Mot de passe | Rôle | Abonnement |
|-------|-------------|------|-----------|
| `admin@fraisreel.fr` | `Admin1234!` | Admin | actif |
| `alice@example.com` | `Test1234!` | Utilisateur | actif |
| `bob@example.com` | `Test1234!` | Utilisateur | actif |
| `carol@example.com` | `Test1234!` | Utilisateur | aucun (→ 402) |

---

## Commandes disponibles

```bash
task start          # build + démarrage des conteneurs
task up             # démarrage sans rebuild
task down           # arrêt des conteneurs
task logs           # logs en temps réel
task bash           # shell dans le conteneur FrankenPHP

task fixtures       # reset BDD + jeu de données complet
task cc             # vider le cache Symfony
task sf -- ...      # exécuter une commande bin/console
task composer -- ... # exécuter une commande composer

task test           # tests unitaires Pest
task test-browser   # tests Playwright (navigateur)
task analyse        # lint + PHPStan + Psalm + TypeScript + Dockerfile
```

---

## Architecture

Le projet suit une architecture **DDD + CQRS** avec des contextes bornés indépendants.

```
src/
├── Auth/           # JWT, inscription, reset password
├── Person/         # Agrégat Person (lié à un User)
├── Expense/        # Toutes les dépenses + export PDF/CSV
│   ├── Domain/     # Entités, Value Objects, barème kilométrique
│   ├── Application/
│   │   ├── Command/   # Handlers write (créer, modifier, supprimer)
│   │   └── Query/     # Handlers read (résumé, liste)
│   └── Infrastructure/
│       ├── Http/      # Contrôleurs minces (→ bus)
│       └── Persistence/  # Repositories Doctrine
├── Billing/        # Stripe, SubscriptionMiddleware
├── Admin/          # Dashboard admin
└── SharedKernel/   # CommandBusInterface, QueryBusInterface
```

**Hiérarchie des dépenses (Single Table Inheritance) :**
`Expense` (base) → `TravelExpense` · `RemoteWorkExpense` · `TollExpense` · `MealExpense` · `ParkingExpense`

---

## Tests

```bash
task test              # tests unitaires (Pest)
task test-browser      # tests navigateur (Playwright)
task analyse           # analyse statique complète
```

La CI vérifie à chaque push : PHP CS Fixer · PHPStan (niveau 5) · Psalm · TypeScript · Hadolint · tests Pest · tests Playwright.

---

## Déploiement

<a href="https://zeggriim2.github.io/fraisZen/">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/schema/apercu-sombre.gif">
    <img src="docs/schema/apercu-clair.gif" alt="Schéma animé : un commit part du poste de travail, passe par une pull request, develop, une branche de release, main et un tag, puis GitHub Actions construit l'image et Dokploy la déploie sur le VPS.">
  </picture>
</a>

[Ouvrir le schéma interactif](https://zeggriim2.github.io/fraisZen/) : lecture étape par étape, rôle et fichiers de configuration de chaque outil.

La production (**https://fraiszen.zeggriim.fr**) tourne sur un VPS piloté par [Dokploy](https://docs.dokploy.com/).
Le déploiement est déclenché automatiquement par un tag Git sur `main` (`v` minuscule) :

```bash
git tag v1.x.x && git push origin v1.x.x
```

Le workflow GitHub Actions construit l'image Docker, la pousse sur GitHub Container Registry (`ghcr.io`) puis appelle l'API Dokploy, qui redéploie le service à partir de `compose.vps.yaml`. Les migrations s'exécutent au démarrage du conteneur.

Process complet (release, variables, secrets, rollback, accès BDD, admin) : [docs/dev/deploiement/deployment.md](docs/dev/deploiement/deployment.md).

---

## Licence

MIT — voir [LICENSE](LICENSE).
