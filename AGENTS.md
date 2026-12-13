# AGENTS.md

This file provides guidance to Codex (Codex.ai/code) when working with code in this repository.

## Stack

**Backend**
- **PHP 8.5** / **Symfony 8.0** skeleton
- **FrankenPHP** (built on Caddy) as web server — replaces nginx/apache
- **Doctrine ORM 3.6** with **MySQL 8** (default in `compose.yaml`)
- **Symfony Messenger** — dual bus CQRS (`command.bus` / `query.bus`)
- **dompdf/dompdf** — PDF generation for expense export
- **Docker Compose** for local development; all dev commands run inside containers via `task`

**Frontend** (`frontend/`)
- **Vue 3** (Composition API + `<script setup>`)
- **Vite** — dev server proxies `/api` → Symfony :443
- **Pinia** — state management (`authStore`, `personStore`, `expenseStore`)
- **Tailwind CSS** — utility-first styling
- **TypeScript** + **Axios** — typed API client in `frontend/src/api/`

## Common Commands

All commands run via `task`. The app runs inside Docker — do not invoke `php`/`composer`/`bin/console` directly on the host. Commands are defined in `Taskfile.yml` (`task --list` to see them); pass extra arguments after `--`.

```bash
task start          # build images + start containers
task up             # start containers (no rebuild)
task down           # stop containers
task logs           # tail container logs
task sh             # shell into the FrankenPHP container
task bash           # bash into the FrankenPHP container

task vendor         # install dependencies (composer install from lock)
task composer -- require symfony/validator  # run any composer command
task sf -- make:entity Foo                  # run any bin/console command
task cc             # clear Symfony cache

task test           # run PHPUnit
task test -- tests/Unit/FooTest.php         # run a single test file

task docs           # VitePress site in dev (runs on the host, not in Docker)
task docs:build     # public build (DOCS_PUBLIC=1) + check:public guard
task docs:captures  # regenerate the guide screenshots (needs task up, task fixtures, frontend running)
```

## Project Skills

Project-specific skills live in `.agents/skills/` and provide task workflows. They complement the mandatory rules in this file; they do not replace or weaken them.

- Use `.agents/skills/api-developer/SKILL.md` when creating, changing, debugging, or reviewing an HTTP endpoint, controller, JSON contract, command, query, or API-facing use case.
- Use `.agents/skills/frontend-developer/SKILL.md` for Vue views, reusable components, stores, routes, frontend API clients, responsive design, themes, or accessibility work.
- Use `.agents/skills/ddd-cqrs-reviewer/SKILL.md` to review backend architecture before delivering a significant backend change or when layer responsibilities are uncertain.
- Use `.agents/skills/doctrine-migration/SKILL.md` for entity mappings, repositories, schema changes, STI changes, constraints, indexes, or Doctrine migrations.
- Use `.agents/skills/source-command-check-analyse/SKILL.md` for the complete project quality analysis.
- Use `.agents/skills/source-command-commit/SKILL.md` when the user asks to prepare or create a commit.

### Cross-cutting delivery rules

- Every endpoint accessing a user-owned or person-owned resource must verify ownership.
- Keep API response contracts typed in PHP and in `frontend/src/types/index.ts` when consumed by Vue.
- Never modify a migration that has already been deployed or merged; create a new migration instead.
- Any modified user-facing flow must remain usable in light mode, dark mode, desktop, and mobile layouts.
- Prefer a reusable component when the same behavior is used on multiple pages.
- Before delivery, run the quality checks for every modified layer.

`docs/` is a VitePress site: the public user guide (`docs/guide/` + `docs/index.md`) is served at `/aide/`; the technical doc lives only in `docs/dev/` and is never published (enforced by `check:public`, which fails on any `dev/` or `superpowers/` path or content in the public build). `/pricing` is a public route.

## Architecture

DDD + CQRS. **Never put business logic in controllers or infrastructure handlers.**

