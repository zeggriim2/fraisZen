# Déploiement en production (Dokploy)

FraisZen tourne en production sur **https://fraiszen.zeggriim.fr**, hébergé sur un VPS Hostinger piloté par
[Dokploy](https://docs.dokploy.com/) (Traefik intégré, certificats Let's Encrypt automatiques).

> `docs/dev/deploiement/production.md` est le tutoriel générique du template symfony-docker ; il ne décrit pas cette infrastructure.

## Vue d'ensemble

```
git tag vX.Y.Z && git push origin vX.Y.Z
  │
  ├─ GitHub Actions (.github/workflows/cd-prod.yml)
  │    ├─ job build  : image cible frankenphp_prod → ghcr.io/zeggriim2/fraiszen-app
  │    │                tags : sha-<commit>, vX.Y.Z, latest
  │    ├─ job deploy : POST $DOKPLOY_URL/api/compose.deploy  (env GitHub « production »)
  │    └─ job release : Release GitHub vX.Y.Z (changelog de la PR release/vX.Y.Z + notes générées), marquée Latest
  │
  └─ Dokploy (service Compose « fraiszen » du projet « FraisZen »)
       ├─ relit compose.vps.yaml depuis la branche main du dépôt
       ├─ tire l'image :latest (pull_policy: always)
       └─ redémarre php ; database (MySQL 8) et ses volumes sont conservés
            └─ entrypoint : attente BDD → doctrine:migrations:migrate → cache:warmup
```

| Élément | Valeur |
|---|---|
| Application | https://fraiszen.zeggriim.fr |
| Interface Dokploy | https://dokploy.zeggriim.fr (2FA) |
| VPS | `srv1760866.hstgr.cloud` — 187.127.234.108 (pare-feu : 22/80/443 uniquement) |
| Image | `ghcr.io/zeggriim2/fraiszen-app` (publique) |
| Fichier compose de prod | `compose.vps.yaml` |

## Faire une release

1. Les fonctionnalités et correctifs passent par des PR vers `develop`.
2. Release : branche `release/vX.Y.Z` → PR vers `main` → merge. Rédiger le changelog dans la description de la PR,
   sous un titre `## vX.Y.Z` : c'est lui qui devient le texte de la Release GitHub.
   Merger avec **« Create a merge commit »**, jamais en squash ni en rebase : sinon `develop` ne contient plus
   l'historique de `main`, et chaque PR de release suivante entre en conflit (`gh pr merge <n> --merge`).
3. Tag sur `main` — **`v` minuscule**, le workflow ne se déclenche que sur `v*` :

   ```bash
   git switch main && git pull
   git tag vX.Y.Z && git push origin vX.Y.Z
   ```

4. Suivre le run « CD — Production » dans l'onglet Actions. Le job `deploy` affiche la réponse de Dokploy
   (`HTTP 200 … "Deployment queued"`) ; le déploiement lui-même se suit dans Dokploy → service `fraiszen` → **Deployments**.
5. Une fois le déploiement déclenché, le job `release` crée la **Release GitHub** `vX.Y.Z` (page Releases du dépôt),
   marquée « Latest ». Un tag seul n'apparaît pas dans cette page : c'est ce job qui l'y ajoute.
   Si la Release existe déjà, le job ne fait rien ; sans PR `release/vX.Y.Z`, seules les notes générées sont utilisées.

Le site renvoie des 404 pendant ~15-20 s au redémarrage, le temps du healthcheck du conteneur `php`.

## Configuration Dokploy (déjà en place)

Service **Compose** `fraiszen` (type Docker Compose) :

| Réglage | Valeur |
|---|---|
| Provider | Git — `https://github.com/zeggriim2/fraisZen.git` |
| Branch | `main` |
| Compose Path | `./compose.vps.yaml` |
| Autodeploy | désactivé (le déploiement est déclenché par la release) |
| Domains | **vide** : domaine, HTTPS, redirection et en-têtes de sécurité sont des labels Traefik dans `compose.vps.yaml` |
| Isolated Deployment | **désactivé** (le service `php` doit rester sur `dokploy-network`) |

## Variables d'environnement

Les variables applicatives vivent **uniquement dans Dokploy** (service `fraiszen` → onglet **Environment**),
jamais dans le dépôt ni dans GitHub.

| Variable | Rôle / origine |
|---|---|
| `SERVER_NAME_PUBLIC` | `fraiszen.zeggriim.fr` (domaine Traefik, `DEFAULT_URI`, `TRUSTED_HOSTS`, Mercure) |
| `APP_SECRET`, `CADDY_MERCURE_JWT_SECRET` | `openssl rand -hex 32` |
| `JWT_PASSPHRASE` | `openssl rand -hex 24` — protège les clés JWT générées au 1er démarrage (volume `jwt_keys`) |
| `MYSQL_DATABASE`, `MYSQL_USER` | `fraiszen` |
| `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD` | `openssl rand -hex 24` — **figés au 1er démarrage de MySQL** : les changer ensuite casse la connexion |
| `STRIPE_SECRET_KEY`, `STRIPE_PUBLISHABLE_KEY` | Stripe → Developers → API keys |
| `STRIPE_PRICE_ID_MONTHLY`, `STRIPE_PRICE_ID_YEARLY` | Stripe → Product catalog → ID des prix |
| `STRIPE_WEBHOOK_SECRET` | Stripe → Webhooks → endpoint `https://fraiszen.zeggriim.fr/api/billing/webhook` → Signing secret |
| `ORS_API_KEY` | openrouteservice.org → Dashboard |
| `PHP_IMAGE` *(optionnelle)* | défaut `ghcr.io/zeggriim2/fraiszen-app:latest` ; sert au rollback (voir plus bas) |

Toute nouvelle variable lue par l'application doit être ajoutée **à la fois** dans `compose.vps.yaml`
(bloc `environment` du service `php`) et dans Dokploy.

## Secrets GitHub

Environnement GitHub **`production`** — uniquement ce qu'il faut pour déclencher Dokploy :

| Secret | Valeur |
|---|---|
| `DOKPLOY_URL` | `https://dokploy.zeggriim.fr` |
| `DOKPLOY_API_KEY` | Dokploy → Profile → API / CLI → Generate |
| `DOKPLOY_COMPOSE_ID` | identifiant du service, en fin d'URL de sa page Dokploy (≠ appName `fraiszen-fraiszen-…`) |

## Migrations

Elles s'exécutent automatiquement au démarrage du conteneur `php` (`frankenphp/docker-entrypoint.sh`),
dès que `DATABASE_URL` est définie. Ne jamais modifier une migration déjà déployée : en créer une nouvelle.

Vérifier l'état en production :

```bash
ssh root@187.127.234.108 'docker exec $(docker ps -q -f label=com.docker.compose.service=php -f name=fraiszen) php bin/console doctrine:migrations:status'
```

## Opérations courantes

**Logs** — Dokploy → service `fraiszen` → onglet **Logs**, ou :

```bash
ssh root@187.127.234.108 'docker logs --tail 100 -f $(docker ps -q -f label=com.docker.compose.service=php -f name=fraiszen)'
```

**Redéployer sans release** — bouton **Deploy** dans Dokploy (même image `:latest`), ou relancer le workflow
« CD — Production » en `workflow_dispatch` (reconstruit l'image depuis la branche choisie).

**Rollback** — dans l'onglet Environment de Dokploy, ajouter `PHP_IMAGE=ghcr.io/zeggriim2/fraiszen-app:vX.Y.Z`
(ou `:sha-<commit>`), puis **Deploy**. Retirer la variable pour revenir à `:latest`.
Attention : une migration déjà appliquée n'est pas annulée par un rollback d'image.

**Accès à la base** — MySQL n'est exposé que sur le réseau interne du compose. Accès par tunnel SSH vers l'IP
interne du conteneur `database` (elle change à chaque redéploiement) :

```bash
IP=$(ssh root@187.127.234.108 "docker inspect -f '{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' \$(docker ps -q -f label=com.docker.compose.service=database -f name=fraiszen)")
ssh -N -L 127.0.0.1:3307:$IP:3306 root@187.127.234.108
```

Puis un client MySQL sur `127.0.0.1:3307` avec `MYSQL_USER` / `MYSQL_PASSWORD`.
(Le poste du mainteneur dispose de la commande `vps-db` qui fait la même chose.)

**Créer un admin** — commande interactive (email + mot de passe masqué), refuse un email existant :

```bash
ssh -t root@187.127.234.108 'docker exec -it $(docker ps -q -f label=com.docker.compose.service=php -f name=fraiszen) php bin/console app:create-admin'
```

Promouvoir un compte existant : ajouter `ROLE_ADMIN` à la colonne JSON `user.roles` (et `subscription_status = 'active'`
si besoin), puis se reconnecter — les rôles sont figés dans le JWT à la connexion.

## Limites connues

- **`MAILER_DSN` non défini en production** : l'envoi d'emails (réinitialisation de mot de passe) échoue.
  À ajouter dans `compose.vps.yaml` et Dokploy avec un fournisseur SMTP.
- **Sauvegardes MySQL** : pas encore configurées (prévu : sauvegarde planifiée vers un stockage S3).
- `DATABASE_URL` déclare `serverVersion=8.0` alors que l'image est MySQL 8.4 (avertissement de dépréciation Doctrine, sans impact).
