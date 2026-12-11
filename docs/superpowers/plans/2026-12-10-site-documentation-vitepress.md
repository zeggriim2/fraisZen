# Site de documentation VitePress — plan d'implémentation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal :** publier un guide utilisateur VitePress sous `https://fraiszen.zeggriim.fr/aide/` (captures régénérées à chaque release) et regrouper la documentation technique dans `docs/dev/`, consultable en local uniquement.

**Architecture :** un projet VitePress a pour racine `docs/`. En mode public (`DOCS_PUBLIC=1`), il ne construit que l'accueil et `guide/`, avec un garde-fou qui fait échouer la construction si une autre page apparaît. Le guide est compilé dans une étape `docs_builder` du `Dockerfile`, copié dans `public/aide` de l'image de production et servi par Caddy. Les captures sont produites par un script Playwright sur la pile de dev avec les fixtures, dans un job `captures` de `cd-prod.yml`.

**Tech Stack :** VitePress (dernière version stable), Playwright (Chromium), Node 22 (`node --test` pour les tests TS, comme `frontend/`), Caddy/FrankenPHP, Symfony + Doctrine Fixtures, Vue 3 + vue-router, GitHub Actions.

**Spec :** `docs/superpowers/specs/2026-12-10-site-documentation-vitepress-design.md`

## Global Constraints

- Base du site public : `base: '/aide/'` ; sitemap `hostname: 'https://fraiszen.zeggriim.fr/aide/'` ; `lang: 'fr-FR'` ; `cleanUrls: true` ; recherche `provider: 'local'`.
- Mode public : variable `DOCS_PUBLIC=1`. Il ne produit que l'accueil (`index.html`), `guide/*.html`, `404.html`, les ressources et `captures/`. **Aucune page de `dev/`, `superpowers/` ou `audits/` en production**, ni dans le sitemap.
- `superpowers/`, `audits/`, `captures/` et `scripts/` sont exclus du site dans les deux modes.
- Captures : compte `alice@example.com` (mot de passe des fixtures, cf. `CLAUDE.md`), horloge figée au `2025-03-14T10:00:00` (heure de Paris), thème clair (`localStorage['fraiszen-theme'] = 'light'` et `colorScheme: 'light'`). Formats : ordinateur `1280×800`, mobile `390×844` (`isMobile: true`). Fichiers : `docs/public/captures/<id>-desktop.png` et `<id>-mobile.png`, non versionnés.
- Les captures ne modifient jamais la base : aucune action qui valide un formulaire.
- Guide en français, sans jargon technique. Aucun montant fiscal dans le texte, sauf en exemple avec son année et sa source. La mention « FraisZen n'est pas un conseil fiscal » figure sur l'accueil, sur `guide/recapitulatif-et-declaration` et sur `guide/questions-frequentes`.
- Accessibilité (`DESIGN.md`) : aucun texte sous 12 px, pas de gris plus clair que l'équivalent de `gray-500`, focus clavier visible.
- Node 22 partout (Dockerfile, CI), comme `frontend_builder`.
- Messages de commit : Conventional Commits en français, terminés par `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

## Review Focus

1. **Redirection ouverte** : `/register?redirect=//evil.com` ou `?redirect=https://evil.com` doit ramener sur `/`, jamais hors du site → test `safeRedirect` (Task 4).
2. **Variantes d'URL du guide** : `/aide`, `/aide/guide/demarrer`, `/aide/guide/demarrer/` et `/aide/guide/demarrer.html` doivent servir le guide, jamais l'application Vue. Une page inconnue donne le 404 du guide avec le statut 404 → smoke test (Task 3).
3. **`/pricing` connecté ou non** : un utilisateur connecté garde la barre latérale ; un visiteur anonyme voit la page sans coque et « S'abonner » l'envoie vers `/register?redirect=/pricing` → tests de `decideNavigation` et `showsAppShell` (Task 4).
4. **Page Markdown ajoutée au mauvais endroit** (par exemple `docs/notes.md` ou `docs/dev/x.md`) : la construction publique doit échouer en la nommant → test `findForbiddenPaths` avec `notes.html` et `dev/x.html` (Task 1).
5. **Capture citée dans le guide mais absente de la liste** : la vérification doit échouer en nommant la page et l'image → test `findMissingCaptures` (Task 6).

---

### Task 1 : socle VitePress, mode public et garde-fou

