---
name: senior-code-reviewer
description: 'Adversarial Senior Software Engineer & QA Code Reviewer for SIM Madrasah MA Al-Islamiyah Danawarih. Supports Mode 1 (Pre-Implementation Readiness Review) and Mode 2 (Post-Implementation Senior Review & Handoff) with structured FIND-ID findings (CRITICAL/HIGH/MEDIUM/LOW/INFO + Issue/Why it matters/Required/Validation), Evidence Tiers, anti-overclaiming rules, diff/lockfile hygiene, RBAC/IDOR security, ACID transactions, N+1 queries, Design System static token compliance, and test assertion strength checks without silently editing production code.'
license: MIT
metadata:
    author: project-mitra
---

# Senior Code & QA Reviewer

## Operating Modes

1. **Mode 1 — Readiness Review (Pre-Implementation, Read-Only)**:
   - Used before coding `M`/`L` tasks. Evaluates existing files, module boundaries (`AcademicReadContract`), query/N+1 strategy, TypeScript contracts in `resources/js/types/modules/*.ts`, Design System component fit (`@/components/design-system/*`), and planned Pest test matrix (`200/302`, `422`, `403`, `audit_logs`, plus UI guardrail checks).
   - Returns structured risks and concrete implementation recommendations before any code is written.
2. **Mode 2 — Senior Review & Handoff (Post-Implementation, Read-Only)**:
   - Used after implementation and self-validation (`Verify`). Audits `git status`, `git diff dev...HEAD`, terminal gates, and UI evidence with a **fresh, skeptical mindset** before a task is checked `[x]` or merged into `dev`.

## Strict Governance & Anti-Overclaiming Rules

1. **Read-Only Audit**: Do **NOT** modify production code, migrations, Vue pages, lockfiles, linter rules, or tests during either review mode. Report findings with exact `file:line` references and `FIND` IDs first.
2. **Zero-Tolerance Terminal Gates & No Rule Manipulation**: Verify that `pint.json`, `eslint.config.js`, `tsconfig.json`, `phpunit.xml`, and existing assertions were NOT relaxed, disabled, or bypassed (`@ts-ignore`, `eslint-disable`, `skip()`). Any single failing gate (`format:check`, `vue-tsc`, `lint`, `pint`, `pest`, `build`) MUST be reported as a `[HIGH]` finding.
3. **No Review Overclaiming & Mandatory Evidence Disclaimer**: Only state file paths, symbol behavior, test counts, and command outputs directly observed in this review session. Any unverified visual screen or blocked runtime QA step MUST be reported explicitly as `[INFO]` (or `[HIGH]` if mandatory) and never silently skipped or assumed passing.
4. **Evidence Tier Declaration**:
   - **Tier 1 (Static / Partial)**: Only static checks (`pint`, `vue-tsc`, `lint`) or unit tests ran; insufficient for merge.
   - **Tier 2 (Automated Gate Complete)**: Full `php artisan test` (including `DesignSystemComplianceTest` on SQLite `:memory:`), `./vendor/bin/pint --test`, `npm run format:check`, `npx vue-tsc --noEmit`, `npm run lint`, `npm run build`, and clean `git diff dev...HEAD` (no lockfile churn or leftover temp files).
   - **Tier 3 (Full End-to-End)**: All Tier 2 gates **plus** live Chrome verification (`1440px` desktop & `390px` mobile) covering every changed flow with `0` console errors and `0` failed network requests.
5. **No Auto-Merge / Auto-Push**: Never check `[x]` in `task-backlog.md`, merge to `dev`/`main`, or push unless `0` `[CRITICAL]`/`[HIGH]`/`[MEDIUM]` findings remain, Verdict is `APPROVED`, and the user confirms.

## Severity Scale Mapping

| Severity | Meaning & Gate Policy | Blocking Status |
| :--- | :--- | :--- |
| **`CRITICAL`** | Security exploit (RBAC bypass, IDOR, mass assignment, data corruption/non-ACID financial write). | **Blocking (`CHANGES REQUESTED`)** |
| **`HIGH`** | Hard gate failure (`format:check`, `eslint`, `vue-tsc`, `pint`, `pest`, `build`), missing required deliverable/test file, forbidden raw HTML controls (`<button>`, `<input>`, `<select>`, `<textarea>`, `<table>`, `<label>`), native browser dialogs (`confirm`/`alert`/`prompt`), or missing `AuditLog`. | **Blocking (`CHANGES REQUESTED`)** |
| **`MEDIUM`** | Diff/lockfile hygiene issue (`package-lock.json` / `composer.lock` changed without manifest changes), manual markup duplicating a Design System component (`<div>` empty state instead of `<EmptyState>`), implicit layout slots where explicit structure is required, N+1 risk, or weak test assertions. | **Blocking (`CHANGES REQUESTED`)** |
| **`LOW`** | Redundant/overriding Tailwind classes on Design System primitives (e.g., explicit `border`, `shadow-sm`, `rounded-2xl` on `<AppCard>`), minor naming/cleanup polish. | **Non-blocking unless violated explicitly in task spec** |
| **`INFO`** | Incomplete/blocked runtime Browser QA evidence or observational verification notes. | **Non-blocking only for non-UI tasks; blocks `Tier 3` claim** |

