# Copier une journée sur une période (mode pinceau)

**Date** : 2026-12-08
**Statut** : En attente d'approbation

## Contexte et intention

Aujourd'hui, un frais se déclare **jour par jour** : le « ＋ » d'une case du calendrier (`CalendarView`) ouvre `ExpenseModal` pour une seule date, et « Dupliquer » rouvre la même fenêtre pour une seule autre date. Seuls les trajets ont une saisie en lot (`BulkTripModal` → `POST /api/expenses/bulk-travel`), dans une fenêtre en 3 étapes à part du calendrier.

Or une journée de travail type contient **plusieurs frais** (trajet + péage + repas, par exemple), et l'utilisateur les ressaisit tous, chaque jour. Il veut pouvoir **remplir une journée une fois, puis la recopier sur une période**, directement dans le calendrier, avec un geste intuitif (cliquer/glisser sur les jours), sans passer par un formulaire de période.

Décisions prises avec l'utilisateur :

- On répète une **journée type complète** (tous ses frais), pas un frais isolé.
- La journée type est une **vraie journée déjà saisie** (option A). Pas de modèles enregistrés pour l'instant.
- Sélection des jours en **mode pinceau**, qui reste actif quand on change de mois.
- Modèle de données inchangé : **un frais par jour et par type**. Une copie crée des frais ordinaires.
- Approche technique : **une action serveur « copier une journée »**, atomique (approche 2 ci-dessous).
- Les **justificatifs ne sont pas copiés**.

## Objectifs

- Copier tous les frais d'un jour source vers N jours cibles en une seule action.
- Sélectionner les jours cibles par clic/glissé dans le calendrier, sur plusieurs mois.
- Voir un aperçu avant de valider, et pouvoir annuler juste après.
- Pouvoir supprimer d'un coup tous les frais créés par une même copie (« série »).

## Non-objectifs

- Journées types enregistrées et nommées (« Bureau », « Télétravail ») : option B, plus tard. L'action serveur doit pouvoir être réutilisée par cette future fonctionnalité.
- Modifier en bloc les frais d'une série (changer le montant du repas sur toute la série, par exemple). *Choix de conception, à confirmer* : en v1, on ne fait que **supprimer** une série. Les frais d'une série restent modifiables un par un, comme aujourd'hui.
- Copier des justificatifs, des données OCR ou des rapprochements de la boîte à justificatifs.
- Copier vers une autre personne.
- Remplacer « Trajets récurrents » : il reste tel quel.

## Anti-objectifs (échec même si « ça marche »)

- Écraser ou dupliquer silencieusement un frais déjà présent.
- Laisser une série à moitié créée après une erreur.
- Changer les calculs existants du récapitulatif, du PDF ou du CSV : la migration et `seriesId` ne doivent rien modifier aux montants (test de non-régression). Les trajets copiés comptent naturellement dans le cumul annuel du barème kilométrique, comme des trajets saisis à la main.
- Un geste qui ne fonctionne pas sur téléphone.

## Approches envisagées

1. **Tout côté navigateur** : le calendrier relit les frais du jour source et appelle `POST /api/expenses` pour chaque frais × chaque jour. Aucun changement serveur, mais environ 60 appels pour un mois, pas d'atomicité (série à moitié créée en cas d'erreur), pas d'identifiant de série donc ni annulation ni suppression en bloc.
2. **Action serveur « copier une journée »** — **retenue**. Une requête (jour source + jours cibles). Le serveur clone les frais en une transaction, saute les doublons et marque les copies d'un identifiant de série. Les règles métier restent côté domaine (conformément à l'architecture DDD/CQRS du projet), et l'option B pourra réutiliser la commande.
3. **Création en lot générique** (`POST /api/expenses/bulk` acceptant une liste de frais arbitraires) : réutilisable (import CSV, etc.), mais la logique « recopier un jour » et la gestion des doublons resteraient dans le navigateur, et la validation par type serait dupliquée.

