# Site de documentation FraisZen (VitePress)

**Date** : 2026-12-10
**Statut** : à valider

## Intention

Remplacer les fichiers Markdown éparpillés dans `docs/` par deux documentations construites avec VitePress :

- un **guide utilisateur** public, servi sous `https://fraiszen.zeggriim.fr/aide/`. Il doit à la fois **aider les abonnés** à se servir de l'application et **convaincre les prospects** de s'abonner ;
- une **documentation technique** pour les développeurs, **jamais publiée en ligne** : elle reste dans le dépôt et se consulte en local.

Pourquoi le guide est public : il n'existe ni essai ni plan gratuit. Un visiteur qui n'a pas payé ne voit rien de l'application (`SubscriptionMiddleware` → 402). Le guide, avec ses captures d'écran, est donc sa seule façon de découvrir le produit.

## Publics

| Doc | Public | Ce qu'il doit pouvoir faire |
| --- | --- | --- |
| Guide (`/aide/`) | Abonnés et prospects, salariés français non techniques | Trouver comment accomplir une tâche ; comprendre ce que fait FraisZen avant de s'abonner |
| Technique (locale) | Développeurs du projet, y compris les agents IA | Comprendre l'architecture, l'API, l'outillage, le déploiement, et contribuer |

## Objectifs

1. Un guide utilisateur organisé **par tâche**, avec des captures d'écran sur chaque page et sans jargon technique.
2. Une page d'accueil du guide qui présente le produit à un prospect et mène à l'inscription.
3. Des **captures régénérées automatiquement à chaque release**, à partir des données de démonstration.
4. Un guide toujours aligné sur la version en production : il est construit et déployé **avec** l'application.
5. Le guide est trouvable sur les moteurs de recherche (sitemap, titres et descriptions par page).
6. Toute la documentation technique existante est regroupée dans une partie `dev/`, consultable en local avec recherche et menus.

## Non-objectifs

- Documentation versionnée par release : le guide montre toujours la version en ligne.
- Traduction : le site est en français uniquement, comme l'application.
- Liens d'aide contextuels sur chaque écran de l'application. La v1 se limite à un lien « Aide » global (voir plus bas) ; les liens contextuels viendront plus tard.
- Publication de la documentation technique, même protégée par mot de passe ou réservée aux administrateurs.
- Documentation de l'interface d'administration dans le guide : elle ne concerne pas les utilisateurs.

## Anti-objectifs (échec même si tout fonctionne techniquement)

- **Des captures qui montrent d'anciens écrans.** Pour un prospect, c'est l'image d'un produit abandonné.
- **Une page technique accessible en production**, même une seule, ou référencée dans le sitemap.
- **Une promesse fiscale** : gain d'impôt annoncé, montant présenté comme définitif, règle sans année ni source. Le guide rappelle que FraisZen n'est pas un conseil fiscal, comme l'application.
- **Des données réelles dans les captures** : seules les données de démonstration (`task fixtures`) sont utilisées.
- **Une release de l'application cassée** par la documentation, sans message d'erreur clair.

## Contraintes du projet

- Le frontend Vue est compilé dans le `Dockerfile` (étape `frontend_builder` → `public/app`) et servi par FrankenPHP/Caddy (`frankenphp/Caddyfile`). Une règle `@spaRoute` renvoie toute requête qui n'est pas un fichier existant vers `/app/index.html`.
- `.dockerignore` exclut aujourd'hui `docs/` **et** `**/*.md` : la construction du guide dans Docker exige de les réintégrer de façon ciblée.
- La release est déclenchée par un tag `vX.Y.Z` sur `main` (`.github/workflows/cd-prod.yml` : `build` → `deploy` → `release`). La CI (`ci.yaml`) ne démarre aujourd'hui ni MySQL ni la pile Docker.
- Les données de démonstration se chargent avec `task fixtures` (compte `alice@example.com`, données de 2024 et 2025). Le paquet de fixtures est une dépendance de dev : il n'existe pas dans l'image de production.
- En dev, le frontend tourne hors Docker (`npm run dev`, Vite proxifie `/api` vers `https://localhost` avec `secure: false`).
- `DESIGN.md` fixe le système visuel (couleurs, typographie, contraste, aucun texte sous 12 px). Le guide doit le respecter.
- Le dépôt GitHub est **public** : les sources de `dev/` y restent lisibles, comme aujourd'hui. Ce n'est pas un objectif de les cacher.
- VitePress compile le Markdown comme des templates Vue : les `{{ … }}` hors blocs de code (par exemple `${{ secrets.X }}` dans `deployment.md`) peuvent casser la construction.

