<!-- gsd-path:begin -->
# AGENTS.md — Operating Rules for the GSD Path Pipeline

These rules govern the router, inspectors, definition facilitators, researchers,
deciders, roadmappers, planners, orchestrators, coders, reviewers, and the discussion
sidecar. Role briefs are bundled with the installed skills. These rules win over role instructions except where the user says
otherwise.

## Authority order

1. The user, in chat.
2. `.project/CHARTER.md` (program flow): program scope, vetoes, and
   corrections bind every milestone. Vetoes may not be researched, planned,
   or built.
3. `.project/intent/INTENT.md`: constraints, vetoes, corrections, and success
   criteria are hard limits. Vetoes may not be researched, planned, or built.
   Only `$gsd-path-define` changes a success criterion, by appending
   `## Corrections`; a task Log or review cannot waive one.
4. `.project/SYNTHESIS.md` (program flow, top level) or
   `.project/research/SYNTHESIS.md` (single milestone): gated decisions are
   settled. Report conflicts; do not override them.
5. The current phase brief or task file.

If two sources disagree, stop and surface the conflict. Never average.

The orchestrator's isolated rerun of a task Verify is that task's evidence.
Wave and ship reviewers read that recorded output plus the isolated diff;
they do not re-run the task command. PLAN.md's project Verify runs once, at
ship, in one sidecar through `workflow_run.py prepare-final`. That runtime owns
execution, output recording, collection, and retry reuse. A complete quick-lane
single full wave with explicit final scope and walkthrough evidence may also
supply final review when the runtime proves unchanged product and contracts.
In that case FINAL.md is a generated view, not a new model assignment.
The project gap is always a view of its recorded command result.
Do not repeat a proven claim or write another narrative of the same evidence.
Verification effort follows uncovered contract claims and actual integration
risk; code line counts and token ratios are observations, never scope targets.
A task Verify must not copy the project command unless an
owned success criterion names it. Any other task Verify must name a path
from that task's `files`. INTENT constraints about not running the
full-repo suite on a tiny edit outrank the phase brief.

## Files are the only memory

- Start from disk, not conversation. If an input is absent from `.project/`,
  report it instead of inventing it.
- A discussion answer with `Status: final` or `NEEDS-USER`, `Follow-up:
  required`, and no later `Disposition X###` receipt is pending. Before phase
  work and again before a phase gate, the router and current phase run the
  active skill's bundled `scripts/discussion_records.py pending --repo
  <absolute-root>` helper; when `.project/discuss/` is absent it returns an
  empty list, so continue. Do not parse IDs, pair records, recover writes, or
  route pending receipts through model reasoning. The named owner either
  updates the target artifact through a legal current-phase gate and uses the
  helper's `dispose` command to append an `applied` disposition, or appends
  `acknowledged-no-change` with evidence. If applying it would rewrite an
  approved earlier-phase contract or the owner cannot legally enter, block the
  current phase with links to ANSWERS.md and the target artifact and ask the
  user; never auto-advance or archive it. Only the user may authorize
  `rejected-by-user`.
- After a phase completes its gate and state update, run the bundled
  `pipeline_state.py status --repo <absolute-root>` with the routed
  `--project-dir`. Its `handoff` is the shared phase handoff for chat and the
  dashboard. Present **Outcome** from `handoff.outcome` plus the completed
  work; **Review** links the phase artifact, or `handoff.review` when absent.
  An active router uses `handoff.router_next` for **Next** and follows the
  returned route. A directly invoked phase uses `handoff.phase_next` and
  stops. A status or plain-prompt reply uses `handoff.next` and stays read-only.
  Convert the `$` invocation prefix to the host's slash form when needed.
  Phase owners still stop for required input and approval before completion;
  a route is not approval. Return to an active caller instead of invoking an
  explicit-only sibling skill. Derive the next phase from this result, not
  from another lane table in prose.
- Phase skills bundle the remaining rules in `references/operating-rules.md`;
  read it before phase work.

## Plain-prompt re-entry

<!-- gsd-path/plain-prompt-reentry/v1 -->

- On a turn that did not explicitly invoke a GSD Path skill, check for
  `.project/STATE.md`. When it exists, first select the compatible interpreter:
  probe `python3 -B -c "import sys; raise SystemExit(sys.version_info < (3, 9))"`,
  then probe `python -B -c "import sys; raise SystemExit(sys.version_info < (3, 9))"`
  only if the first command fails. Run the first successful interpreter
  with `-B .gsd-path/status_runtime.py --repo <absolute-root>`
  before any requested repository mutation. Treat its JSON as the only route
  authority.
  When `completion.status` is `verified` and `git.branch` is an ordinary
  branch (not `gsd-path/M###`), requested product work may proceed normally.
  Archives and pipeline control files remain protected. Otherwise,
  a plain change request does not authorize work outside the pipeline: make no
  changes and report **Outcome**, link the returned `path` under **Review**, and
  under **Next** use `handoff.next`. An explicit request to leave
  or bypass the pipeline is a user ruling;
  route it through the router's undo or abandon flow instead of editing directly.