## Règles métier

**R1 — Source.** Le jour source est une date de la personne active. On copie **tous** ses frais, quel que soit le filtre de catégorie affiché dans le calendrier. S'il n'a aucun frais, la copie est impossible.

**R2 — Cibles.** Liste de dates `Y-m-d`, dédoublonnée, sans le jour source. Au plus 366 dates par requête (*choix de conception*). Les cibles peuvent être dans une autre année que la source.

**R3 — Doublons.** Pour chaque jour cible et chaque frais source : si le jour cible a **déjà un frais du même type** pour cette personne, ce frais n'est pas créé (les autres types du même jour le sont). La comparaison se fait avec les frais **existants avant la copie** : si la source contient deux frais du même type, ils sont tous deux copiés sur un jour cible vierge.

**R3 bis — Télétravail contre trajet.** Un même jour ne peut pas être à la fois en télétravail et au bureau. Si la source contient un trajet (`travel`) et que le jour cible a déjà du télétravail (`remote_work`), ou l'inverse, **le jour cible est sauté en entier** : aucun frais de la source n'y est créé. Décision de l'utilisateur.

Les frais sautés sont renvoyés dans la réponse, avec la raison : `skipped: [{ date, type, reason }]`, `reason` valant `same_type` (R3) ou `remote_work_conflict` (R3 bis, une entrée par frais source non créé).

**R4 — Ce qui est copié.** Type, description et tous les champs propres au type (trajet : départ, arrivée, distance, CV, véhicule, électrique, aller-retour ; péage : montant, départ, arrivée ; parking : montant, lieu ; repas : montant, contribution employeur, « sans justificatif »).

**R5 — Taux fiscaux de l'année cible.** Le forfait télétravail (`RemoteWorkExpense::dailyAllowance`) et la valeur du repas à domicile (`MealExpense::homeMealValue`) sont repris de la `FiscalConfig` **de l'année du jour cible**, avec les mêmes valeurs de repli que les handlers de création actuels (`CreateRemoteWorkExpenseCommandHandler`, `CreateMealExpenseCommandHandler`). Ils ne sont pas recopiés depuis le frais source.

**R6 — Ce qui n'est pas copié.** Justificatif (`receipt_*`), données OCR, date d'upload, rapprochements de la boîte à justificatifs. Les copies ont `createdAt`/`updatedAt` à l'instant de la copie.

**R7 — Atomicité.** Tout ou rien. Le `command.bus` a déjà le middleware `doctrine_transaction`.

**R8 — Série.** Toutes les copies d'une même action reçoivent le même identifiant de série (UUID). Le frais source n'en reçoit pas. Un frais copié modifié ensuite reste dans sa série.

**R9 — Week-ends et jours fériés (côté calendrier).** Quand on **glisse** sur une plage, les samedis, dimanches et jours fériés sont exclus automatiquement. Un **clic** sur un tel jour l'ajoute quand même (choix explicite). *Choix de conception.* Les jours fériés viennent de `GET /api/public-holidays/{year}`, chargés pour chaque année touchée. Le serveur ne filtre pas les week-ends/fériés : il copie sur les dates reçues.

## Serveur

### Données

- Nouvelle colonne `expense.series_id` `VARCHAR(36) NULL` + index (`IDX_EXPENSE_SERIES`), via une migration Doctrine (exécutée au démarrage du conteneur en prod).
- `Expense` expose `seriesId(): ?string` ; `baseArray()` ajoute `'seriesId'`. Le type TS `BaseExpense` gagne `seriesId: string | null`.

### Commande « copier une journée »

`src/Expense/Application/Command/CopyExpenseDay/`

