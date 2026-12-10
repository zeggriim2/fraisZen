# Docker Compose et commandes

## Docker Compose

### Services

- `php` : application Symfony servie par FrankenPHP ;
- `database` : MySQL 8 ;
- `node` : environnement Node 22 pour Vite et le typecheck frontend ;
- `mailer` : Mailpit en environnement de développement via `compose.override.yaml`.

### Volumes

- `caddy_data` et `caddy_config` pour Caddy/FrankenPHP ;
- `database_data` pour MySQL ;
- `node_modules` pour isoler les dépendances frontend du bind mount ;
- `receipts_data` pour les justificatifs.

### Environnement

Les variables importantes incluent :

- `APP_ENV` ;
- `APP_SECRET` ;
- `DATABASE_URL` ;
- `DEFAULT_URI` ;
- `APP_SHARE_DIR` ;
- `JWT_SECRET_KEY`, `JWT_PUBLIC_KEY`, `JWT_PASSPHRASE` ;
- `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET`, `STRIPE_PRICE_ID_MONTHLY`, `STRIPE_PRICE_ID_YEARLY` ;
- `ORS_API_KEY` pour les services de distance/adresse quand configurés.

Aucun secret ne doit être commité. Les fichiers `.env` locaux et secrets réels restent hors versionnement.

## Commandes Task utiles

Toutes les commandes projet doivent passer par `task`.

```bash
task start              # build des images puis démarrage
task up                 # démarrage sans rebuild
task down               # arrêt des conteneurs
task logs               # logs Docker Compose
task bash               # shell bash dans le conteneur php
task sh                 # shell sh dans le conteneur php
task vendor             # composer install depuis le conteneur php
task composer -- ...    # commande Composer dans le conteneur php
task sf -- ...          # commande Symfony bin/console dans le conteneur php
task cc                 # clear cache
task fixtures           # reset DB + migrations + fixtures
task test               # tests unitaires Pest
task test-browser       # tests browser Pest/Playwright
task typecheck          # TypeScript via le service node
task analyse            # lint + PHPStan + Psalm + TypeScript + Hadolint + Actionlint
task docs               # site VitePress en local (hors Docker : guide + doc technique)
task docs:build         # build public (DOCS_PUBLIC=1) + garde-fou check:public (hors Docker)
task docs:captures      # régénère les captures du guide (suppose task up, task fixtures et le frontend lancé)
```