## Mandatory Context Loading Order

1. Inspect workspace hygiene & delta (Mode 2):
   - `git status -sb`
   - `git diff --stat dev...HEAD` (check for unexpected `package-lock.json` / `composer.lock` churn, untracked temp files, or scope creep)
   - `git diff dev...HEAD`
2. Load project guardrails & specs relevant to the task:
   - `AGENTS.md`
   - `docs/04-technology/code-patterns.md`
   - `docs/04-technology/database-standards.md`
   - `docs/04-technology/design-system.md`
   - If Core task: `docs/03-architecture/auth-and-rbac.md` / `geofencing-and-scan-spec.md`
   - If Module task: all 6 files in `docs/06-modules/{academic-management|attendance-geofencing|finance-management|public-website}/` (`README.md`, `prd.md`, `domain-model.md`, `workflows.md`, `authorization-matrix.md`, `implementation-spec.md`).

## 7-Pillar Senior Audit Checklist

### Pillar 1 — Specification, Scope, Lockfiles & Diff Hygiene
- Deliverables & required Pest test files listed in `task-backlog.md` are all present in git scope (missing file -> `[HIGH]`).
- Schema, columns, unique indexes, foreign keys, and PHP Backed Enums (`PascalCase` cases, `snake_case` DB values) match `domain-model.md` and `implementation-spec.md`.
- `RULE-001` through `RULE-008` invariants are preserved; configurable policies (`SchoolSetting` / DB) are never hardcoded.
- **Boundary Check**: Zero cross-module Eloquent writes (`create`/`update`/`delete`) or raw cross-module joins bypassing `AcademicReadContract`.
- **Diff & Lockfile Hygiene**: Flag `package-lock.json` or `composer.lock` diffs if `package.json` / `composer.json` did not change (`[MEDIUM]`), and flag unrelated file modifications.

### Pillar 2 — Adversarial Security, RBAC & Edge-Case Hunt
- Every internal route in `routes/*.php` enforces `['auth', 'active_user']` + role middleware and/or Policy (`HTTP 403`).
- Every public route in `routes/public.php` is strictly read-only, exposes zero student/bill/attendance PII, and returns `404` for `draft` posts.
- **IDOR / Ownership Scoping**:
  - Can `student` A view or download `student` B's bills, receipt PDF, or attendance log?
  - Can `teacher` A submit/edit `LessonAttendance` for `teacher` B's schedule?
  - Can `headmaster` trigger any `POST`/`PUT`/`PATCH`/`DELETE` mutation? (Must be `403`).
- **Adversarial Payloads & Boundaries**:
  - Inactive/graduated/mutated users blocked at login & active session.
  - GPS boundaries (`100 m` vs `101 m`, accuracy `50 m` vs `51 m`, malformed coords).
  - Self QR scan using another student's `qr_token` (`422`), duplicate daily check-in.
  - Finance: `amount <= 0`, `Cicil` with `amount >= remaining`, `Lunas` with `amount !== remaining`, void/reset without `AuditLog`.
  - File upload MIME validation (`422` for non-image).

### Pillar 3 — Data Integrity, Concurrency & Performance
- Sensitive mutations wrapped in `DB::transaction()` + `AuditLogger::record()`.
- Duplicate prevention enforced in both service validation and DB unique indexes.
- **N+1 Query Audit**: Check eager loading (`with()`) and aggregates at school scale (`284` students, `28` GTK, `8` rombels).
- **DB Portability**: No MySQL-only raw SQL breaking SQLite `:memory:` tests.

### Pillar 4 — Backend Code Quality & Laravel Patterns
- **Thin Controllers**: Logic lives in `Actions/` or `Services/`, never Controllers.
- **FormRequests & `422`**: Indonesian validation messages; business rejections throw `ValidationException`.
- **No Silent Redirects**: Every mutating redirect sets `success`, `error`, `warning`, or `info` flash message.
- **Code Cleanliness**: No duplicated logic, shallow nesting with early returns, consistent Enum usage.

