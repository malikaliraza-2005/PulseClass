# Phase 2: Instructor accounts

| | |
| --- | --- |
| **Status** | **In progress.** The analysis was confirmed by the owner on 2026-12-01 (decisions D1–D7 below). Branch: `phase-2/instructor-accounts`. |
| **Slices** | S1 |
| **Goal** | An instructor can register, log in, see their (empty) dashboard and log out securely |
| **Requirements** | FR-1.1, FR-1.2, FR-1.3 (empty state), SEC-3, SEC-4, SEC-5, SEO-3 |
| **Depends on** | [Phase 1](phase-1-foundation.md) gate |
| **Next** | [Phase 3: Create lecture and student join](phase-3-create-and-join.md) |
| **Milestone** | M1 (complete) |

## Inputs to read
- [requirements.md](../requirements.md) Module 1 (FR-1.1 to FR-1.3) and the §1 permission matrix
- [architecture.md](../architecture.md) §7.1 (auth) and §8 (SEC-3 to SEC-5)
- [design.md](../design.md) §6.4 (dashboard), §6.7 (login and register), §10 (wording)
- [api.md §3](../api.md#3-server-rendered-php-pages) (page routes)

## Interfaces fixed before building
- `includes/auth.php`: `current_instructor(): ?array` (`id`, `name`, `email` of the logged-in instructor, looked up once per request; `null` when logged out or when the row no longer exists), `require_login(): array` (returns that row; a page redirects to `login.php`, an API file gets 401 `UNAUTHENTICATED`), `login_instructor(int $id)`, `logout_instructor()`, `csrf_field(): string`, `csrf_check(): void` (403 page or 403 `CSRF_INVALID`), `forbidden_page(string $heading, string $message): never`. `require_owner()`, `voter_token()` and `require_active_lecture()` arrive with the phases that first use them.
- `functions.php` gains `redirect(string $location): never` (302 and exit; pages only).
- View variable **`$instructor`** (`?array`): when set, `header.php` shows the instructor navbar (name and the **Log out** form). Instructor pages set it from `require_login()`.
- `forms.js` works on any `form.pc-validate` (with `novalidate`): on submit it marks invalid fields with `is-invalid` and `aria-invalid`, writes the message into the element whose id is in the field's `data-feedback` (`data-missing-message` for an empty required field, otherwise `data-invalid-message`), focuses the first invalid field, and disables the submit button until the page is shown again (`pageshow`). `data-match="<id>"` makes a field match another (password confirmation). A `button[data-pc-password-toggle="<id>"]` toggles that password field between hidden and shown.

## Owner decisions for this phase (2026-12-01)

| # | Decision |
| --- | --- |
| D1 | The dashboard is built in full. **Open live**, **Summary** and **New lecture** link to pages that arrive in Phases 3 and 6, so they 404 until then (QA marks them not applicable). **End** and its modal are added in Phase 6, with `dashboard.js`. |
| D2 | The navbar's instructor name is looked up per request by `current_instructor()` and passed to `header.php` as `$instructor`. No new `$_SESSION` key. |
| D3 | A logged-in instructor who opens `login.php` or `register.php` is redirected to the dashboard. |
| D4 | Passwords longer than 72 bytes are rejected with a clear message (bcrypt ignores the rest). |
| D5 | When the email is not found, login still runs `password_verify` against a dummy hash, so a wrong email and a wrong password take the same time. |
| D6 | Logged-in pages send `Cache-Control: no-store` (PHP's `nocache` session limiter, set explicitly in `init.php`). |
| D7 | Login and register have no CSRF token, as the docs intend (the token is created at login and no new session key is allowed). The login-CSRF risk is accepted and recorded in `architecture.md` §8. |

## Tasks

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P2-1 | `auth.php`: `require_login()`, `csrf_field()`, `csrf_check()`, session hardening (SEC-3, SEC-4, SEC-5) | Backend Developer | ∥ A | `includes/auth.php` |
| P2-2 | Logic blocks for `register.php`, `login.php` (`session_regenerate_id`), `logout.php` (POST + CSRF) and `dashboard.php` (own lectures, newest first) | Backend Developer | → P2-1 | Logic blocks of `instructor/{register,login,logout,dashboard}.php` |
| P2-3 | `forms.js`: Bootstrap client-side validation, password **Show** toggle | Frontend Developer | ∥ A | `assets/js/forms.js` |
| P2-4 | Markup for register, login and dashboard (table, status badges, empty state, navbar logout form), following `design.md` | Frontend Developer | → P2-2 | View sections of the same pages |
| P2-5 | `$meta` values: login and register `noindex,follow`; dashboard `noindex,nofollow`; titles per SEO-1 | SEO Specialist | → P2-2 | Values handed to the Backend via the Lead |
| P2-6 | Security review: session fixation, CSRF on logout, generic login error, password hashing, redirect on unauthenticated access | Security Reviewer | ∥ B → P2-4 | `docs/reviews/security-phase-2.md` |
| P2-7 | Code review and UI review (form layout, validation states, keyboard, 360 px) | Code and UI Reviewers | ∥ B → P2-4 | `docs/reviews/{code,ui}-phase-2.md` |
| P2-8 | QA: TC-01 (page steps); duplicate email; a validation error re-renders the form with the input kept (except passwords) | QA Tester | ∥ B → P2-4 | `docs/reviews/qa-phase-2.md` |

## File ownership in this phase

| File | Owner |
| --- | --- |
| `includes/auth.php`, logic blocks of the 4 pages | Backend Developer |
| `assets/js/forms.js`, view sections of the 4 pages | Frontend Developer (after the P2-2 hand-off) |
| `$meta` values | SEO Specialist (via the Lead) |

## Gate 2 (exit criteria)
- [x] TC-01 passes, except the API 401 step, which is verified in Phase 4 (QA in headless Chrome and curl; [qa-phase-2.md](../reviews/qa-phase-2.md)).
- [x] Logged-out access to any instructor page redirects to login.
- [x] No open Critical or High findings (no Medium either). Docs synced.
- [ ] The owner approves.

## Review rounds (2026-12-01)

| Round | Result |
| --- | --- |
| 1 (commit `c92835d`) | QA 22 pass, 0 fail, 2 N/A. Security 4 Low. Code 7 Low. UI 4 Medium, 10 Low. No Critical or High. |
| 2 (commit `71fefb4`) | Every round-1 finding was fixed. The UI re-check found a regression, UI-2-16 (Medium: the dashboard scrolled sideways at 360 px), and UI-2-15 (Low: autofocus order). |
| 3 (commit `1f5d7f9`) | Both were fixed and re-verified in the browser. Nothing is open. |

Reports: [security](../reviews/security-phase-2.md), [code](../reviews/code-phase-2.md), [UI](../reviews/ui-phase-2.md), [QA](../reviews/qa-phase-2.md).

Lead default during review, waiting on the owner's approval at Gate 2: the anonymity footer is shown on student pages only (UI-2-4).