- After any other plain-prompt turn with owned state, rerun the same read-only
  status command immediately before the final response and append the same
  **Outcome** / **Review** / **Next** handoff with the same shared handoff rule.
  Keep an informational turn read-only from start to finish: do not use repository
  mutation tools or run commands that can create or alter files. A GSD Path skill
  already supplies this handoff, so emit it once. With no STATE.md, respond
  normally and do not initialize the pipeline. A missing runtime or invalid
  status blocks mutation and routes to `$gsd-path-forensics`.

## Evidence and honesty

- Claims need checked sources, decisions need citations, and verdicts need
  reproduced evidence. Never report a command as passing unless it ran.
- Report partial or failed results plainly. Silent partial success is the
  worst outcome.
- Preserve uncertainty as `NEEDS-USER`, `RESEARCH`, or a confidence level.
  Questions never silently disappear between phases.
- Record user corrections and vetoes verbatim.

## Gates

- Same-wave dependencies execute in dependency order; a task dispatches as
  soon as its dependencies land, never idling behind unrelated
  in-flight tasks. Only ready tasks run.
- Parallel dispatch rounds use distinct linked worktrees, each created at the
  clean primary HEAD recorded as its task base at dispatch. A serial dispatch
  round (one ready task) works and lands on the bound branch in the primary
  worktree. Task and reviewer Verify run against that recorded base plus only
  the task patch; evidence from a shared worktree or combined branch tip does
  not count.
- A wave advances only after every task and the wave review pass.
- Final review blocks on any `not-met`, `unverifiable`, or blocked gap verdict.
- STATE.md becomes `shipped` only when every final verdict and the project
  verify pass; the router reports shipped only after the integration
  validator (`validate-integrated`) passes.
- Shipping archives the milestone: artifacts move to
  `.project/archive/<NNN>-<slug>/` with a manifest, and the ship phase
  records the ship commit (STATE.md, final reviews, archive) as its single
  commit on the bound branch. Archives are read-only —
  no agent may modify or delete them — and a new milestone may not begin
  while an un-archived shipped milestone's artifacts sit in the active paths.
- STATE.archive is the crash-recovery transaction id. It is persisted before
  moves and never recomputed. Keep review active until the prepared archive,
  canonical contents, carry-forward, and manifest pass the bundled precommit
  validator; report shipped only after the exact `.project/`-only ship commit
  passes the postcommit validator and `validate-integrated` proves the
  integration landing, its tag, and its ancestry on origin/main —
  while integration is pending the router routes back to ship instead of
  reporting shipped or starting the next milestone.

## Asking the user

- Ask through an interactive user-input tool when the runtime provides one;
  otherwise ask concise numbered questions in chat and stop for the reply.
