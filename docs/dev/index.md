# Documentation technique

Documentation destinée aux développeurs et aux agents IA.

## Vue d’ensemble

- [Architecture](architecture) : stack, architecture générale, CQRS et repositories.
- [Contextes bornés et calculs](contextes) : Auth, Person, Expense, Billing, Admin, SharedKernel et calculs principaux.
- [API](api) : routes API principales.
- [Frontend](frontend) : clients API, système visuel, stores Pinia et vues.
- [Docker Compose et commandes](docker) : services, volumes, environnement et commandes Task.
- [Tests et qualité](tests-et-qualite) : tests et analyse qualité.
- [CI/CD](ci-cd) : workflows GitHub Actions.
- [Sécurité](securite) : authentification, ownership, abonnement, données sensibles et secrets.

## Déploiement

- [Déploiement en production](deploiement/deployment) : Dokploy, release, variables, secrets et rollback.
- [Déployer en production (modèle Symfony Docker)](deploiement/production) : tutoriel générique du modèle.

## Docker (modèle Symfony Docker)

- [Options de build](docker/options), [TLS](docker/tls), [Xdebug](docker/xdebug), [MySQL](docker/mysql), [Alpine](docker/alpine).
- [Projet existant](docker/existing-project), [Services supplémentaires](docker/extra-services), [Mise à jour](docker/updating), [Dépannage](docker/troubleshooting).

## Contribuer

- [Conventions et ajout d’une fonctionnalité](contribuer/conventions)
- Agents IA : [Agents de codage en conteneur](contribuer/agents-ia/agents), [Workflow](contribuer/agents-ia/ai-agent-workflow), [Agent Dev](contribuer/agents-ia/ai-dev-agent), [Agent Review](contribuer/agents-ia/ai-review-agent), [Checklist de review](contribuer/agents-ia/ai-review-checklist).

## Produit

- [Feuille de route](produit/roadmap)
- [Règles métier](produit/regles-metier)
