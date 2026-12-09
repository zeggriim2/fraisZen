# Copier une journée (mode pinceau) — Plan d'implémentation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Recopier tous les frais d'un jour sur des jours choisis au pinceau dans le calendrier, en une action atomique, annulable, avec suppression de série.

**Architecture:** Côté serveur, une commande CQRS `CopyExpenseDay` clone les frais du jour source via une méthode de domaine abstraite `Expense::copyTo()` et marque les copies d'un `seriesId` ; une commande `DeleteExpenseSeries` supprime une série en épargnant les frais avec justificatif. Côté calendrier, la logique de sélection et de conflits vit dans un module TS pur testé sous Node, et `CalendarView` ne fait que l'afficher.

**Tech Stack:** PHP 8.5 / Symfony 8 / Doctrine ORM 3 / Messenger (`command.bus` avec `doctrine_transaction`) / Pest ; Vue 3 + TypeScript + Pinia ; Node 26 (`node --test`, types supprimés nativement).

**Spec:** `docs/superpowers/specs/2026-12-08-copie-journee-pinceau-design.md` (lire en entier avant de commencer ; les règles R1–R9 y sont numérotées).

## Global Constraints

- Architecture DDD + CQRS : aucune règle métier dans les contrôleurs ; contrôleurs minces qui délèguent au bus.
- Commandes via `task` (Docker) côté serveur : `task test -- <fichier>` ; côté frontend, hors Docker, depuis `frontend/` : `npm run typecheck`, `npm test`.
- Copie : au plus **366** dates cibles par requête.
- Repli fiscal (identique aux handlers existants) : télétravail **2.70**, repas à domicile **5.35**.
- Justificatifs, OCR et rapprochements **jamais** copiés.
- Raisons de saut : exactement `same_type` et `remote_work_conflict`.
- Libellés UI en français, ceux de la spec mot pour mot : « Copier cette journée », « Supprimer toute la série », « Fait partie d'une copie de journée ».
- Commits : messages Conventional Commits en français, **sans ligne `Co-Authored-By`**. Ne jamais committer les 5 fichiers Brevo modifiés présents dans l'arbre de travail (`compose.vps.yaml`, `config/services.yaml`, `docs/deployment.md`, `RequestPasswordResetCommandHandler.php` et son test) : `git add` fichier par fichier uniquement.
- Ne pas pousser ni ouvrir de PR sans accord explicite de l'utilisateur.

## Review Focus

1. **Copie à cheval sur deux années** (source en décembre 2025, cibles en janvier 2026) : les taux de l'année cible s'appliquent, et le calendrier charge les jours fériés des deux années → tests Task 2 (`taux de l'année cible`) et Task 5 (`fériés de deux années`).
2. **Jour source qui contient lui-même deux frais du même type** (deux péages) : les deux sont copiés sur un jour vierge, aucun sur un jour qui a déjà un péage → test Task 2 (`deux frais du même type dans la source`).
3. **Le jour source figure dans les cibles, ou une date est en double** : ignorée silencieusement, pas d'erreur ni de doublon → test Task 2 (`source et doublons ignorés`).
4. **Série dont une copie a été rattachée à un justificatif de la boîte (rapprochement sans fichier)** : conservée, comptée dans `kept` → test Task 3 (`rapprochement conservé`).
5. **Glisser qui commence ou finit sur un week-end, ou glisser vers l'arrière** (du 14 au 3) : même plage, week-ends exclus, clic seul sur un samedi l'ajoute → tests Task 5 (`plage inversée`, `clic sur un samedi`).

---

### Task 1: `seriesId` et copie de domaine par type de frais

**Files:**
- Create: `src/Expense/Domain/ValueObject/ExpenseCopyRates.php`
- Create: `migrations/Version20261208000000.php`
- Modify: `src/Expense/Domain/Entity/Expense.php` (colonne, getter, `baseArray()`, méthode abstraite)
- Modify: `src/Expense/Domain/Entity/{TravelExpense,RemoteWorkExpense,TollExpense,MealExpense,ParkingExpense}.php`
- Modify: `frontend/src/types/index.ts` (`BaseExpense.seriesId: string | null`)
- Test: `tests/Unit/Expense/Domain/ExpenseCopyTest.php`, `tests/Unit/Expense/Application/Query/GetExpensesSummaryQueryHandlerTest.php`