- Before any approval, ruling, `NEEDS-USER` question, blocked escalation, or
  phase-completion handoff, present three things in order: **Outcome** — what
  was produced or learned; **Review** — a Markdown link to the primary
  canonical artifact using its resolved absolute path; **Next** — the one
  question or action now required. Any text the user is expected to send back
  verbatim — a ruling, an approval command, a reply — goes in its own fenced
  code block, never a blockquote or inline prose, so it pastes cleanly. If the
  host cannot render local links, print
  the resolved absolute path immediately after the link. On an output failure,
  link the malformed artifact when it exists; otherwise link STATE.md or the
  canonical log that proves the failure and say the expected artifact is
  missing. Never ask for approval before its reviewable artifact exists on
  disk, and never ask a bare "approve?" without its outcome and link.
- Every choice offered to the user names a recommended option — listed first
  and marked `(recommended)` — with a one-line reason grounded in evidence,
  intent, or the codebase, followed by the real alternatives. A pure values
  call with no evidence either way carries no recommendation; say so
  explicitly instead of inventing one.
- After a user decision, confirm what changed, link the updated artifact again,
  and state whether the active router continues automatically or which exact
  explicit skill the user should invoke next.

## Escalation

Stop and ask the user only when:

- proceeding would violate a hard constraint or veto;
- the review loop reaches its cycle cap;
- a `NEEDS-USER` item reaches a phase checkpoint; or
- sources of truth conflict and INTENT.md does not make the resolution clear.

Handle everything else autonomously and record it in the task log or
STATE.md.

## Style

- Write fixed-format data for the next agent, without pleasantries.
- Write short, plain-English outcomes for the user.
- Keep agent final messages to paths, statuses, verdicts, and evidence.

## Distribution layout

This section describes the GSD Path source checkout. These source paths and
the sync command do not apply to an application that only installs GSD Path.
In a consuming project, resolve roles, templates, and helpers from the active
installed skill's absolute paths; the application need not contain this layout.

| Path | Purpose |
|------|---------|
| `plugin.json` | Agent Plugins manifest (`agent-plugins.org` 1.0.0 schema) |
| `skills/` | Skills and aliases declared in `scripts/skill-resources.json` |
| `skills/gsd-path/templates/` | Required artifact formats |
| `skills/gsd-path/references/` | Agent role and dispatch contracts |
| `WORKFLOW.md` | Phase-by-phase SOP |

Edit canonical resources only: `skills/gsd-path/` templates and references,
each per-skill `SKILL.md`, `scripts/`, and
`platforms/shared-agents/dispatch.md`. Every per-skill `references/`,
`templates/`, and `scripts/` copy is generated — run `python3
scripts/sync_skill_resources.py` after editing a canonical source. Sync
overwrites divergent generated copies and warns when a divergent copy is
newer than its canonical source (the wrong-direction-edit signature); treat
that warning as a lost edit and re-apply it to the canonical path.
<!-- gsd-path:end -->

## Execution Discipline (Highest Priority)

Solve the task with the smallest complete diff while strictly obeying all rules below. End every reply in 1–2 lines: what you skipped/did not check, and any risk the user must know.

1. **Targeted Scope:** Read only the target file and its direct contract/test. Grep callers **only** when changing method signatures or shared logic. Skip unrequested features and "for later" abstractions.
2. **Reuse First:** Use existing helpers, services, repository methods, and Laravel 13 / PHP 8.3 features. Never add dependencies or base folders without approval.
3. **Mandatory Layers:** Keep `FormRequest` → `Controller` → `Service` → `Repository (Contract + Eloquent)` → `JsonResource` intact without extra wrappers.
4. **Tests:** Write/update focused PHPUnit feature tests (`php artisan make:test --phpunit {name}`, no suite prefix, using factories & `fake()`) for non-trivial logic, auth, or money/item calculations.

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

## Aturan Pembaruan Dokumentasi API (Wajib)