## Approches envisagées

| Approche | Résumé | Pour | Contre |
| --- | --- | --- | --- |
| **A. VitePress servi par l'application sous `/aide` (retenue)** | Un projet VitePress dans `docs/`, construit dans une étape du `Dockerfile` de l'application et servi par Caddy | Même outillage que le frontend (Vue, Vite) ; déployé avec chaque release, donc jamais décalé ; même domaine que l'application (référencement) ; aucun service ni réglage Dokploy en plus ; recherche locale et sitemap intégrés | Une erreur de construction du guide bloque l'image de l'application |
| B. Docusaurus sur un site séparé | Sous-domaine `aide.` en conteneur Dokploy, ou GitHub Pages | Gère nativement plusieurs docs et le versionnage | Ajoute React à un projet Vue ; recherche locale par plugin communautaire ; un déploiement de plus ; risque de décalage avec l'application |
| C. Starlight (Astro) | Site séparé | Très bon pour la doc | Troisième technologie, sans gain par rapport à A |

**Choix de l'utilisateur : A.** La doc technique a ensuite été retirée de la publication (décision de l'utilisateur) : elle est exclue de la construction de production.

## Décisions prises par l'utilisateur

- Guide pour les utilisateurs, doc technique pour les développeurs.
- Le guide sert à la fois les abonnés et les prospects.
- Captures d'écran automatisées à chaque release.
- La doc technique n'est pas publiée : elle reste dans le dépôt et se consulte en local.
- Approche A : VitePress, guide servi par l'application sous `/aide`.
- La page d'offre `/pricing` devient publique : un prospect voit les tarifs sans compte.
- Un visiteur non connecté qui arrive sur `/` est envoyé vers `/aide/`. Un utilisateur connecté va toujours au calendrier.

## Conception

### Arborescence (choix du concepteur)

Le projet VitePress a pour racine `docs/` :

```
docs/
  .vitepress/
    config.ts          # config commune ; mode « public » = guide seul
    theme/             # thème par défaut + couleurs et polices de DESIGN.md
  package.json         # dépendances propres : vitepress, playwright
  index.md             # accueil du guide (prospects)
  guide/               # pages du guide utilisateur
  public/
    captures/          # captures générées (non versionnées, .gitignore)
    logo.svg, favicon…
  dev/                 # documentation technique (jamais construite en production)
  captures/            # script et liste des captures (Playwright)
  superpowers/         # specs et plans : restent en Markdown, exclus du site
  audits/              # rapports d'audit : restent en Markdown, exclus du site
```

### Guide utilisateur (proposition de pages, choix du concepteur)

| Page | Contenu |
| --- | --- |
| `index.md` (accueil) | Ce que fait FraisZen en 3 ou 4 blocs illustrés (saisie au calendrier, calcul automatique du barème, justificatifs, récapitulatif prêt pour la déclaration), puis les boutons « Voir l'offre » (`/pricing`, publique) et « Créer un compte » (`/register`) |
| `guide/demarrer` | Créer son compte, s'abonner, ajouter les personnes du foyer |
| `guide/saisir-ses-frais` | Trajets (véhicule, électrique, aller-retour, trajets favoris), télétravail, péages, repas, parking |
| `guide/gagner-du-temps` | Copier une journée (mode pinceau), ajout groupé de trajets, import d'un relevé CSV |
| `guide/justificatifs` | Importer une facture, relire les passages extraits, rapprocher d'un frais, créer un péage depuis une ligne |
| `guide/recapitulatif-et-declaration` | Récapitulatif annuel, comparaison avec le forfait de 10 %, cases 1AK / 1BK, exports PDF et CSV |
| `guide/compte-et-abonnement` | Paramètres, mot de passe oublié, gérer ou résilier l'abonnement (portail Stripe) |
| `guide/questions-frequentes` | Frais réels ou forfait, barème kilométrique, justificatifs à conserver, avertissement « pas de conseil fiscal » |

Règles de rédaction :
- Une page = des tâches, rédigées à l'impératif (« Ajoutez un trajet… »), avec une capture par étape importante.
- Aucun montant fiscal dans le texte, sauf en exemple daté avec sa source. Les montants à jour sont dans l'application.
- La source de départ est `docs/functional-documentation.md` et l'application elle-même. La partie « règles métier » de ce fichier, qui parle du code, va dans `dev/`.

