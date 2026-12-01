# Implementation Plan: Phases, Agents and Gates

Status: Proposed · Date: 2026-12-01 · Execution: **Phase 0 done** (2026-12-01). **Phase 1 done** (2026-12-01). **Phase 2 done** (2026-12-01). **Phase 3 done** (2026-12-01). **Phase 4 done** (2026-12-01). **Phase 5 done** (2026-12-01). **Phase 6 done** (2026-12-01). **Phase 7 done** (2026-12-02; release candidate). Phase 8 (optional) not started

This plan breaks the work into **9 phases** (Phase 0 to Phase 8). Each phase delivers one or more complete vertical slices:

```
Requirement → Database → Backend → API / page → Frontend → Validation → Review → Docs
```

Every task names the **agent** that owns it. The Lead Developer runs independent tasks in parallel, integrates the results, sends review findings back to the agent who owns the code, and opens the next phase only when the current phase's **gate** passes.

---

## 1. Agent roster

| Agent | Responsibility | Skills / tools | Writes (owns) | Never writes |
| --- | --- | --- | --- | --- |
| **Lead Developer** (the main session) | Plans and briefs agents, runs the parallel groups, integrates their work, keeps the docs in sync, runs the gates, escalates decisions to the owner | All tools; spawns subagents | `docs/` (except `design.md`), `CLAUDE.md`, `.gitignore`, `docs/reviews/README.md` | Application code, except small integration fixes it records in the phase log |
| **UI/UX Designer** | Owns the design system, the user flows, visual decisions and the final wording | `frontend-design` (installed). **`ui-ux-pro-max` is unavailable**, so the Designer states this and works from `design.md` and the product docs instead. | `docs/design.md`, design ADRs in `docs/decisions/` | Any file in `pulseclass/` |
| **Backend Developer** | Schema, seed data, config, the `includes/` layer, every `api/*.php`, and the PHP logic in pages: auth, validation, business rules | Read, Write, Edit, Bash (PHP CLI for lint and checks) | `pulseclass/sql/*`, `pulseclass/config*.php`, `pulseclass/includes/{init,db,auth,functions}.php`, `pulseclass/api/*`, the **PHP logic block** at the top of each page file | `assets/`, `header.php`, `footer.php`, `seo.php` |
| **Frontend Developer** | HTML markup, Bootstrap components, `style.css`, all JavaScript, vendored assets | `frontend-design` (installed), and it follows `design.md` | `pulseclass/assets/**`, `includes/header.php`, `includes/footer.php`, the **markup section** of each page file (after the Backend hand-off) | `api/`, `sql/`, `includes/{init,db,auth,functions,seo}.php` |
| **SEO Specialist** | Head metadata, the robots policy, sitemap, structured data, social preview, the SEO side of Core Web Vitals | Agent types `claude-seo:seo-technical`, `claude-seo:seo-schema`, `claude-seo:seo-sitemap`, `claude-seo:seo-performance` | `pulseclass/includes/seo.php`, `pulseclass/robots.txt`, `pulseclass/sitemap.php`, `pulseclass/.htaccess`, `pulseclass/assets/img/og-image.png`, `favicon.*` | Any other file |
| **QA Tester** | Runs the test cases (TCs) for each phase plus regressions, probes edge cases, writes reproducible bug reports | Read, Bash (PHP CLI, `curl` against the local XAMPP), the browser when available | `docs/reviews/qa-phase-N.md`, the **Result** columns of `docs/test-results.md` | Any source file |
| **UI Reviewer** | Audits accessibility, responsiveness, consistency and visual quality against `design.md` | **`web-design-guidelines` is unavailable**, so the Reviewer states this and uses the `design.md` §14 checklist plus WCAG 2.2 AA | `docs/reviews/ui-phase-N.md` | Any source file |
| **Security Reviewer** | Audits authentication, authorisation, CSRF, input validation, data exposure and anonymity | The `security-review` skill (needs git) plus `architecture.md` SEC-1 to SEC-10 | `docs/reviews/security-phase-N.md` | Any source file |
| **Code Reviewer** | Audits architecture fit, code quality, performance, maintainability and unnecessary complexity | The `code-review` skill (needs git) plus `architecture.md` §5 | `docs/reviews/code-phase-N.md` | Any source file |

**Reviewers never fix code.** They report. The agent who owns the file fixes it, and the reviewer then re-verifies.

---

## 2. Orchestration rules

### 2.1 File ownership and avoiding conflicts
1. **One writer per file at a time.** The "Writes" column in §1 is binding. Where two agents need the same file, they take turns in a fixed order and never edit it at the same time.
2. **Page files** (`index.php`, `join.php`, `instructor/*.php`) take a fixed hand-off:
   - The **Backend Developer** writes the PHP logic block (guards, queries, POST handling) and a minimal skeleton, then hands the file over.
   - The **Frontend Developer** then owns the markup section below the marker comment `/* ---- view ---- */`.
   - Neither agent edits the other's section afterwards. A change needed in the other section goes back through the Lead.
