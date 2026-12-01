# Phase 3: Create lecture and student join

| | |
| --- | --- |
| **Status** | **Analysis**: waiting on owner confirmation before code is written |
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
- [ ] TC-02, TC-03 and TC-04 (steps 1–2) pass.
- [ ] A real phone on the LAN joins by scanning the QR code.
- [ ] View-source of `join.php` shows no voter token.
- [ ] No open Critical or High findings. Docs synced, and the owner approves.
