## Execution Discipline (Highest Priority)

Solve the task with the smallest complete diff while strictly obeying all rules below. End every reply in 1–2 lines: what you skipped/did not check, and any risk the user must know.

1. **Targeted Scope:** Read only the target file and its direct contract/test. Grep callers **only** when changing method signatures or shared logic. Skip unrequested features and "for later" abstractions.
2. **Reuse First:** Use existing helpers, services, repository methods, and Laravel 12 / PHP 8.3 features. Never add dependencies or base folders without approval.
3. **Mandatory Layers:** Keep `FormRequest` → `Controller` → `Service` → `Repository (Contract + Eloquent)` → `JsonResource` intact without extra wrappers.
4. **Tests:** Write/update focused PHPUnit feature tests (`php artisan make:test --phpunit {name}`, no suite prefix, using factories & `fake()`) for non-trivial logic, auth, or money/item calculations.

---

## Strict Guardrails (ALL AGENTS)

* **NEVER Execute Tests:** Strictly forbidden from running `php artisan test`, `vendor/bin/phpunit`, `pest`, or any test runner. The user runs all tests manually.
* **NEVER Touch Database:** Never connect to, read, write, migrate, seed, wipe, or run `php artisan tinker` / factories / seeders on the main PostgreSQL/Supabase database.
* **Query & Transaction Isolation:**
  * NEVER run Eloquent queries (`Model::query()`, `where()`, `create()`, etc.) outside `app/Repositories/Eloquents/`.
  * Manage DB transactions exclusively in Services via injected `TransactionManagerInterface::run(Closure)`. NEVER call `DB::transaction()` directly.
* **Code Hygiene & Migrations:**
  * Always import classes with `use` statements (no inline FQCNs like `\App\Models\User`).
  * Never delete prior migration files when creating a table via `Schema::rename('old', 'new')`.
  * Only create documentation files if explicitly requested.
* **Post-Change Verification:** Run `php -l` and `vendor/bin/pint --dirty --format agent` on modified PHP files, then list created/updated test files for the user.

---

## Tools & Exploration (Token-Efficient)

* **Stack:** Pure REST API Backend on **Laravel 12** & **PHP 8.3** (no Blade views, Vite, or frontend). Check `composer show --direct` before assuming package versions.
* **Codebase Search:** Read files directly when paths are known. Use `graphify query "<question>"` (`~/.local/bin/graphify`, graph at `graphify-out/graph.json`) **only** for broad cross-module tracing—never inspect `graphify-out/` directly with `ls`/`Glob`/`Grep`. Run `graphify update .` only once at the end of multi-file feature changes (ignore large diffs to `graphify-out/graph.json`).
* **Rules & Skills:** Load `.ai/rules/index.md` (`grep -rin 'keyword' .ai/rules`) or `**/skills/**` **only** when working inside that specific domain.
* **Laravel Tools:** Prefer Laravel Boost MCP (`database-query` read-only, `database-schema`, `get-absolute-url`, `search-docs` using broad topic queries without package names), `php artisan make:* --no-interaction`, `route:list`, and `config:show`.

---

## PHP & Laravel Architecture Standards

* **Syntax & Types:** Always use `{}` for control structures; use PHP 8 constructor property promotion (`private readonly`); avoid empty zero-parameter `__construct()` unless private; declare explicit parameter and return types; use `TitleCase` for Enum keys; prefer PHPDoc blocks (with array shapes) over inline comments.
* **SOLID & Directory Map:**
  * `app/Contracts/` & `app/Support/` — Domain-agnostic interfaces (`TransactionManagerInterface`) & Laravel implementations (`LaravelTransactionManager`).
  * `app/Repositories/Contracts/` & `Eloquents/` — Granular repository interfaces (ISP) and implementations (LSP). Bind in `AppServiceProvider` / `RepositoryServiceProvider`.
  * `app/Services/` — Business logic using repository contracts only (DIP). Split fat services; use Strategy/Interfaces/Enums instead of long `if-else`/`switch` chains (OCP).
  * `app/Http/Requests/` — Input validation & normalization (`FormRequest`).
  * `app/Http/Controllers/` — HTTP orchestration only (`FormRequest` → `Service` → `JsonResource`).
  * `app/Http/Resources/` — `JsonResource` formatters (do NOT create `app/Responses/`). Never expose passwords, tokens, or secrets.
  * `app/Helpers/` — Constants and response/validation messages (no hard-coded messages in controllers).

---

## Domain Context: DonDu (Money & Goods Donation MVP)

* **API & Auth:** Laravel Sanctum (`Bearer <token>`). Envelope: `{ "code": 200, "status": "success"|"error", "message": "...", "data": ... }` (+ `pagination` for lists). Code, DB columns, routes, enum keys, and status values must be English (`snake_case` for DB/status). Webhook `POST /api/webhooks/payment-gateway` logs to `payment_logs`.
* **16 ERD Tables:** `users`, `fundraiser_applications`, `campaign_categories`, `campaigns` (with `item_requirements` & handover locations), `bookmarks`, `campaign_questions`, `withdrawals`, `usage_reports`, `locations`, `item_categories`, `item_donations`, `item_donation_locations`, `item_images`, `item_claims`, `money_donations`, `payment_logs`.
* **Roles (`users.role` is strictly `user` or `admin` — NEVER create a `fundraiser` role):**
  * **Guest:** Landing summary, master data, active campaigns/search/filters, campaign detail (progress, requirements, locations, transparency logs, Q&A).
  * **`user` (Donor):** Profile/password/bookmarks, post Q&A, donate `money`/`item`, submit `item_claims`. Public registration MUST hardcode `role = 'user'` and ignore `role` input.
  * **`user` as Fundraiser (`fundraiser_applications.status === 'approved'` & `is_fundraiser = true`, `role` stays `'user'`):** Create/revise campaigns (`donation_type`: `money`|`item`|`both`), answer Q&A, confirm item receipt (`received`), verify claims, request `withdrawals`, submit `usage_reports` (`money` & `item`).
  * **`admin`:** Platform metrics, manage user status (`active`/`inactive`), verify KYC `fundraiser_applications`, verify `campaigns`, manage master data, audit donations/`payment_logs`/`usage_reports`, verify `withdrawals`, system notifications & settings.
* **Core State Transitions:**
  * `money_donations`: `pending` → webhook `paid` (log `payment_logs`, atomically increment campaign `collected_amount` & `donor_count`) | `failed`/`expired`.
  * `item_donations`: `scheduled` (`receive_status: waiting_delivery`) → fundraiser confirms `received` (atomically increment requirement `collected_quantity`).
  * `fundraiser_applications`: `pending_verification` → `approved` (`is_fundraiser = true`, `role` stays `user`) | `revision_needed` | `rejected` (+ `admin_note`).
  * `campaigns`: `draft`/`pending_verification` → `active` | `revision_needed` | `rejected` (+ `admin_note`).
  * `withdrawals`: `pending` (`amount <= remaining_balance`) → `disbursed` (atomically deduct remaining balance, attach proof) | `rejected`.