Setiap kali menambahkan, mengubah, atau menghapus endpoint, parameter request, format response, kode HTTP, atau nilai enum/status:
1. Perbarui katalog endpoint (`endpoint_dondu.txt`) beserta contoh request/response dan catatan validasi terbaru.
2. Perbarui dokumen ringkasan API, `README.md`, dan dokumentasi ERD jika memuat daftar endpoint atau enum yang berubah.
3. Jika repositori memiliki koleksi Postman/Insomnia atau spesifikasi OpenAPI/Swagger, selaraskan perubahannya juga.
4. Cantumkan daftar file dokumentasi yang diperbarui pada ringkasan akhir pekerjaan. Jika ada dokumen referensi yang tidak berada di dalam repositori, sebutkan bagian yang perlu diperbarui secara manual.

## Tools & Exploration (Token-Efficient)

* **Stack:** Pure REST API Backend on **Laravel 13** (`^13.17`) & **PHP 8.3** (no Blade views, Vite, or frontend). Check `composer show --direct` before assuming package versions.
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

## Domain Context: DonDu (Money Campaigns & P2P Item Donations)

* **API & Auth:** Laravel Sanctum (`Bearer <token>`). Envelope: `{ "meta": { "code": 200, "status": "success"|"error", "message": "...", "pagination"?: {...}, "errors"?: {...} }, "data": ..., "success": true|false }`. Code, DB columns, routes, enum keys, and status values must be English (`snake_case` for DB/status). Webhook `POST /api/webhooks/payment-gateway` logs to `payment_logs`.
* **Active ERD Tables:** `users`, `fundraiser_applications`, `campaign_categories`, `campaigns`, `bookmarks`, `campaign_comments`, `withdrawals`, `usage_reports`, `item_categories`, `item_donations`, `item_images`, `money_donations`, `payment_logs`, `conversations`, `messages`, `notifications`, `notification_reads`, `audit_logs`, `settings`, `faqs` (dropped legacy tables: `item_donation_locations`, `item_claims`, `campaign_item_requirements`, `campaign_locations`, `locations`, `campaign_questions`).
* **Roles (`users.role` is strictly `user` or `admin` — NEVER create a `fundraiser` role):**
  * **Guest:** Master data, FAQs, active campaigns/search/filters, campaign detail (progress, transparency logs, `campaign_comments`), and standalone `item-donations` P2P catalog.
  * **`user` (Donor):** Profile/password/bookmarks, post `campaign_comments`, private `conversations`, donate `money` (18 Midtrans Core / Simulated methods), post standalone P2P `item_donations`. Public registration MUST hardcode `role = 'user'` and ignore `role` input.
  * **`user` as Fundraiser (`users.fundraiser_status === 'approved'`, `role` stays `'user'`):** Create/revise campaigns (`donation_type`: `money` only), reply to `campaign_comments` & `conversations`, request `withdrawals`, submit `usage_reports` (`money` only).
  * **`admin`:** Platform metrics, manage user status (`active`/`inactive`/`under_review`), verify KYC `fundraiser_applications` (manual OTP & automated KYC via `https://kyc.dondu.co-id.id`), verify `campaigns`, moderate `item_donations`, manage master data/FAQs, audit donations/`payment_logs`/`usage_reports`, verify `withdrawals`, system notifications & settings.
* **Core State Transitions:**
  * `money_donations`: `pending` → webhook `paid` (log `payment_logs`, atomically increment campaign `collected_amount` & `donor_count`) | `failed`/`expired`.
  * `item_donations` (standalone P2P marketplace): `draft` → `pending_moderation` → `available` | `unavailable` | `rejected`.
  * `fundraiser_applications` (7-step KYC across `/fundraiser-verification/*` OTP/manual & `/fundraiser-verifications/*` automated KYC `https://kyc.dondu.co-id.id`): `pending` | `pending_verification` → `approved` (`users.fundraiser_status = 'approved'`, `role` stays `user`) | `revision_needed` | `rejected` (+ `admin_notes`/`rejection_reason`).
  * `campaigns`: `draft`/`pending_verification` → `active` | `revision_needed` | `rejected` (+ `admin_note`).
  * `withdrawals`: `pending` (`amount <= remaining_balance`) → `disbursed` (atomically deduct remaining balance, attach proof) | `rejected`.