### Documentation technique (`dev/`)

Les fichiers actuels sont déplacés (pas réécrits) et découpés quand ils sont longs :

| Source actuelle | Destination |
| --- | --- |
| `technical-documentation.md` | Découpée par grande section : `dev/architecture`, `dev/contextes`, `dev/api`, `dev/frontend`, `dev/docker`, `dev/tests-et-qualite`, `dev/ci-cd`, `dev/securite` |
| `deployment.md`, `production.md` (+ images `digitalocean-*.png`) | `dev/deploiement/` |
| Pages du modèle Symfony Docker (`alpine`, `tls`, `xdebug`, `mysql`, `options`, `existing-project`, `extra-services`, `updating`, `troubleshooting`) | `dev/docker/` |
| `agents.md`, `ai-*.md` | `dev/contribuer/agents-ia/` |
| `roadmap-produit.md` | `dev/produit/roadmap` |
| `functional-documentation.md` | Règles métier → `dev/produit/regles-metier` ; le reste sert de matière au guide, puis le fichier est supprimé |

`DESIGN.md`, `README.md`, `CLAUDE.md`, `AGENTS.md` et `FEATURES.md` restent à la racine. Tous les liens vers `docs/…` dans ces fichiers et dans `.github/` sont mis à jour.

### Construction : local et production

