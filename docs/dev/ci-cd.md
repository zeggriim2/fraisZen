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
- `Docs` : installe les dépendances de `docs/`, lance les tests, crée des captures factices (`npm run captures:placeholders` : les captures sont git-ignorées, des fichiers vides suffisent à Vite), construit le site complet (`npm run build`) puis le site public (`npm run build:public`) et vérifie le garde-fou (`npm run check:public` : aucun fichier ni contenu de `dev/` ou `superpowers/` dans le site public) ;
- `Lint` : lance Super-Linter avec plusieurs validateurs désactivés pour éviter les doublons ou contrôles non configurés.

Le déploiement production (`cd-prod.yml`) est déclenché par un tag `v*` : build de l’image `frankenphp_prod`, publication vers GHCR, puis appel de l’API Dokploy qui redéploie le service Compose à partir de `compose.vps.yaml`. Voir [Déploiement en production](deploiement/deployment.md).

### Job `captures` du CD production

Avant le build de l'image, `cd-prod.yml` exécute le job `captures` (`build` en dépend via `needs`) :

1. création d'un `.env` factice, installation de Composer et démarrage de la pile de dev (`docker compose up -d --wait`) ;
2. chargement des migrations et des fixtures, attente du frontend Vite sur `:5173` ;
3. installation de Chromium et prise des captures Playwright (`npm run captures`) ;
4. `npm run check:captures` (toute capture référencée par le guide existe) et refus des fichiers PNG vides ;
5. envoi des captures en artefact `captures`, repris par le job `build` (étape `docs_builder` du Dockerfile).

Un échec à n'importe quelle étape arrête la release : l'image n'est ni construite ni déployée. Pour un correctif urgent, le lancement manuel (`workflow_dispatch`) propose l'entrée `reuse_captures`, qui reprend `captures.zip` de la dernière release au lieu de relancer la pile.

