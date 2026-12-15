# Flash des offres et redirections 401/402 — Plan d'implémentation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Un abonné ne voit plus la carte des offres au chargement, un non-abonné peut utiliser la page tarifs, et un mauvais mot de passe affiche son message d'erreur.

**Architecture:** Les trois décisions (rediriger ou non après une erreur API, montrer la carte, montrer le menu) vivent dans des fonctions TypeScript pures testées sous Node. `http.ts` et `App.vue` ne font que les appliquer. Aucun changement côté serveur.

**Tech Stack:** Vue 3, vue-router 4, Pinia, Axios, TypeScript, `node --test`.

**Spec:** pas de document séparé ; le diagnostic ci-dessous fait référence.

## Diagnostic

| # | Symptôme (mesuré dans Chromium, build de production, API simulée à 150 ms) | Cause |
|---|---|---|
| 1 | Non-abonné : `/pricing` se recharge en boucle (13 chargements en 4 s environ) | `http.ts:18` compare `/app/pricing` à `/pricing` : en production, Vite sert l'app sous `/app/` |
| 2 | Mauvais mot de passe : la page se recharge, le message disparaît | `http.ts:14`, même comparaison avec `/login` |
| 3 | Abonné : carte « Découvrir les offres » visible environ 165 ms au chargement, 11 ms à la déconnexion | `App.vue:20` : `user` encore `null`, donc statut différent de `active` |
| 4 | Anonyme : menu complet visible environ 12 ms à l'ouverture de `/login` | `App.vue:55` : avant la première navigation, `route.meta` est vide, donc la page est jugée privée |

## Global Constraints

- Branche `fix/flash-offres-redirections`, créée depuis `origin/develop` ; PR vers `develop`.
- Ne pas committer `.DS_Store` ni `.impeccable/config.json` : `git add` fichier par fichier.
- Commandes depuis `frontend/` : `npm test`, `npm run typecheck`.
- Les imports des modules testés sous Node gardent l'extension `.ts` et n'utilisent pas l'alias `@/`.
- Pas de push ni de PR sans accord explicite.

## Review Focus

1. **Jeton expiré à l'ouverture de `/login`** : le formulaire s'affiche, sans page vide ni boucle → Task 1, test « jeton expiré sur /login ».
2. **Jeton d'impersonation expiré (`sessionStorage`)** : il est effacé comme celui de `localStorage`, sinon `/login` boucle → Task 1, étape 3, contrôlé en Task 3.
3. **Abonné en échec de paiement (`past_due`)** : il arrive sur `/pricing` et y reste → Task 1, test « 402 sur la page tarifs ».
4. **Développement local, où la base est `/` et non `/app/`** : même comportement → Task 1, tests joués avec les deux bases.
5. **Compte sans abonnement** : la carte des offres reste visible une fois le compte chargé → Task 2, test « statut null ».

---

### Task 1: Redirections après une erreur 401 ou 402

**Files:**
- Create: `frontend/src/api/errorRedirect.ts`
- Modify: `frontend/src/api/http.ts:11-23`
- Modify: `docs/dev/frontend.md:28`
- Test: `frontend/tests/errorRedirect.test.ts`

**Interfaces:**
- Produces: `redirectForError(status: number | undefined, requestUrl: string | undefined, pathname: string, base: string): '/login' | '/pricing' | null`

- [ ] **Step 1: Écrire les tests**

```ts
for (const base of ['/', '/app/']) {
  test(`402 sur la page tarifs : on y reste (base ${base})`, () => {
    assert.equal(redirectForError(402, '/persons', `${base}pricing`, base), null)
  })
  test(`402 ailleurs : vers les tarifs (base ${base})`, () => {
    assert.equal(redirectForError(402, '/persons', `${base}calendar`, base), '/pricing')
  })
  test(`mauvais mot de passe : pas de rechargement (base ${base})`, () => {
    assert.equal(redirectForError(401, '/auth/login', `${base}login`, base), null)
  })
  test(`jeton expiré sur /login : retour à un formulaire propre (base ${base})`, () => {
    assert.equal(redirectForError(401, '/auth/me', `${base}login`, base), '/login')
  })
  test(`session expirée ailleurs : vers /login (base ${base})`, () => {
    assert.equal(redirectForError(401, '/expenses', `${base}summary`, base), '/login')
  })
}
test('URL tapée sans la base : reconnue aussi', () => {
  assert.equal(redirectForError(402, '/persons', '/pricing', '/app/'), null)
})
test('autres erreurs et panne réseau : aucune redirection', () => {
  assert.equal(redirectForError(500, '/persons', '/app/calendar', '/app/'), null)
  assert.equal(redirectForError(undefined, '/persons', '/app/calendar', '/app/'), null)
})
```