**Files :**
- Create : `docs/package.json`, `docs/.vitepress/config.ts`, `docs/.vitepress/theme/index.ts`, `docs/.vitepress/theme/custom.css`, `docs/index.md` (accueil provisoire), `docs/guide/demarrer.md` (page provisoire), `docs/scripts/check-public-build.ts`, `docs/tests/check-public-build.test.ts`
- Modify : `.gitignore` (ajouter `/docs/node_modules/`, `/docs/.vitepress/dist/`, `/docs/.vitepress/cache/`, `/docs/public/captures/`, `/public/aide/`), `Taskfile.yml` (tâches `docs`, `docs:build`)

**Interfaces :**
- Produces :
  - scripts npm de `docs/package.json` : `dev` (site complet), `build` (complet), `build:public` (`DOCS_PUBLIC=1 vitepress build`), `check:public` (`node scripts/check-public-build.ts .vitepress/dist`), `test` (`node --test "tests/**/*.test.ts"`) ;
  - `findForbiddenPaths(relativePaths: string[]): string[]` et `findForbiddenSitemapUrls(sitemapXml: string): string[]`, exportés par `docs/scripts/check-public-build.ts`.

- [ ] **Step 1 : écrire les tests du garde-fou** dans `docs/tests/check-public-build.test.ts`
  - `findForbiddenPaths(['index.html','404.html','guide/demarrer.html','assets/app.123.js','captures/calendrier-desktop.png','sitemap.xml'])` → `[]`
  - `findForbiddenPaths(['dev/architecture.html','notes.html','superpowers/specs/x.html','guide/sous/dossier.html'])` → ces quatre chemins, dans l'ordre
  - `findForbiddenSitemapUrls('<urlset><url><loc>https://fraiszen.zeggriim.fr/aide/</loc></url><url><loc>https://fraiszen.zeggriim.fr/aide/guide/demarrer</loc></url></urlset>')` → `[]`
  - `findForbiddenSitemapUrls(...<loc>https://fraiszen.zeggriim.fr/aide/dev/api</loc>...)` → `['https://fraiszen.zeggriim.fr/aide/dev/api']`
- [ ] **Step 2 : lancer les tests et vérifier qu'ils échouent.** Run : `cd docs && npm test`. Expected : FAIL (module introuvable).
- [ ] **Step 3 : implémenter `check-public-build.ts`.** Liste blanche par expressions régulières : `^index\.html$`, `^404\.html$`, `^guide/[a-z0-9-]+\.html$`, `^assets/`, `^captures/[a-z0-9-]+-(desktop|mobile)\.png$`, `^sitemap\.xml$`, plus les fichiers que VitePress génère à la racine et les fichiers de `docs/public/` (logo, favicon). Après une première construction, compléter la liste avec ces fichiers, **jamais** avec un `.html` hors `guide/`. Une URL du sitemap est interdite si elle n'est ni `…/aide/` ni `…/aide/guide/<page>`. Exécuté en script, il parcourt le dossier passé en argument et lit `sitemap.xml`. S'il trouve quelque chose, il affiche chaque chemin fautif et sort en code 1.
- [ ] **Step 4 : relancer les tests.** Run : `cd docs && npm test`. Expected : PASS.
- [ ] **Step 5 : écrire `config.ts`.**
  - Options : celles des contraintes globales, plus `title: 'FraisZen'`.
  - `srcExclude` : `['superpowers/**','audits/**','captures/**','scripts/**','tests/**']`, et en plus `'dev/**'` quand `process.env.DOCS_PUBLIC === '1'`.
  - Menu latéral par chemin : `'/guide/'` pour le guide, `'/dev/'` pour la doc technique. Celui de `dev/` est rempli à la Task 2.
  - Barre de navigation : « Guide », plus « Technique » seulement hors mode public.
  - Thème : thème par défaut, avec dans `custom.css` les couleurs primaires et la typographie de `DESIGN.md` (variables `--vp-c-brand-*`, `--vp-font-family-base`) et un contraste conforme.
- [ ] **Step 6 : écrire les pages provisoires** `index.md` (accueil provisoire) et `guide/demarrer.md` (un titre et un paragraphe). La Task 7 les remplace.
- [ ] **Step 7 : vérifier les deux modes.** Run : `cd docs && npm run build && npm run build:public && npm run check:public`. Expected : les deux constructions réussissent, `check:public` sort en code 0.
- [ ] **Step 8 : ajouter les tâches Task.** `docs` lance `npm run dev` dans `docs/`, hors Docker, comme le frontend. `docs:build` lance `npm run build:public && npm run check:public`. Vérifier avec `task docs:build`.
- [ ] **Step 9 : commit** `feat(docs): socle VitePress avec mode public et garde-fou`

