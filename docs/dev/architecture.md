# Architecture

Cette documentation décrit l’organisation technique réelle du dépôt FraisZen pour les développeurs et agents IA.

## Stack

### Backend

- PHP 8.5
- Symfony 8
- FrankenPHP, basé sur Caddy, comme serveur applicatif
- Doctrine ORM 3 avec MySQL 8
- Symfony Messenger pour les bus CQRS
- LexikJWTAuthenticationBundle pour l’authentification JWT
- Symfony Reset Password Bundle pour la réinitialisation de mot de passe
- dompdf pour les exports PDF
- Stripe PHP SDK pour les abonnements et webhooks

### Frontend

- Vue 3 avec Composition API et composants `<script setup>`
- Vite
- Pinia
- Vue Router
- Tailwind CSS
- TypeScript
- Axios

### Infrastructure locale

Le développement local passe par Docker Compose. Les commandes projet sont exposées par le `Taskfile.yml` et doivent être lancées via `task`.

## Architecture générale

Le backend suit une organisation DDD + CQRS par contextes bornés.

```text
src/
  Auth/
  Person/
  Expense/
  Billing/
  Admin/
  SharedKernel/
```

Chaque contexte métier est organisé autour de trois couches :

```text
Domain/          Entités, value objects, enums, services métier, interfaces de repository
Application/     Commands, queries, handlers, DTO applicatifs
Infrastructure/  Contrôleurs HTTP, repositories Doctrine, services externes
```

Règle de conception : les contrôleurs restent minces et délèguent aux bus de commande ou de requête. La logique métier doit rester dans le domaine ou les handlers applicatifs.

## CQRS et bus Messenger

La configuration Messenger définit deux bus :

```yaml
framework:
  messenger:
    default_bus: command.bus
    buses:
      command.bus:
        middleware:
          - doctrine_transaction
      query.bus: ~
```

Les interfaces applicatives sont liées à Messenger dans `config/services.yaml` :

- `CommandBusInterface` → `MessengerCommandBus` ;
- `QueryBusInterface` → `MessengerQueryBus`.

Les handlers sont tagués automatiquement :

- `CommandHandlerInterface` sur `command.bus` ;
- `QueryHandlerInterface` sur `query.bus`.

Les commandes modifient l’état et passent par le bus de commande. Les requêtes retournent des données et passent par le bus de requête.

## Repositories Doctrine

Les interfaces de repositories sont définies dans le domaine, puis liées à des implémentations Doctrine dans `config/services.yaml`.

Exemples :

- `PersonRepositoryInterface` → `DoctrinePersonRepository` ;
- `ExpenseRepositoryInterface` → `DoctrineExpenseRepository` ;
- `UserRepositoryInterface` → `DoctrineUserRepository` ;
- `FiscalConfigRepositoryInterface` → `DoctrineFiscalConfigRepository`.

Cette séparation garde le domaine indépendant de Doctrine.

