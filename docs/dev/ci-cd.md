# CI/CD

## CI/CD GitHub Actions

Le workflow CI est `.github/workflows/ci.yaml`.

Il se déclenche sur :

- `push` vers `main` ;
- `pull_request` ;
- `workflow_dispatch`.

Jobs principaux :

- `Tests Backend` : prépare un environnement CI, installe Composer et lance Pest sur `tests/Unit/` ;
- `Code Quality` : installe les dépendances PHP et frontend, chauffe le cache Symfony, lance PHP CS Fixer, PHPStan, Psalm et TypeScript ;
- `Lint` : lance Super-Linter avec plusieurs validateurs désactivés pour éviter les doublons ou contrôles non configurés.

Le déploiement production (`cd-prod.yml`) est déclenché par un tag `v*` : build de l’image `frankenphp_prod`, publication vers GHCR, puis appel de l’API Dokploy qui redéploie le service Compose à partir de `compose.vps.yaml`. Voir [Déploiement en production](deploiement/deployment.md).