### Task 2 : migration de la documentation technique dans `docs/dev/`

**Files :**
- Move (`git mv`) selon le tableau « Documentation technique » de la spec :
  - `technical-documentation.md` découpée en `dev/architecture.md`, `dev/contextes.md`, `dev/api.md`, `dev/frontend.md`, `dev/docker.md`, `dev/tests-et-qualite.md`, `dev/ci-cd.md` et `dev/securite.md` (une page par grande section `##` actuelle, regroupées de façon logique) ;
  - `deployment.md`, `production.md` et les images `digitalocean-*.png` → `dev/deploiement/` ;
  - les pages Symfony Docker → `dev/docker/` ;
  - `agents.md` et `ai-*.md` → `dev/contribuer/agents-ia/` ;
  - `roadmap-produit.md` → `dev/produit/roadmap.md` ;
  - `functional-documentation.md` → `dev/produit/regles-metier.md`.
- Create : `docs/dev/index.md` (sommaire de la doc technique)
- Modify : `docs/.vitepress/config.ts` (menu latéral `/dev/`), `README.md`, `CLAUDE.md`, `AGENTS.md`, `FEATURES.md`, `.github/**` (liens vers les anciens chemins)

**Interfaces :**
- Consumes : script `build` de la Task 1.
- Produces : arborescence `docs/dev/**`. La Task 8 documente l'option de réutilisation des captures dans `docs/dev/deploiement/deployment.md`.

- [ ] **Step 1 : déplacer et découper les fichiers** avec `git mv`, pour conserver l'historique. Le découpage de `technical-documentation.md` garde le texte tel quel, sans réécriture.
- [ ] **Step 2 : corriger les liens internes** entre pages déplacées (chemins relatifs, images).
- [ ] **Step 3 : écrire `docs/dev/index.md`** (une ligne par page) et le menu latéral `/dev/`.
- [ ] **Step 4 : construire le site complet.** Run : `cd docs && npm run build`. Expected : succès. Si une erreur de template Vue apparaît (`{{ … }}` hors bloc de code, par exemple `${{ secrets.X }}`), entourer le passage d'un bloc `::: v-pre` ou le mettre en bloc de code. Recommencer jusqu'au succès, avec 0 lien mort signalé.
- [ ] **Step 5 : mettre à jour les liens du dépôt.** Dans `README.md`, la « Documentation fonctionnelle » pointe vers le guide (`docs/guide/`) et la « Documentation technique » vers `docs/dev/`. `CLAUDE.md` et `AGENTS.md` pointent vers les nouveaux chemins (par exemple `docs/dev/frontend.md` pour « Système visuel et composants communs »).
- [ ] **Step 6 : vérifier qu'aucun ancien chemin ne subsiste.** Run : `git grep -nE "docs/(technical-documentation|functional-documentation|deployment|production|roadmap-produit|agents|ai-[a-z-]+|alpine|tls|xdebug|mysql|options|existing-project|extra-services|updating|troubleshooting)\.md" -- ':!docs/superpowers' ':!docs/audits'`. Expected : aucune ligne.
- [ ] **Step 7 : vérifier que le mode public n'a pas changé.** Run : `npm run build:public && npm run check:public`. Expected : code 0.
- [ ] **Step 8 : commit** `docs(dev): documentation technique regroupée dans docs/dev`

### Task 3 : construction Docker et service par Caddy sous `/aide`

**Files :**
- Modify : `Dockerfile` (nouvelle étape `docs_builder` et copie dans `frankenphp_prod_builder`), `.dockerignore`, `frankenphp/Caddyfile`
- Create : `docs/scripts/smoke-aide.sh`

**Interfaces :**
- Consumes : `build:public` et `check:public` (Task 1).
- Produces : `public/aide/` dans l'image `frankenphp_prod`. `smoke-aide.sh <base-url>` sort en code 0 si tout est conforme.