- **Local** : `task docs` (ou `cd docs && npm run dev`) lance le site complet, guide et `dev/`, hors Docker comme le frontend. `task docs:captures` régénère les captures en local (pile Docker démarrée et fixtures chargées).
- **Production** : un mode « public » (variable d'environnement lue par `config.ts`) n'inclut **que** `index.md`, `guide/**` et la page 404, avec `base: '/aide/'`, `cleanUrls`, `lang: 'fr-FR'`, sitemap (`hostname: https://fraiszen.zeggriim.fr/aide/`) et recherche locale.
- **Garde-fou** : après la construction publique, un script échoue si le dossier généré contient autre chose que l'accueil, `guide/`, `404.html`, les ressources et `captures/`. Ce même script vérifie le sitemap.
- `superpowers/` et `audits/` sont exclus du site dans les deux modes.

### Captures d'écran automatisées

- Un script Playwright (dans `docs/captures/`) lit une liste déclarative de captures : identifiant, route, actions éventuelles (ouvrir un panneau, survoler…), et formats **ordinateur** et **mobile**.
- Il se connecte avec le compte de démonstration `alice@example.com`, en thème clair, avec une **horloge figée** sur une date où les fixtures ont des données (par exemple mi-mars 2025). Les captures sont ainsi identiques d'une release à l'autre quand l'écran ne change pas.
- Les images sont écrites dans `docs/public/captures/<id>-desktop.png` et `<id>-mobile.png`. Elles ne sont pas versionnées dans git.
- Un contrôle vérifie que chaque image référencée par une page du guide a bien été produite.
- **Fixtures complétées (choix du concepteur).** Les fixtures actuelles ne créent ni facture (`ReceiptDocument`, `ReceiptLine`, `ReceiptMatch`) ni relevé CSV : les écrans « Justificatifs » et « Import CSV » seraient vides. Les fixtures sont donc étendues avec, pour Alice :
  - une facture de péage fictive de plusieurs passages, dont l'un est rapproché et l'autre non ;
  - un ticket de parking.

  Les fichiers sont versionnés dans le dépôt et copiés dans `var/share` au chargement. Un relevé CSV fictif est versionné à côté du script, pour la capture de la fenêtre d'import : le script ouvre la fenêtre et charge le fichier, **sans valider l'import**, pour que les captures ne modifient pas la base et restent indépendantes de leur ordre. Le tableau des fixtures de `CLAUDE.md` est mis à jour.

### Release

`cd-prod.yml` reçoit un nouveau job `captures`, avant `build` :
1. démarrer la pile de dev (`compose.yaml` + `compose.override.yaml`), attendre qu'elle soit prête, charger les fixtures ;
2. lancer le frontend (Vite) et le script Playwright ;
3. publier les captures comme artefact.

Le job `build` récupère l'artefact dans `docs/public/captures/` avant `docker build`. Une étape `docs_builder` du `Dockerfile` construit le guide en mode public et copie le résultat dans `public/aide` de l'image `frankenphp_prod`. `.dockerignore` réintègre uniquement ce qui est nécessaire (`docs/package*.json`, `docs/.vitepress/`, `docs/index.md`, `docs/guide/`, `docs/public/`).

**Si les captures ou le guide échouent, la release s'arrête** avant le déploiement (choix du concepteur : un guide sans images ou avec d'anciennes images est pire qu'une release retardée). Le job doit afficher clairement la capture ou la page en cause.

**Correctif urgent (choix du concepteur).** `docs/deployment.md` prévoit de relancer « CD — Production » à la main (`workflow_dispatch`) pour redéployer. Ce lancement manuel reçoit une option « réutiliser les captures de la dernière release », désactivée par défaut. À chaque release réussie, les captures sont jointes en archive à la GitHub Release, pour qu'on puisse les reprendre. Le tag automatique régénère toujours les captures. L'option sert uniquement à débloquer un correctif quand une capture est instable, et `docs/deployment.md` le documente.

### Service par Caddy

Dans `frankenphp/Caddyfile`, avant la règle `@spaRoute` :
- `/aide` redirige vers `/aide/` ;
- `/aide/*` sert les fichiers statiques en essayant `{path}`, `{path}.html`, `{path}/index.html`, sinon `/aide/404.html` avec un statut 404 ;
- `@spaRoute` exclut `/aide/*`, pour qu'une page du guide ne soit jamais renvoyée vers l'application Vue.

### Parcours prospect et liens depuis l'application

- **`/pricing` publique** (décision de l'utilisateur). La route passe en `public: true` dans `frontend/src/router/index.ts`. Pour un visiteur non connecté, la page affiche les mêmes tarifs, et « S'abonner » mène à `/register`. Après l'inscription, l'utilisateur revient sur `/pricing` pour payer. Les prix restent définis à un seul endroit (`PricingView.vue`) : le guide n'en recopie aucun. Les routes `/api/billing` ne changent pas et restent authentifiées.
- **`/` pour un visiteur non connecté** (décision de l'utilisateur) : le garde du routeur Vue envoie vers `/aide/` (navigation complète, hors application Vue). Un utilisateur connecté va toujours sur `/calendar`. Les autres routes protégées renvoient toujours vers `/login`.
- Un lien « Aide » dans la navigation principale de l'application, vers `/aide/`.
- Sur `/login` et `/pricing` : un lien « Découvrir FraisZen » vers `/aide/`.

### Thème

Thème par défaut de VitePress, personnalisé avec les couleurs, la typographie et les règles de contraste de `DESIGN.md` (aucun texte sous 12 px, pas de gris plus clair que `gray-500`, focus clavier visible).

### CI des pull requests

`ci.yaml` construit le guide en mode public et lance le garde-fou (sans captures), pour détecter avant la release un lien cassé, une page technique qui fuit ou une erreur de template Vue. La construction locale complète (avec `dev/`) est aussi vérifiée, pour attraper les `{{ … }}` dans les pages déplacées.

## Laissé au constructeur

- Le nom exact de la variable du mode public et la façon de limiter les sources (liste d'exclusions `srcExclude` ou répertoire source dédié), tant que le garde-fou passe.
- Le format de la liste des captures et le nombre exact de captures par page.
- La façon de démarrer la pile Docker dans GitHub Actions (variables d'environnement factices, comme dans `ci.yaml`) et la gestion du certificat HTTPS local.
- Le découpage précis de `technical-documentation.md` en pages.
- La rédaction du guide, en suivant les règles de rédaction ci-dessus.
- L'ajout de `docs/` à la configuration Dependabot.

## Critères de réussite

- `https://fraiszen.zeggriim.fr/aide/` affiche l'accueil du guide après une release ; chaque page du guide a des captures datant de cette release.
- Aucune URL `/aide/dev/…` (ni aucune autre page technique) ne répond en production, et le sitemap n'en contient aucune.
- `task docs` affiche en local le guide et la documentation technique complète, avec recherche.
- Une release dont les captures ou le guide échouent s'arrête avant le déploiement, avec un message qui désigne la cause.
- Les liens « Aide » et « Découvrir FraisZen » mènent au guide.
- Sans être connecté : `/pricing` affiche les tarifs, et `/` mène à l'accueil du guide.
- Plus aucun lien du dépôt ne pointe vers un ancien chemin de `docs/`.