```
src/
  Auth/               # Bounded context — JWT auth, User entity, registration/login
  Person/             # Bounded context — Person aggregate (linked to a User)
  Expense/            # Bounded context — all expense types + PDF/CSV export
  Billing/            # Bounded context — Stripe subscription, SubscriptionMiddleware
  Admin/              # Bounded context — admin dashboard, user management
  SharedKernel/       # CommandBusInterface, QueryBusInterface, base value objects
  Kernel.php
config/
  packages/           # Per-bundle YAML config (doctrine, messenger, security…)
  services.yaml       # Autowire + autoconfigure enabled globally
migrations/           # DoctrineMigrations (namespace DoctrineMigrations)
frontend/
  src/
    api/              # Axios clients (http.ts, expenseApi.ts, personApi.ts, adminApi.ts)
    stores/           # Pinia stores (authStore, personStore, expenseStore)
    views/            # Page components (CalendarView, SummaryView, PersonsView…)
    components/       # Reusable UI components
    types/index.ts    # Shared TypeScript interfaces
```

**Layer rules per bounded context:**
```
Domain/          # Entities, Value Objects, Enums, Domain Services, Repository interfaces
Application/
  Command/       # CommandHandler (write side) — dispatched via command.bus
  Query/         # QueryHandler (read side) — dispatched via query.bus
Infrastructure/
  Http/          # Symfony controllers (thin — delegate to bus immediately)
  Persistence/   # Doctrine repository implementations
```

### Mandatory DDD/CQRS boundaries

- HTTP controllers are inbound adapters only. They may parse HTTP input, perform authentication/authorization, dispatch one command or query, and build the HTTP response.
- Controllers must not contain business rules, repository calls, entity mutations, persistence, filesystem access, OCR processing, calculations, filtering, pagination logic, or response-model assembly.
- Every state change is represented by a command and handled in `Application/Command/<UseCase>/` through `command.bus`.
- Every read is represented by a query and handled in `Application/Query/<UseCase>/` through `query.bus`.
- Command and query handlers orchestrate use cases and depend on Domain or Application interfaces. They must not depend on Symfony HTTP classes.
- External I/O such as filesystem, OCR, email, payment, or third-party APIs is exposed as an Application port and implemented by an Infrastructure adapter.
- Domain objects contain business invariants and never import Symfony, HTTP requests, uploaded files, or infrastructure services.
- Add unit tests at the handler/use-case boundary. Test infrastructure adapters separately when their mapping or I/O behavior is significant.
- Before completing backend work, inspect every modified controller and reject the change if it does more than transport mapping, authorization, bus dispatch, and response construction.

**Expense STI hierarchy** (Doctrine Single Table Inheritance):
- `Expense` (base) → `TravelExpense`, `RemoteWorkExpense`, `TollExpense`, `MealExpense`
- `KilometricAllowanceCalculator` — barème kilométrique 2024 (3–7 CV, voiture/moto, électrique +20%)

**Subscription guard:**
- `SubscriptionMiddleware` blocks all `/api/*` routes (except `/api/auth/`, `/api/billing/`, `/api/admin/`) when `user.subscriptionStatus !== 'active'` → HTTP 402
- Frontend `http.ts` interceptor redirects to `/pricing` on 402

**Naming strategy:** Doctrine converts entity class names to snake_case table names automatically.

## Environment

- `.env` — base defaults (committed; no secrets)
- `.env.dev` — local dev overrides (not committed)
- Key variables: `APP_ENV`, `APP_SECRET`, `DATABASE_URL`, `DEFAULT_URI`, `APP_SHARE_DIR`
- Compose injects `MYSQL_*` / `MERCURE_*` variables; see `compose.yaml` for the full list.

## Docker Compose Files

| File | Purpose |
|------|---------|
| `compose.yaml` | Base services (`php`, `database`) |
| `compose.override.yaml` | Dev overrides (port exposure, hot-reload, Xdebug) |
| `compose.prod.yaml` | Local build of the production target |
| `compose.vps.yaml` | **Production stack deployed by Dokploy** (Traefik labels, `dokploy-network`) |

The `Dockerfile` uses multi-stage builds: `frankenphp_dev` for development (Xdebug included), `frankenphp_prod` for production.

## Production Deployment

