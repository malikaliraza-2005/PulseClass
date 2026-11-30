# Implementation Plan: Phases, Agents and Gates

Status: Proposed · Date: 2026-12-01 · Execution: **Phase 0 in progress** (P0-4 and P0-7 done; P0-1, P0-2, P0-3 waiting on the owner; P0-5 and P0-6 wait on P0-1)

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

Legend: **∥ A** means the task belongs to parallel group A, so all tasks in the same group run at the same time. → means "after". Phase 0 can also start without waiting.

### Phase 0: Readiness and sign-off (no application code)

| ID | Task | Agent | Group | Output |
| --- | --- | --- | --- | --- |
| P0-1 | Upgrade XAMPP to PHP 8.x; confirm with `php -v` | **Owner** (you) | ∥ A | PHP 8 running (Q1, R7) |
| P0-2 | Answer open questions Q2–Q6, or accept their defaults | **Owner** | ∥ A | `open-questions.md` "Resolved" section |
| P0-3 | Approve `design.md` and ADR-0009 (font), and decide on the breakdown strip (FR-5.3 AC5) | **Owner** + UI/UX Designer | ∥ A | Design status set to Accepted |
| P0-4 | `git init`, `.gitignore` (excluding `config.php` and `docs/reviews/*.tmp`), initial commit of the docs | Lead Developer | ∥ A | A repository (the review skills need diffs) |
| P0-5 | Download and vendor Bootstrap 5.3.x, qrcodejs and the Atkinson Hyperlegible Next and Mono `woff2` files; record their versions | Frontend Developer | → P0-1 | `assets/vendor/**`, versions in `integrations.md` |
| P0-6 | Check whether Atkinson Next has `tnum`; finalise the numeral rule in `design.md` §4.2 | UI/UX Designer | → P0-5 | `design.md` updated |
| P0-7 | Confirm the SEO scope (§3) and the robots matrix (SEO-3) | SEO Specialist | ∥ A | A note in `docs/reviews/seo-phase-0.md` |

**Gate 0:** PHP 8 is confirmed; the design is approved; the repository exists; the vendor files are in place.

### Phase 1: Foundation (slice S0)

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P1-1 | `schema.sql` and `seed.sql` exactly as in `database.md`; import them into a fresh DB | Backend Developer | ∥ A | `sql/*` |
| P1-2 | `config.example.php` (committed) and `config.php` (git-ignored); `init.php`, `db.php`, and `functions.php` (`e`, `json_ok`, `json_error`, `read_json_body`, `require_method`) | Backend Developer | ∥ A → P1-1 | `config*.php`, `includes/{init,db,functions}.php` |
| P1-3 | The theme layer and tokens from `design.md` §4–5, `@font-face`, base typography, `:focus-visible` | Frontend Developer | ∥ A | `assets/css/style.css` |
| P1-4 | `api.js` (`apiRequest`, `showToast`) following `api.md` §4 | Frontend Developer | ∥ A | `assets/js/api.js` |
| P1-5 | `seo_head($meta)`: title pattern, description, robots, canonical and OG (SEO-1 to SEO-3, SEO-6, SEO-7); favicon; `robots.txt` (SEO-4); `.htaccess` compression and caching (SEO-9) | SEO Specialist | ∥ A | `includes/seo.php`, `robots.txt`, `.htaccess`, `favicon.*` |
| P1-6 | `header.php` and `footer.php`: landmarks, navbar, the toast region, deferred scripts, the anonymity footer, and calls to `seo_head()` | Frontend Developer | → P1-3, P1-5 | `includes/header.php`, `footer.php` |
| P1-7 | A blank smoke page that uses the header and footer; confirm no notices | Frontend Developer | → P1-2, P1-6 | Temporary, deleted after the gate |
| P1-8 | Reviews: Code (structure, `init` order), Security (SEC-1, SEC-4, SEC-10 skeleton), UI (tokens, focus, fonts) | Code, Security and UI Reviewers | ∥ B → P1-7 | `docs/reviews/*-phase-1.md` |
| P1-9 | QA: schema and seed import cleanly; smoke page with no notices; a fetch of a missing API file returns no HTML leak | QA Tester | ∥ B → P1-7 | `docs/reviews/qa-phase-1.md` |

