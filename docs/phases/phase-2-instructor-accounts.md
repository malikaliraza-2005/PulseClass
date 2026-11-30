# Phase 2: Instructor accounts

| | |
| --- | --- |
| **Status** | **Analysis**: waiting on owner confirmation before code is written |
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
- [ ] TC-01 passes, except the API 401 step, which is verified in Phase 4.
- [ ] Logged-out access to any instructor page redirects to login.
- [ ] No open Critical or High findings. Docs synced, and the owner approves.
