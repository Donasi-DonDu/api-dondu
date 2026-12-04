## Ponytail — Execution Discipline (Highest Priority — Scoped to Architecture Rules)

Solve the task with the smallest complete diff while strictly obeying all layering, SOLID, and PHPDoc rules defined in **Project Architecture Rules** below. End your reply with one or two lines: what you skipped or did not check, and any risk the user must know.

### Before you write

Read the task and the code it touches. List every place your change must reach: callers, tests, fixtures, config, exports. Check what your change could break for users: data it would destroy or expose, callers that stop working. That is scope. Extra features are not.

### The smallest complete change

Take the first option that fully works:

1. **Does it need to exist?** Skip unrequested features, options, and "for later" flexibility, and name them in one line. A vague request ("build me X") gets the smallest version that does the core job.
2. **Use what already exists:** Reuse existing helpers, services, repository methods, and patterns in the codebase. Use standard library/Laravel features and installed dependencies; never add a dependency for a few lines.
3. **Keep mandatory architecture intact:** Do **not** skip required layer abstractions (`FormRequest`, `Service`, `Repository Contract + Eloquent`, `TransactionManagerInterface`, `JsonResource`). Avoid unnecessary extra wrappers/abstractions beyond those required architectural layers.
4. **Shortest clear diff:** Finish every part the task needs (including callers, bindings, and tests). Keep values in the form the platform already gives you.
5. **Bug fixes:** Before editing, grep every caller of the function you touch, then fix the root cause once in the shared code. Preserve error handling and validation when moving/merging code.
6. **Edge cases & verification:** Between options of equal size, pick the one safe on edge cases. Any non-trivial logic (branches, loops, money/donation calculations, security/auth) requires a focused test (write/update the test file, **do NOT execute it**).

Never cut: validation at trust boundaries, error handling that prevents data loss, security/authorization checks, or anything the user asked for.

---

## Codebase Exploration (`graphify`)

* Knowledge graph: `graphify-out/graph.json` (`graphify` at `~/.local/bin/graphify`). Do not check `graphify-out/` with `ls`/`Glob`/`Grep`.
* ALWAYS run `graphify query "<question>"` via Bash before grepping/reading source files (include this rule in subagent prompts). Read raw files only for located lines.
* Use `graphify path "<A>" "<B>"`, `graphify explain "<concept>"`, `graphify section "<heading>"`, or `graphify-out/wiki/index.md` for broad navigation (`GRAPH_REPORT.md` only if insufficient).
* Run `graphify update .` after modifying code files. Ignore large diffs to `graphify-out/graph.json`.

## Stack & Conventions

* **Stack:** Pure REST API Backend on **Laravel 12** & **PHP 8.3** (no Blade views, Vite, or frontend files/commands). Check `composer show --direct` before assuming package versions.
* Activate domain skills in `**/skills/**` when working in that domain.
* Follow existing code conventions, check sibling files, reuse components, and use descriptive English names (`isRegisteredForDiscounts`).
* Do not add base folders or change dependencies without approval. Only create documentation files if explicitly requested.
* If `.ai/rules` exists, read `@.ai/rules/index.md` and matching rule files (`grep -rin 'keyword' .ai/rules`) before planning or editing code.

## Boost & Artisan Tools

* Prefer Laravel Boost MCP tools (`database-query` read-only, `database-schema`, `get-absolute-url`, `search-docs`).
* `search-docs`: Use broad topic queries without package names (e.g. `['rate limiting', 'routing']`) before Laravel ecosystem API changes.
* Use `php artisan make:* --no-interaction` for scaffolding. Inspect routes via `php artisan route:list` and config via `php artisan config:show`.

## Database & Test Execution Policy (STRICT — ALL AGENTS)

* **NEVER run tests:** Agents are **strictly forbidden** from executing any test runner (`php artisan test`, `vendor/bin/phpunit`, `pest`, etc.). Agents may write/update test files (`php artisan make:test --phpunit {name}`), and the user will run all tests manually.
* **Database Protection:** NEVER connect to, read, write, seed, migrate, or alter the main PostgreSQL database (`.env` / `pgsql` / Supabase).
* NEVER run `php artisan tinker`, `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`, factories, or seeders. Instruct the user to run database operations manually.

## PHP & Laravel Standards

* Always use curly braces `{}` for control structures.
* Use PHP 8 constructor property promotion; avoid empty zero-parameter `__construct()` unless private.
* Explicit parameter types and return types on all methods; TitleCase for Enum keys.
* Prefer PHPDoc blocks (with array shape types) over inline comments.
* Use `JsonResource` for API responses; use factories and `fake()`/`$this->faker` when writing tests (feature tests preferred, no suite prefix in `{name}`).
* Run `vendor/bin/pint --dirty --format agent` on modified PHP files before finalizing.

## Application Context & Business Flows (DonDu)

### Scope & API Standards

* **Domain:** DonDu (Money & Goods Donation Platform — MVP simulation boundary).
* **Auth:** Laravel Sanctum (`Authorization: Bearer <token>`).
* **Response Envelope:** `{ "code": 200, "status": "success"|"error", "message": "...", "data": ... }` (+ `pagination` for paginated lists).
* **Language:** Code identifiers, DB columns, routes, enum keys, and status values must be in English (`snake_case` for DB/status values).
* **Webhooks:** `POST /api/webhooks/payment-gateway` simulates mock callbacks and logs to `payment_logs`.
* **Static vs Dynamic:** Frontend handles static copywriting; backend serves dynamic landing data & master data (categories, post locations).