- [ ] **Step 2: Vérifier l'échec** — `npm test` → échec, module `errorRedirect.ts` introuvable.
- [ ] **Step 3: Implémenter `redirectForError` et le brancher dans `http.ts`**

Un 401 se juge sur la requête (`/auth/login` = identifiants refusés), pas sur la page. Un 402 se juge sur la page, une fois `base` retirée. `http.ts` passe `err.config?.url`, `window.location.pathname` et `import.meta.env.BASE_URL`. Si le résultat est `/login`, il retire `jwt_token` de `localStorage` **et** de `sessionStorage` avant de rediriger.

- [ ] **Step 4: Documenter** — dans `docs/dev/frontend.md:28`, décrire le 402, le 401 et l'exception de `/auth/login`.
- [ ] **Step 5: Vérifier** — `npm test` et `npm run typecheck` passent.
- [ ] **Step 6: Committer** — `fix(front): ne plus recharger en boucle la page tarifs ni effacer l'erreur de connexion`

### Task 2: Carte des offres et menu au chargement

**Files:**
- Modify: `frontend/src/utils/subscriptionStatus.ts`
- Modify: `frontend/src/router/guard.ts:17-22`
- Modify: `frontend/src/App.vue:20,55`
- Test: `frontend/tests/subscriptionStatus.test.ts`, `frontend/tests/guard.test.ts`

**Interfaces:**
- Produces: `shouldPromoteOffers(user: { subscriptionStatus: string | null } | null): boolean`
- Produces: `showsAppShell(meta: RouteMeta, hasToken: boolean, resolved: boolean): boolean`

- [ ] **Step 1: Écrire les tests**

```ts
test('compte pas encore chargé : pas de carte des offres', () => {
  assert.equal(shouldPromoteOffers(null), false)
})
test('abonné : pas de carte', () => {
  assert.equal(shouldPromoteOffers({ subscriptionStatus: 'active' }), false)
})
test('statut null, annulé, inactif ou en retard : carte affichée', () => {
  for (const s of [null, 'canceled', 'inactive', 'past_due']) {
    assert.equal(shouldPromoteOffers({ subscriptionStatus: s }), true, String(s))
  }
})
test('première navigation en cours : menu seulement si connecté', () => {
  assert.equal(showsAppShell({}, false, false), false)
  assert.equal(showsAppShell({}, true, false), true)
})
```

Ajouter `true` en troisième argument aux quatre assertions existantes de `showsAppShell`.

- [ ] **Step 2: Vérifier l'échec** — `npm test` → échec, `shouldPromoteOffers` n'est pas exportée.
- [ ] **Step 3: Implémenter les deux fonctions et les brancher dans `App.vue`**

`resolved` vaut `route.matched.length > 0`. Un utilisateur connecté garde ainsi son menu dès l'ouverture, sans la carte.

- [ ] **Step 4: Vérifier** — `npm test` et `npm run typecheck` passent.
- [ ] **Step 5: Committer** — `fix(front): ne plus afficher la carte des offres avant le chargement du compte`

### Task 3: Contrôle dans le navigateur

Aucun fichier du dépôt n'est modifié : build de production hors du projet, rejoué dans Chromium avec l'API simulée, relevé image par image.

- [ ] **Step 1: Rejouer les scénarios et comparer**

| Scénario | Attendu |
|---|---|
| Abonné, ouverture du calendrier | carte jamais visible, menu visible |
| Anonyme, ouverture de `/login` | ni carte ni menu |
| Abonné, connexion puis déconnexion | carte jamais visible |
| Non-abonné, ouverture du calendrier | 2 chargements au plus, puis page tarifs stable |
| Mauvais mot de passe | 1 seul chargement, message visible |
| Jeton expiré sur `/login` (`localStorage`, puis `sessionStorage`) | formulaire visible, 2 chargements au plus |