**Gate 1:** Schema and seed load; the page shell renders with the theme, fonts and SEO head; reviews are clean.

### Phase 2: Instructor accounts (slice S1)

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P2-1 | `auth.php`: `require_login`, CSRF helpers, session hardening (SEC-3, SEC-4, SEC-5) | Backend Developer | ∥ A | `includes/auth.php` |
| P2-2 | Logic for register, login, logout and dashboard (empty-state query) (FR-1.1–1.3) | Backend Developer | → P2-1 | Page logic blocks |
| P2-3 | `forms.js`: Bootstrap validation, password Show toggle | Frontend Developer | ∥ A | `assets/js/forms.js` |
| P2-4 | Markup for register, login and dashboard following `design.md` §6.4 and §6.7, including the empty state | Frontend Developer | → P2-2 | Page view sections |
| P2-5 | `$meta` for these pages: login and register `noindex,follow`; dashboard `noindex,nofollow` (SEO-3) | SEO Specialist | → P2-2 | Values handed to the Backend in the logic block via the Lead |
| P2-6 | Security review: session fixation, CSRF on logout, generic login error, password hashing | Security Reviewer | ∥ B → P2-4 | review |
| P2-7 | Code and UI reviews | Code and UI Reviewers | ∥ B → P2-4 | reviews |
| P2-8 | QA: TC-01 (pages part); duplicate email; validation re-render keeps the input | QA Tester | ∥ B → P2-4 | qa report |

**Gate 2:** TC-01 (except the API 401 step) passes.

### Phase 3: Create lecture and student join (slices S2 + S3)

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P3-1 | `generate_code()` with retry, `require_owner()`, create logic (transaction, validation) (FR-1.4, FR-1.5) | Backend Developer | ∥ A | `functions.php`, `auth.php`, `instructor/create.php` logic |
| P3-2 | `live.php` header logic: join URL from `HTTP_HOST`, localhost flag, ended → summary redirect (FR-1.6) | Backend Developer | → P3-1 | `instructor/live.php` logic |
| P3-3 | `index.php` and `join.php` logic: code normalising, error redirects, `voter_token()` (FR-2.1, FR-2.2) | Backend Developer | ∥ A | page logic blocks, `auth.php` |
| P3-4 | `create.js`: add and remove topic fields (3–6) | Frontend Developer | ∥ A | `assets/js/create.js` |
| P3-5 | Markup for create, live (join panel, PIN, QR, localhost alert) and index (the six-cell PIN input), and join (topic blocks, no actions yet) | Frontend Developer | → P3-1, P3-2, P3-3 | view sections |
| P3-6 | `live.js` QR rendering (FR-1.6 AC3) | Frontend Developer | ∥ A | `assets/js/live.js` |
| P3-7 | `index.php` SEO: the only indexable page. Title, meta description, canonical (when public), OG and Twitter card, `og-image.png` at 1200×627, `WebApplication` JSON-LD (SEO-2, SEO-6 to SEO-8). `join.php` set to `noindex,nofollow`. | SEO Specialist (`seo-schema` for JSON-LD) | ∥ A | `seo.php` data, `assets/img/og-image.png` |
| P3-8 | Security review: PIN randomness, voter token never exposed (SEC-7), ownership | Security Reviewer | ∥ B → P3-5 | review |
| P3-9 | Code, UI and SEO reviews (Rich Results structure check on the JSON-LD) | Code, UI Reviewers, SEO Specialist | ∥ B → P3-5 | reviews |
| P3-10 | QA: TC-02, TC-03 (including a phone scan over the LAN), TC-04 steps 1–2 | QA Tester | ∥ B → P3-5 | qa report |