- `CopyExpenseDayCommand { personId, sourceDate, targetDates[] }`
- `CopyExpenseDayCommandHandler` (command.bus) :
  1. charge les frais de la personne au jour source (`findByPersonAndPeriod`) ; aucun → exception métier (400) ;
  2. charge en une requête les frais existants de la personne entre la plus petite et la plus grande date cible, indexés par date + type ;
  3. pour chaque date cible : saute le jour entier si R3 bis ; sinon, pour chaque frais source, saute si R3, sinon crée la copie (R4–R6) avec l'identifiant de série ;
  4. renvoie `{ seriesId, created, skipped: [{ date, type, reason }] }`.
- La fabrication d'une copie (quel constructeur appeler par type, quels champs reprendre) vit dans le **domaine** — par exemple une méthode `copyTo(...)` par sous-classe ou un service de domaine. Le choix exact est laissé au développeur, tant que l'ajout d'un nouveau type de frais oblige à traiter sa copie (pas de `default` silencieux).

### Commande « supprimer une série »

`DeleteExpenseSeriesCommand { personId, seriesId }` → supprime les frais de cette personne portant ce `seriesId`, **sauf ceux qui ont reçu depuis un justificatif (`receipt_filename` non nul) ou un rapprochement (`receipt_match` pointant sur le frais)** : ils sont conservés, pour ne jamais perdre un justificatif téléversé par l'utilisateur (*choix de conception*). Renvoie `{ deleted, kept }`. Nouvelle méthode de dépôt `findBySeries(personId, seriesId)`. Les frais supprimés n'ayant ni fichier ni rapprochement, aucun nettoyage du stockage n'est nécessaire. Juste après une copie (« Annuler » du toast), aucune copie n'a de justificatif : tout est supprimé.

### Routes (dans `ExpenseController`, contrôleur mince)

| Méthode | Route | Corps / réponse |
|---|---|---|
| POST | `/api/expenses/copy-day` | `{ personId, sourceDate, targetDates[] }` → `201 { seriesId, created, skipped }` |
| DELETE | `/api/expenses/series/{seriesId}?personId=…` | → `200 { deleted, kept }` |

- Vérification d'appartenance : `ownershipGuard->assertPersonBelongsToUser(personId, currentUser)` sur les deux routes (comme `bulk-travel`). La suppression filtre sur `personId` + `seriesId`, donc un `seriesId` d'un autre utilisateur ne supprime rien.
- Erreurs de saisie (dates invalides, liste vide, > 366) → `400 { error }`. Jour source sans frais → exception métier, code HTTP selon le mapping existant de l'`ExceptionListener` (`\DomainException` → 422).
- Les routes sont sous `/api/expenses`, donc soumises au `SubscriptionMiddleware` comme le reste.

### Tests (PHPUnit, `tests/Unit/Expense/…`)

- Copie de chaque type de frais : champs copiés, justificatif non copié, série posée, source inchangée.
- R3 : jour cible avec un frais du même type → sauté et renvoyé ; autres types du même jour créés.
- R3 bis : source avec trajet + jour cible en télétravail → jour entier sauté ; source en télétravail + jour cible avec trajet → idem ; source sans trajet ni télétravail → pas de blocage.
- R5 : source en 2025, cible en 2026 → taux 2026.
- Jour source vide, dates invalides, plus de 366 dates → erreur.
- Suppression de série : ne touche ni la source, ni les frais d'une autre personne ; conserve les copies qui ont un justificatif ou un rapprochement et les compte dans `kept`.
- Non-régression : récapitulatif, PDF et CSV identiques avant/après la migration pour des frais existants.
- HTTP : appartenance de la personne vérifiée sur les deux routes.

## Calendrier (frontend)

### Entrer en mode pinceau

- Bouton **« Copier cette journée »** dans le panneau « Votre journée » (`day-panel`), visible seulement si le jour a au moins un frais.
- Sur ordinateur, **glisser depuis la case d'un jour** qui a des frais (poignée dans `day-selector`) active le pinceau avec ce jour comme source et peint la plage survolée.

### Pendant le mode pinceau