- [ ] **Step 1 : écrire `smoke-aide.sh`.** Il prend une URL de base, utilise `curl -k`, et vérifie :
  - `/aide` → 301 vers `/aide/` ;
  - `/aide/` → 200, contient « FraisZen » ;
  - `/aide/guide/demarrer`, `/aide/guide/demarrer/` et `/aide/guide/demarrer.html` → 200, page du guide (pas `<div id="app">` de l'application Vue) ;
  - `/aide/page-inconnue` → 404, contenu du `404.html` du guide ;
  - `/aide/dev/architecture` → 404 ;
  - `/calendar` → 200, application Vue (non régression de `@spaRoute`) ;
  - `/api/auth/me` sans jeton → 401 (non régression des routes API).
- [ ] **Step 2 : lancer le smoke test sur la pile de dev sans modification.** Construire le guide (`cd docs && npm run build:public`), le copier dans `public/aide`, puis lancer `docs/scripts/smoke-aide.sh https://localhost`. Expected : FAIL sur les URL sans `.html` et sur le 404, renvoyées à l'application Vue.
- [ ] **Step 3 : modifier `frankenphp/Caddyfile`.**
  - Ajouter `not path /aide/*` à `@spaRoute`.
  - Ajouter, avant le reste : `redir /aide /aide/ 301`, puis pour `/aide/*` un `try_files {path} {path}.html {path}/index.html` servi par `file_server`.
  - Pour un fichier absent sous `/aide/*`, renvoyer `/aide/404.html` avec le statut 404 (par exemple via `handle_errors`, limité par un matcher `path /aide/*`).
  - Ne rien changer pour `/api`, Mercure ni le front controller.
- [ ] **Step 4 : relancer le smoke test** après redémarrage de Caddy (`task down && task up`). Expected : PASS.
- [ ] **Step 5 : ajouter l'étape `docs_builder` au `Dockerfile`**, après `frontend_builder` : `FROM node:22-alpine AS docs_builder`, `WORKDIR /app/docs`, `ENV PLAYWRIGHT_SKIP_BROWSER_DOWNLOAD=1`, copie de `docs/package*.json`, `npm ci --prefer-offline`, copie du reste, puis `npm run build:public && npm run check:public`. Dans `frankenphp_prod_builder`, après la copie de `public/app` : `COPY --from=docs_builder /app/docs/.vitepress/dist ./public/aide`.
- [ ] **Step 6 : adapter `.dockerignore`.** Remplacer `docs/` par une exclusion qui laisse passer uniquement `docs/package.json`, `docs/package-lock.json`, `docs/.vitepress/config.ts`, `docs/.vitepress/theme/**`, `docs/index.md`, `docs/guide/**`, `docs/public/**` et `docs/scripts/check-public-build.ts` (ajouter des `!…` après `**/*.md`). `docs/dev/`, `docs/superpowers/`, `docs/node_modules/` et `.vitepress/cache|dist` restent exclus.
- [ ] **Step 7 : vérifier l'image de production.** Run : `docker build --target frankenphp_prod -t fraiszen-docs-test .`, puis `docker run --rm fraiszen-docs-test ls /app/public/aide /app/public/aide/guide`. Expected : `index.html`, `404.html`, `guide/demarrer.html`, et aucun dossier `dev`.
- [ ] **Step 8 : commit** `feat(docs): guide construit dans l'image et servi sous /aide`

### Task 4 : parcours prospect dans l'application

**Files :**
- Create : `frontend/src/router/guard.ts`, `frontend/src/utils/safeRedirect.ts`, `frontend/tests/guard.test.ts`, `frontend/tests/safeRedirect.test.ts`
- Modify : `frontend/src/router/index.ts`, `frontend/src/App.vue`, `frontend/src/views/PricingView.vue`, `frontend/src/views/RegisterView.vue`, `frontend/src/views/LoginView.vue`

**Interfaces :**
- Produces :
  - `type NavigationDecision = { kind: 'allow' } | { kind: 'route'; path: string } | { kind: 'external'; href: string }` ;
  - `decideNavigation(path: string, meta: { public?: boolean; anonymous?: boolean }, hasToken: boolean): NavigationDecision`. Le contrôle du rôle administrateur reste dans `router/index.ts`, après `fetchMe` ;
  - `showsAppShell(meta: { public?: boolean; anonymous?: boolean }, hasToken: boolean): boolean` ;
  - `safeRedirect(value: unknown, fallback = '/'): string` ;
  - nouvelle méta de route `anonymous: true` : accessible sans compte, avec la coque de l'application si l'utilisateur est connecté.

- [ ] **Step 1 : écrire les tests** (`node --test`, même style que `frontend/tests/dayCopy.test.ts`)
  - `decideNavigation('/', {}, false)` → `{ kind: 'external', href: '/aide/' }`
  - `decideNavigation('/', {}, true)` → `{ kind: 'route', path: '/calendar' }`
  - `decideNavigation('/pricing', { anonymous: true }, false)` → `{ kind: 'allow' }`
  - `decideNavigation('/summary', {}, false)` → `{ kind: 'route', path: '/login' }`
  - `decideNavigation('/login', { public: true }, false)` → `{ kind: 'allow' }`
  - `showsAppShell({ anonymous: true }, true)` → `true` ; `showsAppShell({ anonymous: true }, false)` → `false` ; `showsAppShell({ public: true }, true)` → `false` ; `showsAppShell({}, true)` → `true`
  - `safeRedirect('/pricing')` → `'/pricing'` ; `safeRedirect('//evil.com')` → `'/'` ; `safeRedirect('https://evil.com')` → `'/'` ; `safeRedirect('/\\evil.com')` → `'/'` ; `safeRedirect(undefined)` → `'/'` ; `safeRedirect(['/a'])` → `'/'`
- [ ] **Step 2 : lancer les tests.** Run : `cd frontend && npm test`. Expected : FAIL (modules introuvables).
- [ ] **Step 3 : implémenter `guard.ts` et `safeRedirect.ts`.** `safeRedirect` accepte seulement une chaîne qui commence par `/`, dont le deuxième caractère n'est ni `/` ni `\`.
- [ ] **Step 4 : relancer les tests.** Run : `cd frontend && npm test`. Expected : PASS.
- [ ] **Step 5 : brancher le routeur.**
  - Remplacer la route `{ path: '/', redirect: '/calendar' }` par `{ path: '/', component: { render: () => null } }`. Avec un `redirect`, vue-router résout la redirection avant les gardes : la route doit exister sans redirection, pour que `decideNavigation` décide pour `/`. Pour `'external'`, faire `window.location.assign(href)` et `return false`.
  - `/pricing` passe en `meta: { anonymous: true, title: 'Offres' }`.
  - `App.vue` calcule la coque avec `showsAppShell` à la place de `isPublicRoute`.
- [ ] **Step 6 : adapter les vues.**
  - `PricingView` sans jeton : « S'abonner » mène à `/register?redirect=/pricing` au lieu d'appeler `billingApi`.
  - `RegisterView` et `LoginView` font `router.push(safeRedirect(route.query.redirect))` au lieu de `router.push('/')`.
  - Lien « Découvrir FraisZen » (`<a href="/aide/">`) sur `LoginView` et `PricingView`.
  - Entrée « Aide » dans la navigation de `App.vue` : lien `<a href="/aide/">` (pas un `RouterLink`), avec une icône existante d'`AppIcon` et le même style que les autres entrées.
- [ ] **Step 7 : vérifier.** Run : `cd frontend && npm run typecheck && npm test`. Expected : PASS. Puis, avec `npm run dev`, vérifier à la main :
  - en navigation privée, `/` mène au guide et `/pricing` affiche les tarifs sans barre latérale ;
  - connecté avec Alice, `/pricing` garde la barre latérale.
- [ ] **Step 8 : commit** `feat(front): offre publique, accueil anonyme vers le guide et lien Aide`

### Task 5 : fixtures de justificatifs

**Files :**
- Create : `src/DataFixtures/ReceiptFixtures.php`, `src/DataFixtures/files/facture-peage-exemple.pdf` (PDF fictif de 2 pages, nommé « Autoroutes Exemple », 3 passages en mars 2025), `src/DataFixtures/files/ticket-parking-exemple.pdf`
- Modify : `src/DataFixtures/ExpenseFixtures.php` (références des dépenses ciblées), `CLAUDE.md` (tableau des fixtures)

**Interfaces :**
- Consumes : `ReceiptStorageInterface::store(string $id, string $sourcePath, string $extension): string` (déplace le fichier source : il faut lui passer une copie temporaire), `ReceiptDocument::__construct(string $personId, string $filename, string $mimeType, string $sha256)`, `ReceiptDocument::completeAnalysis(array $metadata)`, `ReceiptLine::__construct(string $documentId, int $lineNumber, \DateTimeImmutable $date, ?string $departure, ?string $arrival, ?float $amountHt, float $amountTtc, ?float $distanceKm, string $rawText)`, `ReceiptMatch::__construct(string $lineId, string $expenseId, int $confidence, ReceiptMatchStatus $status, array $reasons)`, `Expense::setReceipt()` et `Expense::setReceiptMetadata()`.
- Produces :
  - les constantes `ExpenseFixtures::ALICE_TOLL_2025_03_REF` (un péage d'Alice en mars 2025 dont le montant et la date correspondent au passage 1) et `ExpenseFixtures::ALICE_PARKING_REF` (un parking d'Alice en mars 2025) ;
  - pour Alice, après `task fixtures` : une facture de péage terminée avec 3 lignes, dont la ligne 1 rapprochée (`Confirmed`, confiance 95), la ligne 2 proposée (`Suggested`) et la ligne 3 sans rapprochement, ainsi qu'un ticket attaché au parking de référence.

- [ ] **Step 1 : vérifier qu'il n'y a rien aujourd'hui.** Run : `task fixtures`, puis une connexion avec Alice et `curl -k -H "Authorization: Bearer $TOKEN" "https://localhost/api/receipt-documents?personId=<id d'Alice>"`. Expected : liste vide.
- [ ] **Step 2 : ajouter les références** dans `ExpenseFixtures`, avec `addReference` sur les deux dépenses ciblées.
- [ ] **Step 3 : écrire `ReceiptFixtures`** (`DependentFixtureInterface` → `ExpenseFixtures`, `ReceiptStorageInterface` injecté par le constructeur). Elle copie chaque fichier versionné dans un fichier temporaire, appelle `store()`, calcule le `sha256` à partir du fichier source, et crée les entités décrites dans « Produces ». Le texte brut et les montants des lignes reprennent le contenu du PDF fictif.
- [ ] **Step 4 : vérifier.** Run : `task fixtures`, puis la même requête qu'au Step 1. Expected : 1 document terminé, 3 lignes, une ligne confirmée et une proposée. `GET /api/receipt-documents/{id}/file` → 200 `application/pdf`. Le parking de référence a un justificatif téléchargeable. Puis `task test` et `vendor/bin/phpstan` dans le conteneur : PASS.
- [ ] **Step 5 : mettre à jour le tableau des fixtures de `CLAUDE.md`** (ligne « Justificatifs » pour Alice).
- [ ] **Step 6 : commit** `feat(fixtures): facture de péage et ticket de parking de démonstration`

### Task 6 : captures Playwright

**Files :**
- Create : `docs/captures/captures.config.ts`, `docs/captures/run.ts`, `docs/captures/fixtures/releve-exemple.csv` (relevé fictif de 5 lignes au format attendu par `CsvImportModal.vue`), `docs/scripts/check-captures.ts`, `docs/tests/check-captures.test.ts`
- Modify : `docs/package.json` (dépendance de dev `playwright`, scripts `captures` et `check:captures`), `Taskfile.yml` (tâche `docs:captures`)

**Interfaces :**
- Consumes : les fixtures de la Task 5, et `/pricing` en accès anonyme (Task 4).
- Produces :
  - `interface CaptureSpec { id: string; route: string; anonymous?: boolean; actions?: CaptureAction[]; formats?: Array<'desktop' | 'mobile'> }`, avec par défaut les deux formats ;
  - `type CaptureAction = { click: string } | { fill: { selector: string; value: string } } | { setInputFiles: { selector: string; file: string } } | { waitFor: string }`. Les actions ne valident jamais un formulaire ;
  - `export const captures: CaptureSpec[]` ;
  - `findMissingCaptures(pages: Record<string, string>, produced: Set<string>): string[]`, qui renvoie `"<page> → /captures/<fichier>"` pour chaque image citée mais absente ;
  - scripts `captures` (`node captures/run.ts --base-url=<url>`, par défaut `http://localhost:5173`, le serveur Vite du frontend) et `check:captures`.

- [ ] **Step 1 : écrire les tests** de `findMissingCaptures`
  - `findMissingCaptures({ 'guide/demarrer.md': '![x](/captures/calendrier-desktop.png)' }, new Set(['calendrier-desktop.png']))` → `[]`
  - `findMissingCaptures({ 'guide/demarrer.md': '![x](/captures/inconnue-mobile.png)' }, new Set())` → `['guide/demarrer.md → /captures/inconnue-mobile.png']`
  - une image hors `/captures/` (par exemple `/logo.svg`) est ignorée.
- [ ] **Step 2 : lancer les tests.** Run : `cd docs && npm test`. Expected : FAIL.
- [ ] **Step 3 : implémenter `check-captures.ts`.** En script, il lit `guide/**/*.md` et `index.md`, compare avec `public/captures/`, affiche les manques et sort en code 1 s'il y en a.
- [ ] **Step 4 : relancer les tests.** Expected : PASS.
- [ ] **Step 5 : écrire `captures.config.ts`** avec les identifiants ci-dessous, que la Task 7 utilise. Chaque capture se fait dans l'année 2025, à la date figée.

  | id | Route et état |
  | --- | --- |
  | `calendrier` | `/calendar`, mars 2025 |
  | `jour-panneau` | `/calendar`, panneau « Votre journée » du 12/03/2025 ouvert |
  | `ajout-trajet` | formulaire d'ajout ouvert sur le type Trajet |
  | `ajout-repas` | formulaire d'ajout ouvert sur le type Repas |
  | `copie-journee` | mode pinceau actif avec trois jours sélectionnés, sans appliquer |
  | `ajout-groupe` | fenêtre d'ajout groupé de trajets ouverte |
  | `import-csv` | fenêtre d'import avec `releve-exemple.csv` chargé, sans valider |
  | `justificatifs` | `/receipts` |
  | `justificatif-detail` | facture de péage ouverte, avec ses passages (rapproché, proposé, libre) |
  | `trajets` | `/trips` |
  | `personnes` | `/persons` |
  | `recapitulatif` | `/summary`, année 2025 |
  | `recapitulatif-forfait` | `/summary`, salaire `32000` saisi, comparaison visible |
  | `parametres` | `/settings` |
  | `offre` | `/pricing`, anonyme |
  | `inscription` | `/register`, anonyme |
- [ ] **Step 6 : écrire `run.ts`.**
  - Chromium, un contexte par format.
  - Pour les captures connectées : connexion via `POST /api/auth/login`, puis `addInitScript` qui pose `jwt_token` et `fraiszen-theme=light` dans `localStorage`.
  - Horloge figée avec `page.clock` à la date des contraintes globales.
  - Attendre la fin des chargements avant chaque capture.
  - Écrire dans `public/captures/`.
  - À la première capture en échec, s'arrêter avec un message `capture <id> (<format>) : <erreur>` et sortir en code 1.
- [ ] **Step 7 : ajouter la tâche `docs:captures`.** Elle suppose `task up` et `task fixtures` déjà faits et le frontend lancé (`npm run dev`). Elle installe Chromium (`npx playwright install chromium`) puis lance `npm run captures`.
- [ ] **Step 8 : vérifier.** Run : `task fixtures && task docs:captures`. Expected : 32 fichiers PNG dans `docs/public/captures/`. Contrôle visuel : données de mars 2025, thème clair, aucun écran vide. Relancer la tâche : les fichiers sont identiques (`shasum` avant et après), sauf animation résiduelle à neutraliser.
- [ ] **Step 9 : commit** `feat(docs): captures Playwright du guide à partir des fixtures`

### Task 7 : rédaction du guide utilisateur

**Files :**
- Modify : `docs/index.md`, `docs/guide/demarrer.md`, `docs/.vitepress/config.ts` (menu `/guide/`, descriptions)
- Create : `docs/guide/saisir-ses-frais.md`, `docs/guide/gagner-du-temps.md`, `docs/guide/justificatifs.md`, `docs/guide/recapitulatif-et-declaration.md`, `docs/guide/compte-et-abonnement.md`, `docs/guide/questions-frequentes.md`, `docs/404.md`

**Interfaces :**
- Consumes : les identifiants de capture de la Task 6. Les images sont citées sous la forme `/captures/<id>-desktop.png`, avec la version mobile là où elle aide.
- Produces : 7 pages de guide et un accueil, chacun avec `title` et `description` en frontmatter, pour le référencement.

- [ ] **Step 1 : rédiger l'accueil** (`layout: home`). Il présente le produit en 4 blocs illustrés (calendrier, calcul du barème, justificatifs, récapitulatif) avec les captures `calendrier`, `ajout-trajet`, `justificatifs` et `recapitulatif`. Boutons : « Voir l'offre » → `/pricing` (lien externe au site VitePress) et « Créer un compte » → `/register`. Ajouter la mention « pas de conseil fiscal ».
- [ ] **Step 2 : rédiger les 7 pages**, selon le tableau « Guide utilisateur » de la spec et les règles de rédaction. Les sources sont `docs/dev/produit/regles-metier.md` et l'application. Aucun prix : renvoyer vers « Voir l'offre ».
- [ ] **Step 3 : écrire `404.md`**, avec un lien vers l'accueil du guide.
- [ ] **Step 4 : vérifier.** Run : `cd docs && npm run build:public && npm run check:public && npm run check:captures`. Expected : code 0 pour les trois, après un `task docs:captures`. Puis `grep -rnE "[0-9]+,[0-9]{2} ?€" docs/guide docs/index.md` : chaque montant trouvé doit être un exemple daté avec sa source.
- [ ] **Step 5 : commit** `docs(guide): guide utilisateur et page d'accueil`

### Task 8 : CI des PR et pipeline de release

**Files :**
- Modify : `.github/workflows/ci.yaml`, `.github/workflows/cd-prod.yml`, `docs/dev/deploiement/deployment.md`

**Interfaces :**
- Consumes : les scripts `test`, `build`, `build:public`, `check:public`, `captures` et `check:captures` (Tasks 1 et 6), ainsi que `docs_builder` (Task 3).
- Produces : l'artefact de workflow `captures` (contenu de `docs/public/captures/`), l'archive `captures.zip` jointe à chaque GitHub Release, et l'entrée `reuse_captures` (booléen, `false` par défaut) de `workflow_dispatch`.

- [ ] **Step 1 : `ci.yaml`, nouveau job `docs`.** Node 22, `npm ci` puis `npm test`, `npm run build` (site complet), `npm run build:public` et `npm run check:public`, avec `working-directory: docs`.
- [ ] **Step 2 : `cd-prod.yml`, déclencheur.** Ajouter `workflow_dispatch.inputs.reuse_captures` (`type: boolean`, `default: false`, description « Réutiliser les captures de la dernière release (correctif urgent) »).
- [ ] **Step 3 : `cd-prod.yml`, job `captures`**, avant `build`.
  - Sans réutilisation :
    - démarrer la pile de dev (`docker compose up -d --wait`, avec des variables factices comme dans `ci.yaml`) ;
    - charger les fixtures (commandes de `task fixtures` via `docker compose exec -T php …`) ;
    - lancer le frontend (`npm ci && npm run dev &`, attendre le port 5173), puis Chromium et `npm run captures` dans `docs/` ;
    - lancer `npm run check:captures`.
  - Avec `reuse_captures` : `gh release download --pattern captures.zip` depuis la dernière release, puis décompression dans `docs/public/captures/`.
  - Dans les deux cas : `actions/upload-artifact` nommé `captures`.
- [ ] **Step 4 : `cd-prod.yml`, job `build`.** Il ajoute `needs: captures`, et `actions/download-artifact` (`captures`) dans `docs/public/captures/` avant `docker/build-push-action`.
- [ ] **Step 5 : `cd-prod.yml`, job `release`.** Télécharger l'artefact `captures`, le zipper en `captures.zip` et l'ajouter comme fichier à `gh release create` (argument positionnel).
- [ ] **Step 6 : vérifier sans publier.**
  - Pousser la branche, puis contrôler que le job `docs` de la CI passe (Run : `gh pr checks`).
  - Valider la syntaxe des workflows avec `actionlint` (si disponible) ou en relisant les clés `needs` et `if`.
  - Lancer le job `captures` sur la branche avec `gh workflow run "CD — Production" --ref <branche> -f reuse_captures=false`, **seulement si l'utilisateur l'accepte** : le job `deploy` suivrait. Sinon, extraire le job dans un workflow temporaire `workflow_dispatch` non déployant pour le tester, puis le supprimer.
  - Expected : l'artefact `captures` contient 32 PNG.
- [ ] **Step 7 : documenter dans `docs/dev/deploiement/deployment.md`** le nouveau job `captures`, l'option `reuse_captures` (quand s'en servir, et le fait qu'elle reprend les captures de la dernière release) et l'archive jointe aux releases.
Dependabot : la configuration du dépôt est désactivée (`.github/dependabot.yaml.old`), donc rien à ajouter pour `docs/`.

- [ ] **Step 8 : commit** `ci(docs): captures et guide construits à chaque release`