Production (https://fraiszen.zeggriim.fr) runs on a Hostinger VPS managed by **Dokploy**. Full process: `docs/dev/deploiement/deployment.md`.

- Release = tag `vX.Y.Z` (lowercase `v`) on `main` → `cd-prod.yml` builds `ghcr.io/zeggriim2/fraiszen-app` (`:latest`, `:vX.Y.Z`, `:sha-…`) then calls the Dokploy API (`compose.deploy`), then creates the GitHub Release (notes = `## vX.Y.Z` section of the `release/vX.Y.Z` PR body + generated notes). Secrets (GitHub env `production`): `DOKPLOY_URL`, `DOKPLOY_API_KEY`, `DOKPLOY_COMPOSE_ID`.
- A `captures` job runs first (dev stack + fixtures + Playwright screenshots of the guide); `build` depends on it, so a capture failure stops the release. A manual run of `cd-prod.yml` has a `reuse_captures` input that reuses `captures.zip` from the latest release instead.
- Merge the `release/vX.Y.Z` PR into `main` with a regular merge commit (`gh pr merge --merge`), never squash or rebase: otherwise `develop` loses `main`'s history and every later release PR conflicts.
- Dokploy re-reads `compose.vps.yaml` from `main`. App secrets live in **Infisical** (https://vault.zeggriim.fr, project FraisZen, env `prod`), read at container start by `frankenphp/with-secrets.sh` (prod image entrypoint; falls back to plain env vars when `INFISICAL_*` are unset). Dokploy (service `fraiszen` → Environment) keeps only `SERVER_NAME_PUBLIC`, `MYSQL_*`, `PHP_IMAGE` and the `INFISICAL_*` access. Never in the repo or GitHub.
- A new env var read by the app must be added to `compose.vps.yaml` (`php.environment`) **and** in Infisical (or Dokploy if it is not a secret). Console commands that need secrets run as `docker exec … with-secrets php bin/console …`.
- Migrations run automatically at container start (`frankenphp/docker-entrypoint.sh`). Never edit a deployed migration.
- Do not add a domain in Dokploy's Domains tab nor enable Isolated Deployment: routing is defined by the Traefik labels in `compose.vps.yaml`.

## Doctrine Migrations Workflow

```bash
task sf -- doctrine:migrations:diff    # generate migration from entity changes
task sf -- doctrine:migrations:migrate # apply pending migrations
```

Migrations live in `migrations/` with namespace `DoctrineMigrations`.

## Frontend Dev Commands

The frontend is a separate Vite app in `frontend/`. Run outside Docker:

```bash
cd frontend
npm install       # install dependencies
npm run dev       # start Vite dev server (proxies /api → https://localhost)
npm run build     # production build into frontend/dist/
npm run typecheck # run tsc --noEmit
```

## Key API Routes

| Method | Route | Description |
|--------|-------|-------------|
| POST | `/api/auth/register` | Register a new user |
| POST | `/api/auth/login` | Login → JWT token |
| GET | `/api/auth/me` | Current user profile |
| GET/POST | `/api/persons` | List / create persons |
| PUT/DELETE | `/api/persons/{id}` | Update / delete a person |
| GET/POST | `/api/expenses` | List by period / create expense |
| PATCH/DELETE | `/api/expenses/{id}` | Update / delete expense |
| GET | `/api/expenses/summary` | JSON summary by person + year |
| GET | `/api/expenses/summary/pdf` | PDF export |
| GET | `/api/expenses/summary/csv` | CSV export (Excel-compatible) |
| POST | `/api/expenses/copy-day` | Copy all expenses of a day onto target dates (`{ personId, sourceDate, targetDates[] }` → `{ seriesId, created, skipped }`) |
| DELETE | `/api/expenses/series/{seriesId}?personId=` | Delete the copies of a day-copy series (`{ deleted, kept }`; copies with a receipt or match are kept) |
| GET | `/api/admin/users` | Admin — paginated user list |
| GET | `/api/admin/users/export` | Admin — CSV export all users |

<!-- rtk-instructions v2 -->
# RTK (Rust Token Killer) - Token-Optimized Commands

## Golden Rule

**Always prefix commands with `rtk`**. If RTK has a dedicated filter, it uses it. If not, it passes through unchanged. This means RTK is always safe to use.

**Important**: Even in command chains with `&&`, use `rtk`:
```bash
# ❌ Wrong
git add . && git commit -m "msg" && git push

# ✅ Correct
rtk git add . && rtk git commit -m "msg" && rtk git push
```

## RTK Commands by Workflow

### Build & Compile (80-90% savings)
```bash
rtk cargo build         # Cargo build output
rtk cargo check         # Cargo check output
rtk cargo clippy        # Clippy warnings grouped by file (80%)
rtk tsc                 # TypeScript errors grouped by file/code (83%)
rtk lint                # ESLint/Biome violations grouped (84%)
rtk prettier --check    # Files needing format only (70%)
rtk next build          # Next.js build with route metrics (87%)
```

### Test (60-99% savings)
```bash
rtk cargo test          # Cargo test failures only (90%)
rtk go test             # Go test failures only (90%)
rtk jest                # Jest failures only (99.5%)
rtk vitest              # Vitest failures only (99.5%)
rtk playwright test     # Playwright failures only (94%)
rtk pytest              # Python test failures only (90%)
rtk rake test           # Ruby test failures only (90%)
rtk rspec               # RSpec test failures only (60%)
rtk test <cmd>          # Generic test wrapper - failures only
```

### Git (59-80% savings)
```bash
rtk git status          # Compact status
rtk git log             # Compact log (works with all git flags)
rtk git diff            # Compact diff (80%)
rtk git show            # Compact show (80%)
rtk git add             # Ultra-compact confirmations (59%)
rtk git commit          # Ultra-compact confirmations (59%)
rtk git push            # Ultra-compact confirmations
rtk git pull            # Ultra-compact confirmations
rtk git branch          # Compact branch list
rtk git fetch           # Compact fetch
rtk git stash           # Compact stash
rtk git worktree        # Compact worktree
```

Note: Git passthrough works for ALL subcommands, even those not explicitly listed.

### GitHub (26-87% savings)
```bash
rtk gh pr view <num>    # Compact PR view (87%)
rtk gh pr checks        # Compact PR checks (79%)
rtk gh run list         # Compact workflow runs (82%)
rtk gh issue list       # Compact issue list (80%)
rtk gh api              # Compact API responses (26%)
```

### JavaScript/TypeScript Tooling (70-90% savings)
```bash
rtk pnpm list           # Compact dependency tree (70%)
rtk pnpm outdated       # Compact outdated packages (80%)
rtk pnpm install        # Compact install output (90%)
rtk npm run <script>    # Compact npm script output
rtk npx <cmd>           # Compact npx command output
rtk prisma              # Prisma without ASCII art (88%)
```

### Files & Search (60-75% savings)
```bash
rtk ls <path>           # Tree format, compact (65%)
rtk read <file>         # Code reading with filtering (60%)
rtk grep <pattern>      # Search grouped by file (75%)
rtk find <pattern>      # Find grouped by directory (70%)
```

### Analysis & Debug (70-90% savings)
```bash
rtk err <cmd>           # Filter errors only from any command
rtk log <file>          # Deduplicated logs with counts
rtk json <file>         # JSON structure without values
rtk deps                # Dependency overview
rtk env                 # Environment variables compact
rtk summary <cmd>       # Smart summary of command output
rtk diff                # Ultra-compact diffs
```

### Infrastructure (85% savings)
```bash
rtk docker ps           # Compact container list
rtk docker images       # Compact image list
rtk docker logs <c>     # Deduplicated logs
rtk kubectl get         # Compact resource list
rtk kubectl logs        # Deduplicated pod logs
```

### Network (65-70% savings)
```bash
rtk curl <url>          # Compact HTTP responses (70%)
rtk wget <url>          # Compact download output (65%)
```

### Meta Commands
```bash
rtk gain                # View token savings statistics
rtk gain --history      # View command history with savings
rtk discover            # Analyze Codex sessions for missed RTK usage
rtk proxy <cmd>         # Run command without filtering (for debugging)
rtk init                # Add RTK instructions to AGENTS.md
rtk init --global       # Add RTK to ~/.Codex/AGENTS.md
```

## Token Savings Overview

| Category | Commands | Typical Savings |
|----------|----------|-----------------|
| Tests | vitest, playwright, cargo test | 90-99% |
| Build | next, tsc, lint, prettier | 70-87% |
| Git | status, log, diff, add, commit | 59-80% |
| GitHub | gh pr, gh run, gh issue | 26-87% |
| Package Managers | pnpm, npm, npx | 70-90% |
| Files | ls, read, grep, find | 60-75% |
| Infrastructure | docker, kubectl | 85% |
| Network | curl, wget | 65-70% |

Overall average: **60-90% token reduction** on common development operations.
<!-- /rtk-instructions -->