3. **Contracts come first.** `api.md` (JSON shapes and error codes) and `design.md` (classes and tokens) are fixed before the phase starts. That is what lets the Backend and Frontend work in parallel without waiting on each other.
4. **Interfaces between agents** that are fixed in advance:
   - `seo_head(array $meta)`, from the SEO Specialist, is called by the Frontend's `header.php`.
   - `apiRequest()` and `showToast()`, from the Frontend, follow `api.md` §4.
   - The view variables each page passes to the header (`$pageTitle`, `$pageScripts`, `$meta`, `$htmlClass`) are set by the Backend in the logic block.

### 2.2 The issue loop
```
Reviewer/QA finding ──► Lead triages ──► owner agent fixes ──► same reviewer re-verifies ──► closed
```
Findings are classified by the severity scale from the critique.

| Severity | Before the phase gate |
| --- | --- |
| Critical / High | **Must** be fixed and re-verified |
| Medium | Fixed, or deferred with the owner's OK and logged in `docs/reviews/deferred.md` |
| Low | Logged; fixed in Phase 7 if time allows |

### 2.3 Phase gate (every phase from 1 onwards)
A phase is closed only when all of these hold:
1. QA: the phase's TCs pass, and the regression set (TC-06, TC-07 and earlier gate TCs) still passes.
2. Security, Code and UI reviews: no open Critical or High findings.
3. No PHP notices or warnings, no console errors, and `php -l` is clean on every PHP file.
4. The docs match the code. The Lead checks this.
5. The owner approves the phase before the next one starts.

### 2.4 Working rules for every agent
- **Analyse first.** At the start of a phase, each building agent returns a short analysis: files, dependencies, edge cases and unclear points. The Lead consolidates these, the owner confirms, and only then is code written (`CLAUDE.md`).
- Brief each agent with: the phase number, its task IDs, the files it owns, the contract docs to read, and the gate TCs.
- Agents report what they ran and what the results were. A result is never claimed without a check behind it.

---

## 3. SEO scope (what "SEO-friendly" means for this app)

PulseClass is mostly a **private, logged-in tool**. On a LAN nothing is crawled, so SEO matters only in two places:
1. **The public face:** `index.php` (the join page). It is the only page meant to be indexed.
2. **The shared link preview:** Open Graph tags, so a link posted on LinkedIn or WhatsApp shows a proper card. This requires public deployment, because the LinkedIn crawler cannot reach a LAN.