**Gate 3:** A lecture can be created, the PIN and QR show, and a phone can join.

### Phase 4: Core loop, vote to Confusion Map (slice S4)

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P4-1 | `require_active_lecture()`, `compute_score()`, `band_for()`; check them against every row of `requirements.md` §3.4 | Backend Developer | ∥ A | `functions.php`, `auth.php` |
| P4-2 | `api/submit_feedback.php` (topic ownership, upsert, 410) | Backend Developer | → P4-1 | `api/submit_feedback.php` |
| P4-3 | `api/get_live_stats.php` (aggregate query, `active_voters`, owner guard, `X-Robots-Tag`) | Backend Developer | → P4-1 | `api/get_live_stats.php` |
| P4-4 | `student.js` voting: pending state, `aria-pressed`, ✓ prefix, `localStorage` restore (FR-2.3, FR-3.2) | Frontend Developer | ∥ A (works from the `api.md` contract) | `assets/js/student.js` |
| P4-5 | `live.js` polling and rendering: topic rows, bars, breakdown strip, status line, reconnect (FR-5.1, FR-5.3) | Frontend Developer | ∥ A | `assets/js/live.js` |
| P4-6 | CSS-2 bar transition, CSS-3 breathing (with reduced motion), CSS-4 vote layout | Frontend Developer | ∥ A | `style.css` |
| P4-7 | Integration: both pages work against the real API on the LAN | Lead Developer + both developers | → P4-2…P4-6 | Integration log |
| P4-8 | Security review: forged lecture or topic IDs, NOT_JOINED, ended-lecture writes, IDOR on stats | Security Reviewer | ∥ B → P4-7 | review |
| P4-9 | Code review: query efficiency, `session_write_close`, `setTimeout` chaining. UI review: the projector "3 m rule", contrast, motion | Code and UI Reviewers | ∥ B → P4-7 | reviews |
| P4-10 | QA: TC-05, TC-06, TC-07, TC-08, TC-15, the TC-01 401 step, TC-13 step 2; NFR-1 timing | QA Tester | ∥ B → P4-7 | qa report |

**Gate 4:** A vote appears on the projector within 3 s, and the scores match the worked examples.

### Phase 5: Questions, upvotes, moderation (slices S5–S7)

These run as three short sub-slices in order (5a → 5b → 5c). Within each sub-slice, the Backend and Frontend work in parallel.

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P5a-1 | `submit_question.php` (length via `mb_strlen`, 30 s throttle) and `get_questions.php` | Backend Developer | ∥ A | `api/*` |
| P5a-2 | Student question form, counter, 5 s poll, feed, empty state, ended state; instructor queue | Frontend Developer | ∥ A | `student.js`, `live.js`, `style.css` |
| P5a-3 | QA: TC-09, TC-10, TC-11. Security: XSS paths through `textContent` (SEC-6) | QA Tester, Security Reviewer | ∥ B → A | reports |
| P5b-1 | `upvote_question.php` (transaction, `INSERT IGNORE`, `counted`) | Backend Developer | ∥ A | `api/upvote_question.php` |
| P5b-2 | Upvote button, its accessible name, `localStorage` disable | Frontend Developer | ∥ A | `student.js` |
| P5b-3 | QA: TC-12. Security: upvote stuffing | QA Tester, Security Reviewer | ∥ B → A | reports |
| P5c-1 | `moderate_question.php` (owner check, CSRF header, conditional update) | Backend Developer | ∥ A | `api/moderate_question.php` |
| P5c-2 | Mark answered and Hide buttons, the "Answered (n)" collapse, the hover no-reorder rule | Frontend Developer | ∥ A | `live.js` |
| P5c-3 | QA: TC-13. Security: CSRF and IDOR on moderation. Code and UI reviews for the whole phase. | QA, Security, Code and UI Reviewers | ∥ B → A | reports |