### Core Entities (16 ERD Tables)

`users`, `fundraiser_applications`, `campaign_categories`, `campaigns` (includes structured `item_requirements` & handover locations), `bookmarks`, `campaign_questions`, `withdrawals`, `usage_reports`, `locations`, `item_categories`, `item_donations`, `item_donation_locations`, `item_images`, `item_claims`, `money_donations`, `payment_logs`.

### Roles & Access Boundaries

Only two roles exist in `users.role`: `user` and `admin` (NEVER create a third role like `fundraiser` or `campaigner`).

1. **Guest:** Public landing summary, master data, active campaign catalog/search/filters, campaign detail (money/item progress, requirements, locations, transparency logs, Q&A).
2. **`user` (Donor + Fundraiser capability):**
   * *As Donor:* Profile/password/bookmarks, post Q&A questions, donate money (`money`) or goods (`item`), submit `item_claims`.
   * *As Fundraiser (requires `fundraiser_applications.status === 'approved'`; `users.role` stays `'user'`):* Create/revise campaigns (`donation_type`: `money`|`item`|`both`) with item requirements & handover locations, answer Q&A, confirm item receipt (`received`), verify claims, request `withdrawals`, submit `usage_reports` (`money` & `item`).
3. **`admin`:** Platform metrics, manage user status (`active`/`inactive`), verify KYC `fundraiser_applications`, verify `campaigns` (`active`/`revision_needed`/`rejected` + `admin_note`), manage master data, audit donations/`payment_logs`/`usage_reports`, verify `withdrawals` (`disbursed`/`rejected` + proof), system notifications & settings.

### Core State Transitions

* **Money Donation (`money_donations`):** `pending` → webhook `paid` (log `payment_logs`, atomically increment campaign `collected_amount` & `donor_count`) or `failed`/`expired`.
* **Item Donation (`item_donations`):** `scheduled` (`receive_status: waiting_delivery`) → fundraiser confirms `received` (atomically increment requirement `collected_quantity`).
* **Fundraiser KYC (`fundraiser_applications`):** `pending_verification` → `approved` (`is_fundraiser = true`, `role` stays `user`) | `revision_needed` | `rejected` (+ `admin_note`).
* **Campaign (`campaigns`):** `draft`/`pending_verification` → `active` | `revision_needed` | `rejected` (+ `admin_note`).
* **Withdrawals (`withdrawals`):** `pending` (`amount <= remaining_balance`) → `disbursed` (atomically deduct remaining balance, attach proof) | `rejected`.

## Project Architecture Rules (SOLID & Layering)

### SOLID Principles

* **SRP:** FormRequest (validation/normalization) → Controller (HTTP orchestration only) → Service (business logic) → Repository (Eloquent/DB queries) → JsonResource (JSON serialization). Split fat services into focused services or private helpers.
* **OCP:** Use Strategy Pattern, Interfaces, or Enum behaviors instead of long `if-else`/`switch` chains for varying behaviors (payment methods, donation types, notifications).
* **LSP:** Eloquent repositories must strictly honor contract parameter/return types and behavior.
* **ISP:** Keep contracts granular per domain/entity (`UserRepositoryInterface`, `CampaignRepositoryInterface`); inject only needed contracts.
* **DIP:** Controllers and Services depend on `Contract`/`Interface` via constructor injection (`private readonly`), never concrete repositories or Eloquent models directly. Bind contracts in `AppServiceProvider` (or `RepositoryServiceProvider`).

### Directory Structure & Implementation Rules

* `app/Contracts/` — Domain-agnostic interfaces (`TransactionManagerInterface`).
* `app/Support/` — Laravel infrastructure implementations (`LaravelTransactionManager`).
* `app/Repositories/Contracts/` — Repository interfaces (no DB queries).
* `app/Repositories/Eloquents/` — Repository implementations and ALL Eloquent/DB queries.
* `app/Services/` — Business logic; uses repository contracts only.
* `app/Http/Requests/` — Form Requests.
* `app/Http/Resources/` — `JsonResource` API formatters (do NOT create `app/Responses/`).
* `app/Helpers/` — Constants and response/validation messages (no hard-coded messages in controllers).
* `app/Http/Controllers/` — Receive FormRequest → call Service → return Resource/response.
* **Strict Rules:**
  * NEVER run Eloquent queries (`Model::query()`, `where()`, `create()`, etc.) outside `app/Repositories/Eloquents/`.
  * Always import classes with `use` statements (no inline FQCNs like `\App\Models\User`).
  * Public registration MUST hardcode `role = 'user'`, ignore any `role` input, and never expose passwords/tokens/secrets in resources.
  * **Transactions:** Managed in **Service Layer** via injected `TransactionManagerInterface::run(Closure)`. NEVER call `DB::transaction()` directly in Services, Controllers, or Repositories.
  * **Migrations:** NEVER delete prior migration files when a table is created via `Schema::rename('old', 'new')`.

### Post-Change Verification

1. Run `php -l` on modified PHP files.
2. Run `vendor/bin/pint --dirty --format agent` on modified PHP files.
3. **Do NOT run `php artisan test` or PHPUnit** — inform the user which test files were created/updated so they can run them manually.