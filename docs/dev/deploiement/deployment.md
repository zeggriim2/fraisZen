# Déploiement en production (Dokploy)

FraisZen tourne en production sur **https://fraiszen.zeggriim.fr**, hébergé sur un VPS Hostinger piloté par
[Dokploy](https://docs.dokploy.com/) (Traefik intégré, certificats Let's Encrypt automatiques).

> `docs/dev/deploiement/production.md` est le tutoriel générique du template symfony-docker ; il ne décrit pas cette infrastructure.

## Vue d'ensemble

```
git tag vX.Y.Z && git push origin vX.Y.Z
  │
  ├─ GitHub Actions (.github/workflows/cd-prod.yml)
  │    ├─ job captures : pile de dev + fixtures + Playwright → artefact `captures` (32 PNG du guide)
  │    ├─ job build  : (needs captures) image cible frankenphp_prod → ghcr.io/zeggriim2/fraiszen-app
  │    │                tags : sha-<commit>, vX.Y.Z, latest
  │    ├─ job deploy : POST $DOKPLOY_URL/api/compose.deploy  (env GitHub « production »)
  │    └─ job release : Release GitHub vX.Y.Z (changelog de la PR release/vX.Y.Z + notes générées), marquée Latest,
  │                     avec l'archive captures.zip en pièce jointe
  │
  └─ Dokploy (service Compose « fraiszen » du projet « FraisZen »)
       ├─ relit compose.vps.yaml depuis la branche main du dépôt
       ├─ tire l'image :latest (pull_policy: always)
       └─ redémarre php ; database (MySQL 8) et ses volumes sont conservés
            └─ entrypoint : with-secrets (secrets Infisical) → attente BDD → doctrine:migrations:migrate → cache:warmup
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

### Captures du guide

Le guide utilisateur (servi sous `/aide/`) illustre ses pages avec des captures d'écran qui ne sont **pas versionnées**
(`docs/public/captures/` est ignoré par git). Le job `captures` les régénère à chaque release :

1. démarre la pile de dev (`docker compose up -d --wait`), recharge les fixtures, attend le serveur Vite (`:5173`) ;
2. installe Chromium, lance `npm run captures` puis `npm run check:captures` (chaque image citée par le guide doit exister) ;
3. publie le dossier en artefact de workflow `captures`.

`build` dépend de ce job : il télécharge l'artefact dans `docs/public/captures/` avant `docker build`, et l'étape
`docs_builder` du Dockerfile intègre les images au site. **Si une capture échoue, la release s'arrête avant le build
et le déploiement.** Le job `release` joint enfin l'archive `captures.zip` à la Release GitHub.

**`reuse_captures`** — entrée booléenne (défaut `false`) du lancement manuel du workflow « CD — Production »
(Actions → Run workflow). Cochée, le job `captures` ne démarre pas la pile : il reprend le `captures.zip` de la
**dernière release** (celle marquée Latest) et le décompresse. À réserver aux correctifs urgents, quand la pile ou
Playwright est en panne et que le guide n'a pas changé : les captures sont celles de la release précédente, et
`check:captures` échoue si une page du guide cite une image absente de l'archive. Elle échoue aussi (message explicite)
si la dernière release n'a pas encore de `captures.zip`, ce qui est le cas de toute release antérieure à ce changement.

**Construire l'image en local** (`docker build --target frankenphp_prod .`, `compose.prod.yaml`) : l'étape `docs_builder`
échoue si une capture citée par le guide manque (les captures sont git-ignorées). Deux options, depuis `docs/` :
`task docs:captures` pour de vraies captures (pile de dev et fixtures requises), ou `npm run captures:placeholders`
pour créer des fichiers vides (jamais écrasés) quand les images n'ont pas d'importance. Ces fichiers vides ne doivent
jamais partir en production : le Dockerfile ne les crée volontairement pas, seul le job `captures` fournit les vraies images.
La CI des PR utilise ce même script avant de construire le guide.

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

Deux emplacements, jamais le dépôt ni GitHub :

- **Infisical** (https://vault.zeggriim.fr, projet FraisZen, environnement `prod`) : les secrets applicatifs,
  injectés au démarrage du conteneur `php` (voir [Secrets (Infisical)](#secrets-infisical)) ;
- **Dokploy** (service `fraiszen` → onglet **Environment**) : ce qui doit être connu avant le démarrage du conteneur
  ou partagé avec MySQL, et l'accès à Infisical.

Tant que les variables `INFISICAL_*` ne sont pas renseignées dans Dokploy, l'image fonctionne en **repli** : tous les
secrets sont lus dans Dokploy comme avant (mêmes noms, Mercure compris sous le nom `CADDY_MERCURE_JWT_SECRET`).

### Dans Dokploy

| Variable | Rôle / origine |
|---|---|
| `SERVER_NAME_PUBLIC` | `fraiszen.zeggriim.fr` (domaine Traefik, `DEFAULT_URI`, `TRUSTED_HOSTS`, Mercure). Lu par les labels Traefik au moment où Dokploy lit le compose, avant tout démarrage : ne peut pas venir d'Infisical |
| `MYSQL_DATABASE`, `MYSQL_USER` | `fraiszen` |
| `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD` | `openssl rand -hex 24` — **figés au 1er démarrage de MySQL** : les changer ensuite casse la connexion |
| `INFISICAL_UNIVERSAL_AUTH_CLIENT_ID` | Infisical → Machine Identity `fraiszen-prod` → Universal Auth → Client ID |
| `INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET` | Infisical → Machine Identity `fraiszen-prod` → Universal Auth → client secret (affiché une seule fois) |
| `INFISICAL_PROJECT_ID` | Infisical → projet FraisZen → Settings → Project ID |
| `INFISICAL_ENVIRONMENT` *(optionnelle)* | défaut `prod` |
| `INFISICAL_DOMAIN` *(optionnelle)* | défaut `https://vault.zeggriim.fr` (la CLI ajoute elle-même `/api`) |
| `PHP_IMAGE` *(optionnelle)* | défaut `ghcr.io/zeggriim2/fraiszen-app:latest` ; sert au rollback (voir plus bas) |

**Identifiants de la base** : ils restent uniquement dans Dokploy. Le conteneur MySQL les lit à son initialisation
(sans passer par Infisical), et `compose.vps.yaml` construit `DATABASE_URL` à partir des mêmes variables : ce que
lit PHP est donc toujours cohérent avec MySQL.

### Dans Infisical (projet FraisZen, environnement `prod`)

Les secrets peuvent être rangés à la racine ou dans des sous-dossiers (ex. `/Stripe`) : tous sont lus. Chaque nom doit
rester **unique dans tout l'environnement** : deux secrets de même nom dans deux dossiers, un seul serait injecté.

| Secret | Origine |
|---|---|
| `APP_SECRET` | `openssl rand -hex 32` |
| `JWT_PASSPHRASE` | `openssl rand -hex 24` — protège les clés JWT générées au 1er démarrage (volume `jwt_keys`) |
| `MERCURE_JWT_SECRET` | `openssl rand -hex 32` ; l'entrypoint en déduit `MERCURE_PUBLISHER_JWT_KEY` et `MERCURE_SUBSCRIBER_JWT_KEY` (ne pas les créer) |
| `STRIPE_SECRET_KEY`, `STRIPE_PUBLISHABLE_KEY` | Stripe → Developers → API keys |
| `STRIPE_PRICE_ID_MONTHLY`, `STRIPE_PRICE_ID_YEARLY` | Stripe → Product catalog → ID des prix |
| `STRIPE_WEBHOOK_SECRET` | Stripe → Webhooks → endpoint `https://fraiszen.zeggriim.fr/api/billing/webhook` → Signing secret |
| `ORS_API_KEY` | openrouteservice.org → Dashboard |
| `MAILER_DSN` | Brevo → SMTP & API → onglet SMTP : `smtp://<login>:<clé SMTP>@smtp-relay.brevo.com:587` — encoder en URL le login et la clé (le `@` du login `xxx@smtp-brevo.com` devient `%40`) |
| `MAILER_FROM` *(optionnelle)* | expéditeur, défaut `noreply@zeggriim.fr` — doit appartenir au domaine authentifié dans Brevo |

**Ne jamais créer dans Infisical** `DATABASE_URL`, `MYSQL_*`, `SERVER_NAME_PUBLIC`, `CADDY_MERCURE_JWT_SECRET` ni les
variables `INFISICAL_*` : un secret Infisical remplace la valeur venue du compose, et `DATABASE_URL` divergerait alors
des identifiants du conteneur MySQL.

Toute nouvelle variable lue par l'application doit être ajoutée **à la fois** dans `compose.vps.yaml`
(bloc `environment` du service `php`, sous la forme `NOM: ${NOM}`, ce qui garde le repli possible) et dans Infisical
(ou dans Dokploy si ce n'est pas un secret).

L'endpoint webhook Stripe doit écouter ces événements (Stripe → Webhooks → endpoint → **Events**) :
`checkout.session.completed`, `invoice.payment_failed`, `customer.subscription.updated`
(retour à `active` après un impayé régularisé) et `customer.subscription.deleted`.

## Secrets (Infisical)

### Fonctionnement

L'image de prod démarre par `with-secrets` (`frankenphp/with-secrets.sh`, `ENTRYPOINT ["with-secrets", "docker-entrypoint"]`),
qui embarque la CLI Infisical (version figée dans le `Dockerfile`). Selon `INFISICAL_UNIVERSAL_AUTH_CLIENT_ID`,
`INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET` et `INFISICAL_PROJECT_ID` (une variable vide compte comme absente) :

| Cas | Comportement |
|---|---|
| aucune des trois | **repli** : démarrage avec les variables de Dokploy, comme avant (`with-secrets: Infisical non configuré…`) |
| une ou deux seulement | **échec** : le conteneur s'arrête et nomme les variables manquantes |
| les trois | authentification Universal Auth, puis `infisical run` injecte les secrets de `INFISICAL_ENVIRONMENT` et lance l'entrypoint habituel. Si Infisical est injoignable, refuse les identifiants ou si la lecture échoue (projet, environnement, droits), **le conteneur s'arrête** au lieu de démarrer sans secrets |

Logs attendus au démarrage, en mode Infisical :

```
with-secrets: lecture des secrets dans Infisical (https://vault.zeggriim.fr, environnement prod)
INF Injecting 11 Infisical secrets into your application process
```

- Les secrets Infisical **remplacent** les variables de même nom venues du compose, même vides.
- Les secrets de la racine et de **tous les sous-dossiers** de l'environnement sont lus (`--recursive`).
- Les valeurs sont injectées telles quelles (`--expand=false`) : un `$` dans un secret est conservé, et les références
  `${AUTRE_SECRET}` d'Infisical ne sont pas résolues.
- Le jeton d'accès et le client secret sont retirés de l'environnement avant le lancement de l'application ; le jeton
  ne passe jamais en argument de commande.
- Les secrets sont lus **une fois, au démarrage** : après une modification dans Infisical, redémarrer ou redéployer.
- Infisical devient une dépendance du démarrage : s'il est en panne, `php` ne (re)démarre pas.
- Le conteneur joint `vault.zeggriim.fr` par l'IP publique du VPS, via Traefik.

### Mise en place dans Infisical (une fois)

1. Créer le projet **FraisZen** (Secret Management). L'environnement `prod` existe par défaut.
2. Y créer les secrets du tableau ci-dessus (environnement `prod`, racine ou sous-dossiers) en **reprenant les valeurs actuelles**
   de Dokploy : `JWT_PASSPHRASE` surtout (sinon les clés JWT du volume deviennent illisibles), `APP_SECRET`, et
   `MERCURE_JWT_SECRET` = valeur de `CADDY_MERCURE_JWT_SECRET`. **Aucun secret ne doit rester vide** (affiché `EMPTY`
   dans l'interface) : une valeur vide remplace celle de Dokploy et casse la fonctionnalité concernée.
3. Organisation → Access Control → Identities : créer l'identité **`fraiszen-prod`**, rôle d'organisation **No Access**.
4. Sur cette identité, configurer **Universal Auth** :
   - Access Token TTL et Max TTL **courts mais non nuls** (ex. 300 s) : le jeton ne sert qu'au démarrage. Une durée
     de 0 produit des jetons sans expiration, que le serveur refuse.
   - Trusted IPs : laisser la valeur par défaut pour la bascule, puis restreindre (voir plus bas).
5. Créer un **client secret** (description « Dokploy fraiszen ») et le copier directement dans Dokploy.
6. Projet FraisZen → Access Control → Machine Identities : ajouter `fraiszen-prod` avec un rôle en **lecture seule**.
   `Viewer` convient ; mieux, un rôle personnalisé limité à la lecture des secrets de l'environnement `prod`.

### Bascule dans Dokploy

1. Déployer d'abord une release qui contient `with-secrets` : sans variables `INFISICAL_*`, elle se comporte comme
   avant (ligne `Infisical non configuré` dans les logs).
2. Dokploy → service `fraiszen` → Environment : ajouter `INFISICAL_UNIVERSAL_AUTH_CLIENT_ID`,
   `INFISICAL_UNIVERSAL_AUTH_CLIENT_SECRET` et `INFISICAL_PROJECT_ID`, **sans retirer** les anciennes → **Deploy**.
3. Vérifier : les deux lignes de logs ci-dessus ; connexion, page d'abonnement Stripe, email de réinitialisation ;
   dans Infisical, le journal d'audit montre les lectures de `fraiszen-prod` (noter l'IP source).
4. Retirer ensuite de Dokploy `APP_SECRET`, `JWT_PASSPHRASE`, `CADDY_MERCURE_JWT_SECRET`, `STRIPE_SECRET_KEY`,
   `STRIPE_PUBLISHABLE_KEY`, `STRIPE_WEBHOOK_SECRET`, `STRIPE_PRICE_ID_MONTHLY`, `STRIPE_PRICE_ID_YEARLY`,
   `ORS_API_KEY`, `MAILER_DSN` et `MAILER_FROM` → **Deploy**, puis refaire les vérifications.
   Le déploiement affiche alors des avertissements `The "APP_SECRET" variable is not set. Defaulting to a blank string.` :
   attendus, ces valeurs viennent d'Infisical.
5. Restreindre les Trusted IPs de l'identité (client secret et jeton) à l'IP vue dans le journal d'audit.
6. Garder une copie des secrets **hors du VPS** (gestionnaire de mots de passe) : Infisical tourne sur la même machine.

### Retour arrière

- **Revenir au repli** : retirer les trois variables `INFISICAL_*` de Dokploy et y remettre les secrets (noms du
  tableau, Mercure sous `CADDY_MERCURE_JWT_SECRET`), puis **Deploy**.
- **Rollback d'image** (`PHP_IMAGE`) vers une version antérieure à `with-secrets` : cette image ne lit que Dokploy,
  il faut donc y remettre les secrets avant.

### Commandes lancées à la main

`docker exec` ne passe pas par l'entrypoint : une commande qui a besoin des secrets doit être préfixée par `with-secrets`.

```bash
ssh -t root@187.127.234.108 'docker exec -it $(docker ps -q -f label=com.docker.compose.service=php -f name=fraiszen) with-secrets php bin/console <commande>'
```

### Développement local (facultatif)

La pile de dev n'utilise pas Infisical. Pour partager des secrets de dev (clés Stripe de test, par exemple), créer
un environnement `dev` dans Infisical, puis sur le poste (après `infisical login` et `infisical init`) :

```bash
infisical run --env dev -- docker compose up -d
```

La CLI injecte les secrets dans l'environnement de `docker compose`, qui s'en sert pour les `${VAR}` des fichiers
compose. Pour les variables lues directement par Symfony : `infisical export --env dev --format dotenv > .env.dev.local`
(fichier ignoré par git). Ne jamais donner l'identité `fraiszen-prod` à un poste de développement.

### Mettre à jour la CLI

Dans le `Dockerfile` (étape `infisical_cli`) : changer `INFISICAL_CLI_VERSION` et les deux empreintes SHA-256,
calculées avec `sha256sum` sur `cli_<version>_linux_amd64.tar.gz` et `cli_<version>_linux_arm64.tar.gz`
([releases](https://github.com/Infisical/cli/releases)). Les releases ne sont pas signées : l'empreinte figée dans le
dépôt garantit que le binaire ne change pas sans revue.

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
« CD — Production » en `workflow_dispatch` (reconstruit l'image depuis la branche choisie ; cocher `reuse_captures`
pour ne pas refaire les captures, voir plus haut).

> **Attention** : lancer « CD — Production » à la main (`workflow_dispatch`) depuis **n'importe quelle branche**
> construit `:latest` à partir de cette branche et le **déploie en production**. Choisir `main` (ou le tag voulu),
> jamais une branche de travail.

**Rollback** — dans l'onglet Environment de Dokploy, ajouter `PHP_IMAGE=ghcr.io/zeggriim2/fraiszen-app:vX.Y.Z`
(ou `:sha-<commit>`), puis **Deploy**. Retirer la variable pour revenir à `:latest`.
Attention : une migration déjà appliquée n'est pas annulée par un rollback d'image, et une image antérieure à
`with-secrets` ne lit pas Infisical (voir [Retour arrière](#retour-arriere)).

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
ssh -t root@187.127.234.108 'docker exec -it $(docker ps -q -f label=com.docker.compose.service=php -f name=fraiszen) with-secrets php bin/console app:create-admin'
```

Promouvoir un compte existant : ajouter `ROLE_ADMIN` à la colonne JSON `user.roles` (et `subscription_status = 'active'`
si besoin), puis se reconnecter — les rôles sont figés dans le JWT à la connexion.

## Limites connues

- **`MAILER_DSN` non défini en production** : l'envoi d'emails (réinitialisation de mot de passe) échoue.
  À ajouter dans `compose.vps.yaml` et Dokploy avec un fournisseur SMTP.
- **Sauvegardes MySQL** : pas encore configurées (prévu : sauvegarde planifiée vers un stockage S3).
- `DATABASE_URL` déclare `serverVersion=8.0` alors que l'image est MySQL 8.4 (avertissement de dépréciation Doctrine, sans impact).