Every other page is kept **out** of search engines, because the lecture pages, codes and summaries are private. The requirements are SEO-1 to SEO-10 in [requirements.md §5](requirements.md#5-seo-requirements). Clean URL rewriting (removing `.php` from URLs) is **not adopted**: it adds Apache configuration risk for no gain on a private tool.

---

## 4. Phases

Each phase has its own file in [phases/](phases/). Every phase file lists the phase's goal, the docs to read, the interfaces fixed in advance, its tasks with the assigned agent and parallel group, file ownership for that phase, and the exit gate.

| Phase | File | Slices | Goal | Gate TCs | Status |
| --- | --- | --- | --- | --- | --- |
| 0 | [Readiness and sign-off](phases/phase-0-readiness.md) | none | PHP 8, approvals, repository, vendored files | n/a | **Done** (2026-12-01) |
| 1 | [Foundation](phases/phase-1-foundation.md) | S0 | DB, `includes/`, theme, fonts, SEO head | Smoke checks | **Done** (2026-12-01) |
| 2 | [Instructor accounts](phases/phase-2-instructor-accounts.md) | S1 | Register, login, dashboard, logout | TC-01 | **Done** (2026-12-01) |
| 3 | [Create lecture and student join](phases/phase-3-create-and-join.md) | S2, S3 | Create a lecture; PIN, URL and QR; a phone joins | TC-02, 03, 04 | **Done** (2026-12-01) |
| 4 | [Core loop](phases/phase-4-core-loop.md) | S4 | Vote → Confusion Map in 3 s or less | TC-05 to 08, 15 | **In progress** |
| 5 | [Questions, upvotes, moderation](phases/phase-5-questions.md) | S5, S6, S7 | Ask, upvote, answer or hide | TC-09 to 13 | Not started |
| 6 | [End lecture and summary](phases/phase-6-end-and-summary.md) | S8 | End, lock, printable summary | TC-14, 16 | Not started |
| 7 | [Hardening and full audits](phases/phase-7-hardening.md) | S9 | Release candidate | TC-01 to 17 | Not started |
| 8 | [Release and showcase](phases/phase-8-release.md) | none | README, demo, LinkedIn, optional public deploy | n/a | Optional |

Legend used in the phase files: **∥ A** means the task belongs to parallel group A, so all tasks in the same group run at the same time. → means "after". Group A is the build group and group B is the review group.

When a phase's status changes, update both this table and the **Status** row at the top of that phase's file.

---

## 5. Parallelism map

```
Phase:   0        1            2          3            4              5 (a→b→c)        6          7           8
Owner    ■■■
Lead     ■        ▪integrate   ▪          ▪            ■integrate     ▪                ▪          ■docs       ■
Designer ■                                                                                                  ■
Backend           ■■■■         ■■■        ■■■■         ■■■■           ■ ■ ■            ■■         fix
Frontend ■        ■■■■         ■■■        ■■■■         ■■■■           ■ ■ ■            ■■■        fix
SEO      ■        ■■           ▪          ■■           ▪              ▪                ▪          ■■          ■
QA                     ■           ■           ■            ■            ■ ■ ■             ■      ■■■
Reviews                ■           ■           ■            ■            ■ ■ ■             ■      ■■■
                  └─ build (∥) ─┘└ review ∥ QA ┘   (the same pattern repeats in every phase)
```

In each phase, the **build group (∥ A)** runs first, with the Backend, Frontend and SEO agents working in parallel on files they alone own. Then the **review group (∥ B)** runs: QA and the three reviewers in parallel, all read-only. Then fixes, and then the gate.

---

## 6. Phase traceability

| Phase | Slices | FRs | TCs at the gate | Milestone |
| --- | --- | --- | --- | --- |
| 1 | S0 | SEC-1, SEC-4, SEC-10, NFR-10, CSS-1, SEO-1 to SEO-4, SEO-9 | Smoke checks | M1 |
| 2 | S1 | FR-1.1 to 1.3 | TC-01 | M1 |
| 3 | S2, S3 | FR-1.4 to 1.6, FR-2.1, 2.2, SEO-2, SEO-6 to SEO-8 | TC-02, 03, 04 | M2 |
| 4 | S4 | FR-2.3, FR-3.x, FR-5.x | TC-05 to 08, 15 | M3 |
| 5 | S5 to S7 | FR-4.x, FR-6.1, 6.2 | TC-09 to 13 | M4 |
| 6 | S8 | FR-1.7, FR-6.3, CSS-5 | TC-14, 16 | M5 |
| 7 | S9 | Module 7, NFR-x, SEC-x, SEO-x | TC-01 to TC-17 | M5 |
| 8 | n/a | showcase, public release | n/a | n/a |

---

## Self-review checklist (run after every slice)

Building agents run this before handing work to the reviewers. The reviewers use it as their baseline.

**Security**
- [ ] Every query with input uses a prepared statement (SEC-1).
- [ ] Every instructor page and endpoint calls `require_login()` / `require_owner()` (SEC-2).
- [ ] Every state-changing request is a POST with a CSRF check (SEC-3).
- [ ] No user data reaches `innerHTML`. PHP output goes through `e()` (SEC-6).
- [ ] The voter token never appears in HTML, JS or JSON (SEC-7).
- [ ] Student writes check that the lecture is active (SEC-8).

**Correctness and edge cases**
- [ ] Empty states are handled: no lectures, no votes, no questions.
- [ ] Ended lectures are handled on both pages.
- [ ] Wrong HTTP method → 405. Malformed JSON → 400.
- [ ] Names match `database.md` and `api.md` exactly. No new error codes.

**Error handling**
- [ ] The API returns only the JSON envelope, even on exceptions. No PHP notices appear in output.
- [ ] JS branches on `code`. Network errors show one toast and do not break polling.

**Architecture consistency**
- [ ] Business rules (score, band, validation authority) are in PHP only.
- [ ] Paths are relative and come from `data-api-base`.
- [ ] Shared logic lives in `includes/`, not copied between files.
- [ ] Custom CSS uses the `pc-` prefix. Bootstrap is changed only through variables in the theme layer.
- [ ] For slices that touch the UI: the design review checklist in [design.md §14](design.md#14-design-review-checklist-run-after-each-slice-that-touches-ui) has been run.

**SEO**
- [ ] Every new page sets `$meta` (title plus robots) according to the SEO-3 matrix. Every new API file sends `X-Robots-Tag: noindex`.

**Performance**
- [ ] Polling uses `setTimeout` chaining. APIs call `session_write_close()`.
- [ ] Feeds have `LIMIT 50`. Scripts are `defer`red.

**Unnecessary complexity**
- [ ] No unused helpers and no speculative options.
- [ ] Nothing from the out-of-scope list was added.

**Regressions**
- [ ] The TCs from earlier slices still pass. At minimum, re-run TC-06 and TC-07.

**Docs**
- [ ] Any change in behaviour, name or decision is reflected in `docs/`.
