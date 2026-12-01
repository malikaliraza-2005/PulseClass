# Phase 3: Create lecture and student join

| | |
| --- | --- |
| **Status** | **Done** (2026-12-01). Gate 3 passed and the owner approved it, including the Lead decisions listed under Review rounds. Branch: `phase-3/create-and-join`. |
| **Slices** | S2, S3 |
| **Goal** | An instructor creates a lecture and projects its PIN, URL and QR code; a phone joins by PIN or QR and sees the topics |
| **Requirements** | FR-1.3 (table), FR-1.4, FR-1.5, FR-1.6, FR-2.1, FR-2.2, CSS-4 (layout), CSS-6, SEO-2, SEO-6, SEO-7, SEO-8 |
| **Depends on** | [Phase 2](phase-2-instructor-accounts.md) gate |
| **Next** | [Phase 4: Core loop](phase-4-core-loop.md) |
| **Milestone** | M2 |

## Inputs to read
- [requirements.md](../requirements.md) FR-1.3 to FR-1.6, Module 2, and §5 (SEO)
- [database.md](../database.md) §3 (`lectures`, `topics`) and §4 (`$_SESSION` keys)
- [design.md](../design.md) §6.1 (index PIN input), §6.2 (join), §6.3 (live join panel), §6.5 (create), §7.4–7.5
- [ADR-0002](../decisions/0002-server-issued-voter-tokens.md) (voter tokens)

## Interfaces fixed before building
- `functions.php`: `generate_code(): string` (FR-1.5 AC1), `join_url(string $code): string` (FR-1.6 AC2, D2), `is_localhost_request(): bool` (FR-1.6 AC4).
- `auth.php`: `require_owner(PDO $pdo, int $lectureId): array` returns the lecture row (`id`, `instructor_id`, `title`, `lecture_code`, `status`, `created_at`, `ended_at`). Logged out: as `require_login()`. A missing lecture: 404 page (API: 404 `NOT_FOUND`). Another instructor's lecture: 403 page (API: 403 `FORBIDDEN`). `issue_voter_token(int $lectureId): void` is called only by `join.php`; `voter_token(int $lectureId): ?string` reads it (Phase 4 adds the API `NOT_JOINED` guard). `forbidden_page()` becomes a wrapper of `error_page(int $status, string $heading, string $message)`.
- New view variables: `$bodyData` (array of `data-*` attributes for `<body>`, keys `^[a-z][a-z0-9-]*$`) and `$vendorScripts` (vendor files under `assets/vendor/`, loaded after Bootstrap and before `api.js`).
- `live.php` markup that Phase 4 fills: each topic row is `.pc-topic-row[data-topic-id][data-band="none"]`; the QR container is `#pc-qr[data-join-url]`.
- `forms.js`: a field with a custom validity message (`setCustomValidity`) shows that message; any field already marked invalid is re-checked on every input in its form.

## Owner decisions for this phase (2026-12-01)

| # | Decision |
| --- | --- |
| D1 | The localhost warning uses the design.md §10 wording; FR-1.6 AC4 is updated to match. |
| D2 | The join URL is `APP_PUBLIC_URL` + `/join.php?code=` when that constant is set; otherwise `http://` + `HTTP_HOST` + `APP_BASE_PATH` + `/join.php?code=` (FR-1.6 AC2 updated). |
| D3 | No dead controls. Student topic cards show names only (votes: Phase 4); the tab bar and Questions section arrive in Phase 5. The live page shows the PIN, URL, QR, **Hide join info** and topic rows reading "No votes yet"; the questions panel, status line and **End lecture** arrive in Phases 4–6. |
| D4 | TC-03 step 3 uses the owner's phone on the same Wi-Fi (this laptop: `192.168.1.9`). If it cannot connect, the owner changes the Windows firewall; Claude does not change security settings. |
| D5 | No rate limit on `join.php` code guessing (31^6 codes); logged as a known Low. |