**Gate 5:** Questions flow from a phone to the projector; upvotes cannot be stuffed; moderation is owner-only.

### Phase 6: End lecture and summary (slice S8)

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P6-1 | `end.php` (POST, CSRF, idempotent), summary logic, `overall_score()`, lowest-two tie-break, duration | Backend Developer | ∥ A | `instructor/end.php`, `summary.php` logic, `functions.php` |
| P6-2 | `dashboard.js` end modal; ended state in `student.js` and `live.js` | Frontend Developer | ∥ A | JS files |
| P6-3 | Summary markup ("Re-teach first") and CSS-5 print stylesheet | Frontend Developer | → P6-1 | view section, `style.css` |
| P6-4 | Summary and end pages set to `noindex,nofollow` | SEO Specialist | ∥ A | `$meta` values |
| P6-5 | Reviews: Security (end-lecture CSRF, summary IDOR), Code, UI (print preview) | Security, Code and UI Reviewers | ∥ B → P6-3 | reviews |
| P6-6 | QA: TC-14, TC-16 (overall score **58**), TC-04 step 3 | QA Tester | ∥ B → P6-3 | qa report |

**Gate 6:** The full product flow works end to end.

### Phase 7: Hardening and full audits (slice S9)

| ID | Task | Agent | Group | Output |
| --- | --- | --- | --- | --- |
| P7-1 | Full security audit: SEC-1 to SEC-10, the anonymity statement checked against the actual data flows, error hygiene | Security Reviewer | ∥ A | `security-phase-7.md` |
| P7-2 | Full UI audit: `design.md` §14 on every screen at 360, 576, 768, 992 and 1400 px; keyboard-only; reduced motion; projector check | UI Reviewer | ∥ A | `ui-phase-7.md` |
| P7-3 | Full code review: duplication, dead code, complexity, `architecture.md` §5 boundaries | Code Reviewer | ∥ A | `code-phase-7.md` |
| P7-4 | SEO and performance audit: Lighthouse SEO **≥ 95** and Performance **≥ 90** on `index.php`; robots matrix verified page by page; JSON-LD valid; no CLS from fonts or the QR code (SEO-1 to SEO-10, TC-17) | SEO Specialist (`seo-technical`, `seo-performance`) | ∥ A | `seo-phase-7.md` |
| P7-5 | Full regression: TC-01 to TC-17 on a **fresh DB**; NFR checks (`testing.md` §4); a 5-device LAN rehearsal (SM-1) | QA Tester | ∥ A | `docs/test-results.md` |
| P7-6 | Fix every Critical and High finding, then re-verify each one with the agent that found it | Owners of the affected files, then the reviewers | → A | Closed findings |
| P7-7 | Final docs sync and the changelog | Lead Developer | → P7-6 | `docs/` |

**Gate 7 (release candidate):** All TCs pass; there are no open Critical, High or Medium findings, or the deferred ones are owner-approved; Lighthouse targets are met; the LAN rehearsal is done.

### Phase 8: Release and showcase (optional, owner-triggered)

| ID | Task | Agent | Output |
| --- | --- | --- | --- |
| P8-1 | `README.md`: what it is, screenshots, stack, XAMPP setup, the demo login | Lead Developer | README |
| P8-2 | A 60–90 s demo script (a phone votes Lost and the projector turns red) and a screenshot set | UI/UX Designer | `docs/showcase.md` |
| P8-3 | LinkedIn post draft, with the OG preview checked using LinkedIn Post Inspector once the app is public | SEO Specialist + Lead | Draft text |
| P8-4 | *Only if deploying publicly:* the `https` join URL, the `secure` cookie flag, the canonical/sitemap host (SEO-5, SEO-6), invite-only registration, and a backup plan | Backend Developer + SEO Specialist; Security Reviewer re-audits | A public-ready build |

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