```
┌ Copie de lun. 3 mars : Trajet · Péage · Repas ─────────── [Quitter] ┐
 Lun   Mar   Mer   Jeu   Ven   Sam   Dim
 [3]●  [4]▓  [5]▓  [6]▓  [7]▓   8     9        ▓ = jour peint
 [10]▓ [11]▓ [12]⚠ [13]▓ [14]▓  15    16       ⚠ = déjà un repas : sera sauté
└ 9 jours · 25 frais · 1 repas déjà saisi ─────── [Annuler] [Appliquer] ┘
```

- Un bandeau rappelle la source et ses frais. La case source est marquée.
- **Clic** sur un jour : l'ajoute ou le retire. **Glisser** : ajoute la plage (R9). Sur téléphone, on touche les jours un par un : pas de glisser, donc pas de conflit avec le défilement.
- Changer de mois/semaine garde la sélection.
- Les jours qui ont déjà un frais d'un type présent dans la source affichent un indicateur (⚠ + info-bulle « Repas déjà saisi : ne sera pas copié »), et les jours sautés en entier un indicateur distinct (« Jour en télétravail : ne sera pas copié », ou « Jour avec trajet » dans l'autre sens), d'après les frais chargés pour le mois affiché. Le serveur reste juge (R3, R3 bis).
- Barre du bas : nombre de jours, nombre de frais qui seront créés, doublons connus. Pas de total en euros : le montant d'un trajet dépend du barème annuel (`TravelExpense::amount()` vaut 0) — on peut afficher les km cumulés à la place (*choix de conception*).
- Ouvrir le détail d'un frais est désactivé en mode pinceau. **Échap** ou « Quitter » sort sans rien créer.

### Après « Appliquer »

- Appel `POST /api/expenses/copy-day`, rechargement du mois, sortie du mode pinceau.
- Toast : « 25 frais créés · 1 déjà présent — **Annuler** ». « Annuler » appelle `DELETE /api/expenses/series/{seriesId}`. Le composant de toast actuel (`useToast`) n'a pas de bouton d'action : il faut l'ajouter. Durée d'affichage du toast avec action : environ 10 s (*choix de conception*).

### Série dans la fiche d'un frais

Dans `ExpenseModal`, en consultation d'un frais qui a un `seriesId` : mention « Fait partie d'une copie de journée » et bouton **« Supprimer toute la série »** (confirmation via `ConfirmModal`, qui précise que les frais avec un justificatif sont conservés). Après suppression, si `kept > 0`, le toast l'indique (« 12 frais supprimés · 2 conservés car ils ont un justificatif »).

### Accessibilité

- Les jours restent des `gridcell` focusables ; en mode pinceau, **Entrée/Espace** ajoute ou retire le jour (au lieu d'ouvrir le jour).
- `aria-selected` reflète l'état peint ; le bandeau et la barre sont annoncés (`role="status"`).

### Code concerné

- `frontend/src/views/CalendarView.vue` : état du pinceau, rendu des cases, bandeau, barre.
- Probablement un composable `useDayCopyBrush` pour l'état (source, dates peintes, glissé, fériés par année), afin de ne pas alourdir la vue.
- `frontend/src/api/expenseApi.ts` : `copyDay`, `deleteSeries`.
- `frontend/src/types/index.ts` : `seriesId`.
- `frontend/src/composables/useToast.ts` + `ToastContainer.vue` : toast avec action.
- `frontend/src/components/expense/ExpenseModal.vue` : bloc série.

Vérification : `npm run typecheck` et `npm run build` (pas de tests unitaires frontend dans le projet aujourd'hui), plus une recette manuelle sur ordinateur et téléphone.

## Laissé au développeur

- Forme exacte de la copie dans le domaine (méthode par sous-classe ou service), dans la limite de « pas de `default` silencieux ».
- Découpage du composable et du rendu dans `CalendarView`.
- Visuel exact du bandeau, de la barre et des cases peintes, dans le style existant (`workspace.css`).
- Ordre de livraison (serveur puis calendrier, par exemple), à condition que chaque étape laisse l'application utilisable.