## Tasks

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P3-1 | `generate_code()` with retry on SQLSTATE 23000; `require_owner()` (its 403 page sends `noindex,nofollow`, per review finding SEO-0-3); `create.php` logic (transaction, validation, case-insensitive duplicate check) | Backend Developer | ∥ A | `functions.php`, `auth.php`, `instructor/create.php` logic |
| P3-2 | `live.php` header logic: join URL from `HTTP_HOST`, localhost flag, redirect to the summary if the lecture has ended | Backend Developer | → P3-1 | `instructor/live.php` logic |
| P3-3 | `index.php` and `join.php` logic: code normalising, error redirects, `voter_token()` issuance | Backend Developer | ∥ A | Page logic blocks, `auth.php` |
| P3-4 | `create.js`: add and remove topic fields (3–6), with the disabled states | Frontend Developer | ∥ A | `assets/js/create.js` |
| P3-5 | Markup: `create.php`, `live.php` (join panel with PIN, URL, QR, localhost alert; topic row placeholders), `index.php` (the six-cell PIN input), `join.php` (topic blocks with no vote actions yet, tab bar); dashboard table rows | Frontend Developer | → P3-1, P3-2, P3-3 | View sections |
| P3-6 | `live.js`: QR rendering from `data-join-url` (FR-1.6 AC3) | Frontend Developer | ∥ A | `assets/js/live.js` |
| P3-7 | `index.php` SEO, as the only indexable page: title, meta description, canonical (when public), OG and Twitter card, `og-image.png` at 1200×627, `WebApplication` JSON-LD. `join.php` set to `noindex,nofollow`. | SEO Specialist (`claude-seo:seo-schema` for the JSON-LD) | ∥ A | `includes/seo.php` data, `assets/img/og-image.png` |
| P3-8 | Security review: PIN randomness and alphabet; the voter token never appears in HTML, JS or responses (SEC-7); ownership on `live.php` | Security Reviewer | ∥ B → P3-5 | `docs/reviews/security-phase-3.md` |
| P3-9 | Code review, UI review (PIN legibility, QR sizing, 360 px), SEO review (JSON-LD structure, OG tags) | Code and UI Reviewers, SEO Specialist | ∥ B → P3-5 | `docs/reviews/{code,ui,seo}-phase-3.md` |
| P3-10 | QA: TC-02, TC-03 (including a real phone scan over the LAN), TC-04 steps 1–2 | QA Tester | ∥ B → P3-5 | `docs/reviews/qa-phase-3.md` |

## File ownership in this phase

| File | Owner |
| --- | --- |
| `functions.php`, `auth.php`, logic blocks of `create`, `live`, `index`, `join` | Backend Developer |
| `create.js`, `live.js`, view sections, `style.css` | Frontend Developer |
| `seo.php`, `og-image.png` | SEO Specialist |

## Gate 3 (exit criteria)
- [x] TC-02, TC-03 and TC-04 (steps 1–2) pass ([qa-phase-3.md](../reviews/qa-phase-3.md); TC-02 steps 1 and 3 became a full pass after QA-3-1 was fixed).
- [x] A real phone on the LAN joins by scanning the QR code (the owner ran it on 2026-12-01 and reported a pass).
- [x] View-source of `join.php` shows no voter token (QA and Security).
- [x] No open Critical, High or Medium findings. Docs synced.
- [x] The owner approved (2026-12-01).

## Review rounds (2026-12-01)

| Round | Result |
| --- | --- |
| 1 (commits `f033079`, `f799869`) | QA: 21 pass, 1 partial, 1 pending the owner. Security: 2 Low. Code: 9 Low. SEO: 1 Medium, 7 Low. UI: 1 High (UI-3-1), 2 Medium, 11 Low. |
| 2 (commit `c8ca1b8`) | Everything fixed except UI-3-6 and UI-3-10, deferred to Phase 7. The UI re-check found UI-3-15 (Medium: the 320 px QR lacked a quiet zone) and 2 new Lows. |
| 3 (commit `74f176d`) | All fixed and re-verified in the browser. Nothing is open. |

The owner's phone scan (TC-03 step 3) passed. Reports: [security](../reviews/security-phase-3.md), [code](../reviews/code-phase-3.md), [UI](../reviews/ui-phase-3.md), [SEO](../reviews/seo-phase-3.md), [QA](../reviews/qa-phase-3.md).

Lead decisions taken under the owner's "go with recommendations" (2026-12-01), approved at Gate 3:
- the live page uses the full screen width (UI-3-1);
- only the code line is sticky on `join.php` (UI-3-3);
- a wrong topic count marks every row invalid (QA-3-1);
- the PIN paste clean-up (CODE-3-8);
- the index title "Join a lecture: anonymous feedback" (SEO-3-4).