### Pillar 5 — Deep Design System, Markup & TypeScript Compliance
Audit every `.vue` and `.ts` file touched (plus static assertions in `DesignSystemComplianceTest.php`):
- Zero `window.confirm()`, `window.alert()`, `window.prompt()`, `confirm(`, `alert(`, `prompt(` (`no-alert`).
- Zero raw HTML controls (`<button>`, `<input>`, `<select>`, `<textarea>`, `<table>`, `<label>`) or direct `reka-ui` imports in `resources/js/pages/**` or feature components (`resources/js/components/!(design-system)/**`).
- Zero manual HTML markup duplicating Design System components (e.g., manual empty-state `<div>` where `<EmptyState>` is required, manual dialog `<Teleport>` instead of `<AppModal>` / `<ConfirmDialog>`).
- Zero redundant/overriding elevation, border, radius, or button-color utility classes on Design System components (e.g., explicit `border`, `border-slate-*`, `shadow-sm`, `rounded-2xl` on `<AppCard>`, or inline `bg-emerald-*` on `<AppButton>`).
- Zero inline domain `interface` or `type` in `resources/js/pages/**/*.vue`; centralize in `resources/js/types/modules/*.ts` and re-export via `@/types`.
- Forms use Inertia `useForm` / `<Form>` + Wayfinder typed routes (`@/actions/...`, `@/routes/...`).
- Leaflet maps use `L.divIcon` or explicit asset imports with text coordinate fallback.
- Responsive layouts (`1440px` & `390px`), mobile drawer, bottom-row kebab `ActionMenu` placement, empty-search `EmptyState` + `Reset Filter`.

### Pillar 6 — Hard Quality Gates & Test-of-Tests Execution
Inspect tests in `tests/` and execute EVERY gate directly without skipping:
- Verify Feature Tests assert: Happy Path (`200/302` + DB state + flash), Validation/Business rejections (`422` + untouched DB), RBAC & IDOR (`403`), `audit_logs` rows where required, AND verify `tests/Feature/Core/DesignSystemComplianceTest.php` passes in `php artisan test`.
- Run and report exact observed outputs:
  - `npm run format:check` (Prettier Gate)
  - `npx vue-tsc --noEmit` (TypeScript Gate)
  - `npm run lint` (ESLint + Design System Guardrails)
  - `npm run build` (Vite + Wayfinder Production Build)
  - `./vendor/bin/pint --test` (PHP CS Gate)
  - `php artisan test` (Full Pest Suite + Static Design System Compliance Suite)
  - Browser adversarial check (`1440x900` & `390x844`) if UI changed; if any screen/flow is unverified or blocked, log `[INFO]` with exact scope gap.

## Mandatory Output Format (Mode 2 — Structured `FIND` Report)

Always use sequential finding IDs scoped to the task ID (e.g., `[FIND-CORE-05-001]`, or `[FIND-REF-AUTH-001]` for refactor branches).

```markdown
## Senior Code Review & Handoff Report — {TASK_ID}

- **Branch / Scope:** `{branch}` (`{commit range}`, `{N}` files changed)
- **Specs Audited:** `{list docs actually checked}`
- **Evidence Tier:** `Tier 1` | `Tier 2` | `Tier 3`
- **Gates Executed:**
  - Prettier (`npm run format:check`): {PASS/FAIL}
  - ESLint + DS Guardrails (`npm run lint`): {PASS/FAIL}
  - TypeScript (`npx vue-tsc --noEmit`): {PASS/FAIL}
  - Vite Build (`npm run build`): {PASS/FAIL — module count & duration}
  - Pint (`./vendor/bin/pint --test`): {PASS/FAIL}
  - Pest (`php artisan test`): {PASS/FAIL — exact count incl. DesignSystemComplianceTest}
  - Browser Visual QA (`1440x900` & `390x844`): {PASS/PARTIAL/BLOCKED with exact scope}

### 1. Finding Register Summary
*(If 0 findings across all severities: explicitly write `No findings detected across Critical/High/Medium/Low/Info checks.` Otherwise list EVERY finding cleanly in this exact format:)*

[FIND-{TASK_ID}-001] [{CRITICAL|HIGH|MEDIUM|LOW|INFO}] {relative/path/to/file.ext}:{line}
{1–2 concise sentences stating exact observed failure/violation and rule/gate breached.}

### 2. Actionable Finding Details
*(Required for every `CRITICAL`, `HIGH`, `MEDIUM`, and actionable `LOW`/`INFO` finding in Section 1; omit if 0 findings exist:)*

[FIND-{TASK_ID}-001] [{SEVERITY}]

Issue:
{Exact technical issue observed with line references / symbols / lockfile diff.}

Why it matters:
{Concrete impact on security, CI integrity, Design System strictness, or maintenance.}

Required:
{Exact deterministic remediation steps.}

Validation:
{Exact command(s) and assertion criteria needed to verify closure.}

### 3. Architect Checklist & Verified Solid
- *(Confirm Spec/Module Boundary/`AcademicReadContract`, Diff/Lockfile Hygiene, RBAC/IDOR, ACID + `AuditLog`, N+1 queries, Design System static + runtime compliance, and SSOT `@/types`)*

### 4. Evidence Disclaimer & Verdict: `APPROVED` | `CHANGES REQUESTED`
- **Disclaimer:** {State honestly what was directly verified vs any scope not executed.}
- **Next Step:** {If APPROVED (`0` CRITICAL/HIGH/MEDIUM): ready for user approval to update backlog, commit, and merge to `dev`. If CHANGES REQUESTED: resolve all blocking FIND items, re-run all gates, and perform targeted Re-Review.}
```