**Interfaces:**
- Produces:
  - `final readonly class ExpenseCopyRates { __construct(public float $remoteWorkDailyAllowance, public float $homeMealValue) }`
  - `Expense::seriesId(): ?string`
  - `abstract public function copyTo(ExpenseId $id, \DateTimeImmutable $date, string $seriesId, ExpenseCopyRates $rates): static;` sur `Expense`, implémentée dans chaque sous-classe (pas d'implémentation par défaut dans la classe de base).
  - `toArray()` de tout frais contient la clé `seriesId`.
  - Colonne `expense.series_id VARCHAR(36) DEFAULT NULL`, index `IDX_EXPENSE_SERIES`.

- [ ] **Step 1: Write the failing tests** dans `ExpenseCopyTest.php` (Pest), avec `$rates = new ExpenseCopyRates(2.90, 5.60)`, `$date = new DateTimeImmutable('2026-01-12')`, `$series = '0b0d6c1e-9a7f-4a8e-9a54-2f8f3c1d7e10'` :
  - `it('copie un trajet avec tous ses champs')` : source `TravelExpense` (Paris→La Défense, 18 km, 5 CV, aller-retour, voiture, électrique, description « bureau ») → copie : même départ/arrivée/distance/CV/aller-retour/véhicule/électrique/description, `date` = 2026-01-12, `seriesId` = `$series`, `id` ≠ source.
  - `it('copie un péage, un parking et un repas avec leurs champs')` : péage 7.40 A6→A7 ; parking 12.00 lieu « Gare » ; repas 14.00, contribution 4.50, `withoutReceipt` false → valeurs identiques sur la copie.
  - `it('applique les taux fournis au télétravail et au repas')` : source télétravail à 2.70 → copie `amount()` = 2.90 ; source repas `homeMealValue` 5.35 → copie `homeMealValue()` = 5.60.
  - `it('ne copie pas le justificatif')` : source avec `setReceipt('a.pdf','application/pdf')` et `setReceiptMetadata('abc…', ['k'=>1], new DateTimeImmutable())` → copie : `receiptFilename()`, `receiptMimeType()`, `receiptSha256()`, `receiptOcrData()`, `receiptUploadedAt()` tous `null`.
  - `it('laisse la source intacte et sans série')` : après copie, source `seriesId()` `null`, date inchangée.
  - `it('expose seriesId dans toArray')` : copie → `toArray()['seriesId']` = `$series` ; frais neuf → `null`.
  - Non-régression, dans `tests/Unit/Expense/Application/Query/GetExpensesSummaryQueryHandlerTest.php` (nouveau) : `it('donne le même récapitulatif pour des copies que pour une saisie à la main')` — un jeu de frais 2026 (trajet, télétravail, péage, repas, parking) saisis à la main sur 3 jours, et le même jeu obtenu par `copyTo` du premier jour vers les deux autres avec les taux 2026 → `GetExpensesSummaryQueryHandler` (dépôt et `FiscalConfigRepositoryInterface` mockés, `KilometricAllowanceCalculator` avec ses dépendances mockées) renvoie un tableau identique dans les deux cas.

- [ ] **Step 2: Run** `task test -- tests/Unit/Expense/Domain/ExpenseCopyTest.php` — Expected: FAIL (classe `ExpenseCopyRates` introuvable).

- [ ] **Step 3: Implement** `ExpenseCopyRates`, la colonne/getter/`baseArray()` dans `Expense`, et `copyTo()` dans chaque sous-classe : construire une nouvelle instance via le constructeur de la sous-classe avec les champs propres au type (R4) et les taux de `$rates` (R5), puis poser `seriesId` (propriété `protected ?string $seriesId = null` sur `Expense`, posée par la sous-classe sur l'instance créée).

- [ ] **Step 4: Écrire la migration** `Version20261208000000` : `up` = `ALTER TABLE expense ADD series_id VARCHAR(36) DEFAULT NULL` + `CREATE INDEX IDX_EXPENSE_SERIES ON expense (series_id)` ; `down` inverse. Vérifier : `task sf -- doctrine:migrations:migrate -n` puis `task sf -- doctrine:schema:validate` → « The database schema is in sync with the mapping files ».

- [ ] **Step 5: Run** `task test` (suite complète) — Expected: PASS, y compris les tests d'export existants (non-régression). `cd frontend && npm run typecheck` — Expected: aucune erreur.

- [ ] **Step 6: Commit**

```bash
git add src/Expense/Domain migrations/Version20261208000000.php tests/Unit/Expense/Domain/ExpenseCopyTest.php tests/Unit/Expense/Application/Query/GetExpensesSummaryQueryHandlerTest.php frontend/src/types/index.ts
git commit -m "feat(expense): copie de domaine des frais et identifiant de série"
```

---

### Task 2: Commande « copier une journée »

**Files:**
- Create: `src/Expense/Application/Command/CopyExpenseDay/CopyExpenseDayCommand.php`
- Create: `src/Expense/Application/Command/CopyExpenseDay/CopyExpenseDayCommandHandler.php`
- Create: `src/Expense/Application/Command/CopyExpenseDay/CopyExpenseDayResult.php`
- Create: `src/Expense/Domain/Exception/EmptySourceDayException.php` (`extends \DomainException` → 422 via `ExceptionListener`)
- Create: `src/Expense/Domain/Exception/InvalidCopyRequestException.php` (`extends \InvalidArgumentException`)
- Create: `src/Expense/Domain/Service/DayCopyPolicy.php`
- Test: `tests/Unit/Expense/Application/Command/CopyExpenseDayCommandHandlerTest.php`

**Interfaces:**
- Consumes: Task 1 (`copyTo`, `ExpenseCopyRates`, `seriesId`) ; `ExpenseRepositoryInterface::findByPersonAndPeriod/save` ; `FiscalConfigRepositoryInterface::findByYear(int)` (`remoteWorkDailyAllowance()`, `homeMealValue()`).
- Produces:
  - `final readonly class CopyExpenseDayCommand { __construct(public string $personId, public string $sourceDate, /** @var string[] */ public array $targetDates) }`
  - `CopyExpenseDayCommandHandler::__invoke(CopyExpenseDayCommand): CopyExpenseDayResult` (bus `command.bus`)
  - `final readonly class CopyExpenseDayResult { __construct(public string $seriesId, public int $created, /** @var list<array{date:string,type:string,reason:string}> */ public array $skipped) ; toArray(): array }` → `['seriesId'=>…, 'created'=>…, 'skipped'=>[…]]`
  - `DayCopyPolicy::skipReasons(array $sourceTypes, array $existingTypesOnTarget): array<string,string>` — pour un jour cible, renvoie `type source => raison` des frais à sauter (R3, R3 bis). Types en valeurs d'`ExpenseType` (`travel`, `remote_work`…).

- [ ] **Step 1: Write the failing tests** (dépôts mockés ; capter les `save()` dans un tableau) :
  - `it('copie chaque frais du jour source sur chaque jour cible')` : source 2026-03-02 = trajet + péage + repas ; cibles 03, 04 → 6 `save`, tous avec le même `seriesId` (UUID), dates attendues ; résultat `created` 6, `skipped` [].
  - `it('saute un frais du même type déjà présent')` : cible 03 a déjà un repas → repas non créé sur le 03, trajet et péage créés ; `skipped` = `[['date'=>'2026-03-03','type'=>'meal','reason'=>'same_type']]`.
  - `it('saute tout le jour si télétravail contre trajet')` : source trajet + repas, cible 03 a un télétravail → rien créé le 03 ; `skipped` contient `travel` et `meal` du 03 avec `remote_work_conflict`. Et l'inverse : source télétravail, cible avec trajet → idem.
  - `it('ne bloque pas un jour sans conflit télétravail/trajet')` : source péage + repas, cible avec télétravail → péage et repas créés.
  - `it('copie deux frais du même type dans la source')` : source = 2 péages ; cible vierge → 2 péages ; cible avec un péage → 0 péage, 2 entrées `same_type`.
  - `it('applique les taux de l\'année cible')` : source 2025-12-29 télétravail ; cible 2026-01-05 ; `findByYear(2026)` → config 2.90 / 5.60 → copie `amount()` 2.90. Si `findByYear` renvoie `null` → 2.70 et 5.35.
  - `it('ignore la source et les doublons dans les cibles')` : cibles [03, 03, 02(source)] → frais créés seulement le 03, une fois.
  - `it('refuse un jour source vide')` → `EmptySourceDayException`.
  - `it('refuse des cibles invalides')` : `[]`, `['2026-13-01']`, `['03/03/2026']`, 367 dates distinctes → `InvalidCopyRequestException`.
  - Tests directs de `DayCopyPolicy::skipReasons` pour les quatre cas ci-dessus (table de cas Pest `with([...])`).

- [ ] **Step 2: Run** `task test -- tests/Unit/Expense/Application/Command/CopyExpenseDayCommandHandlerTest.php` — Expected: FAIL (classes absentes).

- [ ] **Step 3: Implement** `DayCopyPolicy` (pur, sans dépendance), puis le handler : valider et normaliser les cibles (format `Y-m-d` strict via `DateTimeImmutable::createFromFormat('!Y-m-d')` + aller-retour de format, dédoublonnage, retrait de la source, 1 ≤ n ≤ 366) ; charger la source (journée entière : de `Y-m-d 00:00:00` à `Y-m-d 23:59:59`) ; charger en **une** requête les frais existants entre la plus petite et la plus grande cible, indexés `date => types` ; résoudre `ExpenseCopyRates` une fois par année cible ; boucle jour → `skipReasons` → `copyTo` + `save`. `seriesId` = `Uuid::v4()` (comme `ExpenseId::generate()`).

- [ ] **Step 4: Run** le test — Expected: PASS. Puis `task test` — Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add src/Expense/Application/Command/CopyExpenseDay src/Expense/Domain/Exception/EmptySourceDayException.php src/Expense/Domain/Exception/InvalidCopyRequestException.php src/Expense/Domain/Service/DayCopyPolicy.php tests/Unit/Expense/Application/Command/CopyExpenseDayCommandHandlerTest.php
git commit -m "feat(expense): commande de copie d'une journée sur plusieurs jours"
```

---

### Task 3: Commande « supprimer une série »

**Files:**
- Create: `src/Expense/Application/Command/DeleteExpenseSeries/DeleteExpenseSeriesCommand.php`
- Create: `src/Expense/Application/Command/DeleteExpenseSeries/DeleteExpenseSeriesCommandHandler.php`
- Modify: `src/Expense/Domain/Repository/ExpenseRepositoryInterface.php` + `src/Expense/Infrastructure/Persistence/DoctrineExpenseRepository.php`
- Modify: `src/Expense/Domain/Repository/ReceiptDocumentRepositoryInterface.php` + `src/Expense/Infrastructure/Persistence/DoctrineReceiptDocumentRepository.php`
- Test: `tests/Unit/Expense/Application/Command/DeleteExpenseSeriesCommandHandlerTest.php`

**Interfaces:**
- Consumes: Task 1 (`seriesId`, `receiptFilename()`).
- Produces:
  - `ExpenseRepositoryInterface::findBySeries(string $personId, string $seriesId): array` (`Expense[]`, filtre `personId` **et** `seriesId`)
  - `ReceiptDocumentRepositoryInterface::expenseIdsWithMatches(array $expenseIds): array` (`string[]` des ids ayant au moins une ligne `receipt_match`, toutes statuts confondus ; tableau vide en entrée → `[]` sans requête)
  - `DeleteExpenseSeriesCommand { __construct(public string $personId, public string $seriesId) }`
  - `DeleteExpenseSeriesCommandHandler::__invoke(DeleteExpenseSeriesCommand): array{deleted:int, kept:int}`

- [ ] **Step 1: Write the failing tests** (dépôts mockés) :
  - `it('supprime toutes les copies sans justificatif')` : 3 frais de série → 3 `delete`, `['deleted'=>3,'kept'=>0]`.
  - `it('conserve une copie avec justificatif')` : un frais avec `setReceipt('t.pdf','application/pdf')` → non supprimé, `kept` 1.
  - `it('conserve une copie rapprochée')` : `expenseIdsWithMatches` renvoie l'id d'un frais sans fichier → non supprimé, `kept` 1.
  - `it('ne renvoie rien pour une série inconnue ou d\'une autre personne')` : `findBySeries` → `[]` → `['deleted'=>0,'kept'=>0]`, aucun `delete`.

- [ ] **Step 2: Run** `task test -- tests/Unit/Expense/Application/Command/DeleteExpenseSeriesCommandHandlerTest.php` — Expected: FAIL.

- [ ] **Step 3: Implement** les deux méthodes de dépôt (Doctrine : `WHERE e.personId = :p AND e.seriesId = :s` ; `SELECT DISTINCT m.expenseId FROM ReceiptMatch m WHERE m.expenseId IN (:ids)`) et le handler.

- [ ] **Step 4: Run** le test puis `task test` — Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add src/Expense/Application/Command/DeleteExpenseSeries src/Expense/Domain/Repository src/Expense/Infrastructure/Persistence tests/Unit/Expense/Application/Command/DeleteExpenseSeriesCommandHandlerTest.php
git commit -m "feat(expense): suppression d'une série de frais copiés"
```

---

### Task 4: Routes HTTP et client API

**Files:**
- Modify: `src/Expense/Infrastructure/Http/ExpenseController.php` (deux actions, déclarées **avant** les routes `/{id}`)
- Modify: `frontend/src/api/expenseApi.ts`
- Modify: `frontend/src/types/index.ts`

**Interfaces:**
- Consumes: Task 2 et Task 3 (commandes, résultats, exceptions).
- Produces:
  - `POST /api/expenses/copy-day` `{ personId, sourceDate, targetDates[] }` → `201` + `CopyExpenseDayResult::toArray()` ; `InvalidCopyRequestException` → `400 { error }` (catch dans l'action, comme `create`) ; jour source vide → `422` (via `ExceptionListener`).
  - `DELETE /api/expenses/series/{seriesId}?personId=…` (`seriesId` : `Requirement::UUID_V4`) → `200 { deleted, kept }`.
  - Les deux : `personId` manquant → `400` ; `ownershipGuard->assertPersonBelongsToUser(personId, currentUserId())`.
  - TS : `interface CopyDayResult { seriesId: string; created: number; skipped: { date: string; type: ExpenseType; reason: 'same_type' | 'remote_work_conflict' }[] }` ; `expenseApi.copyDay(payload: { personId: string; sourceDate: string; targetDates: string[] }): Promise<CopyDayResult>` ; `expenseApi.deleteSeries(seriesId: string, personId: string): Promise<{ deleted: number; kept: number }>`.

- [ ] **Step 1: Implement** les deux actions (minces : décodage, guard, dispatch, réponse) et le client TS.

- [ ] **Step 2: Vérifier le routage** : `task sf -- debug:router | grep -E "copy_day|series"` — Expected: deux routes, `copy-day` en POST et `series/{seriesId}` en DELETE.

- [ ] **Step 3: Vérifier de bout en bout** avec les fixtures (`task fixtures`), jeton d'Alice (`POST /api/auth/login`) :
  - copie d'un jour d'Alice vers 3 jours ouvrés → `201`, `created` > 0 ;
  - même appel avec `personId` de Robert (compte Bob) → `403` ou `404` (comportement actuel du guard), et rien n'est créé ;
  - `targetDates: []` → `400` ; jour source vide → `422` ;
  - `DELETE` de la série obtenue → `200`, `deleted` = `created`.

- [ ] **Step 4: Run** `task test` et `cd frontend && npm run typecheck` — Expected: PASS / aucune erreur.

- [ ] **Step 5: Commit**

```bash
git add src/Expense/Infrastructure/Http/ExpenseController.php frontend/src/api/expenseApi.ts frontend/src/types/index.ts
git commit -m "feat(expense): routes de copie de journée et de suppression de série"
```

---

### Task 5: Logique du pinceau (module TS pur, testé)

**Files:**
- Create: `frontend/src/utils/dayCopy.ts` (aucun import de valeur ; seulement `import type`)
- Create: `frontend/tests/dayCopy.test.ts`
- Modify: `frontend/package.json` (script `"test": "node --test tests/"`)
- Modify: `.github/workflows/ci.yaml` (étape `npm test` après `npm run typecheck`, `working-directory: frontend`)

**Interfaces:**
- Produces (toutes pures, dates en `YYYY-MM-DD`, jours fériés en `Record<string, string>`) :
  - `isWorkingDay(date: string, holidays: Record<string, string>): boolean` — faux le samedi, le dimanche et les jours fériés.
  - `rangeDates(a: string, b: string): string[]` — toutes les dates de `min(a,b)` à `max(a,b)` incluses.
  - `paintRange(selected: ReadonlySet<string>, a: string, b: string, source: string, holidays: Record<string, string>): Set<string>` — ajoute les jours ouvrés de la plage (R9), jamais la source.
  - `toggleDay(selected: ReadonlySet<string>, date: string, source: string): Set<string>` — ajoute ou retire, y compris un week-end ou un férié (R9) ; la source n'est jamais ajoutée.
  - `predictSkips(sourceTypes: ExpenseType[], existingTypes: ExpenseType[]): { type: ExpenseType; reason: 'same_type' | 'remote_work_conflict' }[]` — même règle que `DayCopyPolicy` (R3, R3 bis).
  - `yearsOf(dates: Iterable<string>): number[]` — années distinctes, triées, pour charger les fériés.

- [ ] **Step 1: Write the failing tests** (`node:test` + `node:assert/strict`, import `../src/utils/dayCopy.ts`) :
  - `paintRange` du lundi 2026-03-02 au vendredi 2026-03-13, source 03-02 → 9 dates (sans 03-02, 03-07, 03-08).
  - `plage inversée` : `paintRange(…, '2026-03-13', '2026-03-02', …)` → même résultat.
  - Férié : avec `{ '2026-05-01': '1er mai' }`, plage 04-27 → 05-01 sans le 05-01.
  - `clic sur un samedi` : `toggleDay(∅, '2026-03-07', src)` contient 03-07 ; second `toggleDay` le retire ; `toggleDay(∅, src, src)` reste vide.
  - `predictSkips` : mêmes quatre cas que Task 2 (`same_type` ; trajet vs télétravail → tous les types source en `remote_work_conflict` ; inverse ; péage+repas vs télétravail → `[]`).
  - `fériés de deux années` : `yearsOf(['2025-12-29','2026-01-05','2026-01-06'])` → `[2025, 2026]`.

- [ ] **Step 2: Run** `cd frontend && npm test` — Expected: FAIL (module absent).

- [ ] **Step 3: Implement** `dayCopy.ts`. Manipuler les dates en UTC (`Date.UTC` / `getUTCDay`) pour éviter les décalages de fuseau.

- [ ] **Step 4: Run** `npm test` et `npm run typecheck` — Expected: tous les tests passent, aucune erreur de type.

- [ ] **Step 5: Commit**

```bash
git add frontend/src/utils/dayCopy.ts frontend/tests/dayCopy.test.ts frontend/package.json .github/workflows/ci.yaml
git commit -m "feat(calendar): logique de sélection et de conflits du pinceau"
```

---

### Task 6: Mode pinceau dans le calendrier, toast avec action, série dans la fiche

**Files:**
- Create: `frontend/src/composables/useDayCopyBrush.ts`
- Modify: `frontend/src/views/CalendarView.vue`
- Modify: `frontend/src/composables/useToast.ts`, `frontend/src/components/ui/ToastContainer.vue`
- Modify: `frontend/src/components/expense/ExpenseModal.vue`
- Modify: `frontend/src/assets/workspace.css`

**Interfaces:**
- Consumes: Task 4 (`expenseApi.copyDay`, `expenseApi.deleteSeries`, `CopyDayResult`), Task 5 (toutes les fonctions de `dayCopy.ts`), `getPublicHolidays(year)`.
- Produces:
  - `useToast().show(message, variant?, duration?, action?: { label: string; run: () => void | Promise<void> })` — rétrocompatible ; le bouton d'action ferme le toast puis exécute `run`.
  - `useDayCopyBrush()` → `{ active: Ref<boolean>, source: Ref<string | null>, sourceExpenses: Ref<Expense[]>, selected: Ref<Set<string>>, start(date: string, expenses: Expense[]): void, toggle(date: string): void, dragFrom(date: string): void, dragOver(date: string): void, dragEnd(): void, skipsFor(date: string, dayExpenses: Expense[]): ReturnType<typeof predictSkips>, plannedCount(dayExpensesOf: (d: string) => Expense[]): number, apply(personId: string): Promise<CopyDayResult>, quit(): void }` ; charge les jours fériés des années de `selected` (via `yearsOf`) au fil de l'eau.

- [ ] **Step 1: Toast avec action** dans `useToast` / `ToastContainer` (bouton souligné à droite du message, `type="button"`).

- [ ] **Step 2: Composable** `useDayCopyBrush` qui encapsule l'état et délègue toute règle à `dayCopy.ts`.

- [ ] **Step 3: Calendrier** (`CalendarView.vue`), selon la section « Calendrier » de la spec :
  - bouton « Copier cette journée » dans `day-panel` si `dayExpenses` non vide (source = **tous** les frais du jour, ignorer `selectedCategory`, R1) ;
  - poignée de glisser dans `day-selector` des jours ayant des frais (pointer events : `pointerdown` → `start` + `dragFrom`, `pointerenter` → `dragOver`, `pointerup` → `dragEnd`) ; sur écran tactile (`pointerType === 'touch'`), pas de glisser : le toucher bascule le jour ;
  - en mode pinceau : clic / Entrée / Espace sur une case → `toggle` au lieu de `focusDay` ; `openDetail` désactivé ; classes `painted`, `copy-source`, indicateur ⚠ avec `title` (« Repas déjà saisi : ne sera pas copié » / « Jour en télétravail : ne sera pas copié » / « Jour avec trajet : ne sera pas copié ») ; `aria-selected` = jour peint ;
  - bandeau `role="status"` « Copie de {jour} : {types} » + bouton « Quitter » ; barre du bas `role="status"` « {n} jours · {m} frais · {k} déjà saisis » + « Annuler » / « Appliquer » ; **Échap** quitte ;
  - la sélection survit à `prevMonth`/`nextMonth` ;
  - « Appliquer » → `apply`, `load()`, `quit()`, puis toast « {created} frais créés · {skipped} déjà présents » (partie « déjà présents » omise si 0) avec action « Annuler » → `deleteSeries` + `load()` + toast « Copie annulée », durée 10000 ms.

- [ ] **Step 4: Fiche d'un frais** (`ExpenseModal.vue`, mode consultation) : si `expense.seriesId`, mention « Fait partie d'une copie de journée » et bouton « Supprimer toute la série » → `ConfirmModal` (« Les frais qui ont un justificatif seront conservés. ») → `deleteSeries` → `emit('saved')` ; si `kept > 0`, toast « {deleted} frais supprimés · {kept} conservés car ils ont un justificatif ».

- [ ] **Step 5: Run** `cd frontend && npm run typecheck && npm test && npm run build` — Expected: aucune erreur.

- [ ] **Step 6: Recette manuelle** (`task up`, `npm run dev`, compte Alice) — chaque point doit être vrai :
  - copier un jour trajet+péage+repas sur deux semaines par glisser → week-ends/fériés exclus, barre correcte, toast, frais visibles ;
  - « Annuler » du toast → tout disparaît ;
  - changer de mois pendant la peinture → sélection conservée ;
  - jour cible déjà en télétravail → ⚠ affiché, jour non rempli après « Appliquer » ;
  - fiche d'une copie → « Supprimer toute la série » ;
  - viewport mobile (375 px) : peindre au toucher sans faire défiler ;
  - clavier seul : Tab + Entrée pour peindre, Échap pour quitter.

- [ ] **Step 7: Commit**

```bash
git add frontend/src/composables/useDayCopyBrush.ts frontend/src/views/CalendarView.vue frontend/src/composables/useToast.ts frontend/src/components/ui/ToastContainer.vue frontend/src/components/expense/ExpenseModal.vue frontend/src/assets/workspace.css
git commit -m "feat(calendar): mode pinceau pour copier une journée"
```

---

### Task 7: Documentation

**Files:**
- Modify: `CLAUDE.md` et `AGENTS.md` (table « Key API Routes » : deux nouvelles routes)
- Modify: `docs/functional-documentation.md` (section « Copier une journée »)

- [ ] **Step 1:** Ajouter les deux routes et une courte section fonctionnelle (geste, règles de saut, annulation, suppression de série, justificatifs non copiés).
- [ ] **Step 2: Commit**

```bash
git add CLAUDE.md AGENTS.md docs/functional-documentation.md
git commit -m "docs: copie de journée en mode pinceau"
```
