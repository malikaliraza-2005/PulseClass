# Phase 7: Hardening and full audits

| | |
| --- | --- |
| **Status** | **In progress.** The analysis was confirmed by the owner on 2026-12-01 (decisions D1–D6 below). Branch: `phase-7/hardening`. |
| **Slices** | S9 |
| **Goal** | Turn a working app into a release candidate: full audits from every reviewer, full regression on a fresh database, the SEO and performance targets met, and a LAN demo rehearsal |
| **Requirements** | Module 7 (states table), NFR-1 to NFR-10, SEC-1 to SEC-10, SEO-1 to SEO-10, SM-1 |
| **Depends on** | [Phase 6](phase-6-end-and-summary.md) gate |
| **Next** | [Phase 8: Release and showcase](phase-8-release.md) (optional) |
| **Milestone** | M5 (complete) |

## Inputs to read
- [requirements.md](../requirements.md) Module 7, §4 (NFRs), §5 (SEO)
- [architecture.md §8](../architecture.md#8-security) (SEC-1 to SEC-10 and the anonymity statement)
- [design.md §14](../design.md#14-design-review-checklist-run-after-each-slice-that-touches-ui) (UI review checklist)
- [testing.md](../testing.md) (TC-01 to TC-17, and the NFR checks in §4)
- All earlier `docs/reviews/*`, including `deferred.md`

## Owner decisions for this phase (2026-12-01)

| # | Decision |
| --- | --- |
| D1 | The fresh database: back up the current one (`mysqldump`, session scratchpad), then rebuild from `sql/schema.sql` and `sql/seed.sql`. The full regression runs on it, and it stays as the clean seed afterwards. |
| D2 | SM-1: QA runs a simulated 5-device flow on the LAN first; the real rehearsal is the owner's, with 5 or more physical devices on the same Wi-Fi, following a one-page script. |
| D3 | Lighthouse is run by the owner from Chrome DevTools (Incognito, no extensions); the SEO reviewer measures LCP, CLS and the rest through headless Chrome meanwhile. No npm download. |
| D4 | SEC-1-2 and SEC-1-3 are fixed in XAMPP's Apache config (`ServerTokens Prod`, `ServerSignature Off`, `TraceEnable Off`) after a backup, with the steps added to `integrations.md`. |
| D5 | SEC-1-7: strict `sql_mode` is set per connection in `db.php` (app only, not the server). |
| D6 | The deferred Low UI items (UI-3-6, UI-3-10, UI-4-12, UI-4-7 3 m part) are re-checked by the UI reviewer; cheap fixes are made, the rest stay deferred to Phase 8. The 3 m check is the owner's. |

## Tasks

| ID | Task | Agent | Group | Output |
| --- | --- | --- | --- | --- |
| P7-1 | Full security audit: SEC-1 to SEC-10; the anonymity statement checked against the actual data flows (no tokens or IPs in output or logs); error hygiene; the `security-review` skill over the full diff | Security Reviewer | ∥ A | `docs/reviews/security-phase-7.md` |
| P7-2 | Full UI audit: the `design.md` §14 checklist on every screen at 360, 576, 768, 992 and 1400 px; keyboard-only walkthrough; reduced motion; projector "3 m rule"; every state from the Module 7 table triggered | UI Reviewer | ∥ A | `docs/reviews/ui-phase-7.md` |
| P7-3 | Full code review: duplication, dead code, complexity, the `architecture.md` §5 boundaries, the `code-review` skill over the full diff | Code Reviewer | ∥ A | `docs/reviews/code-phase-7.md` |
| P7-4 | SEO and performance audit: Lighthouse (mobile) on `index.php` with SEO at least 95 and Performance at least 90; the robots matrix verified page by page; `sitemap.php` returns 404 when `APP_PUBLIC_URL` is empty (review finding SEO-0-4); JSON-LD valid; no layout shift from fonts or the QR code; TC-17 | SEO Specialist (`claude-seo:seo-technical`, `claude-seo:seo-performance`) | ∥ A | `docs/reviews/seo-phase-7.md` |
| P7-5 | Full regression: TC-01 to TC-17 on a **fresh database**; the NFR checks in `testing.md` §4; a 5-device LAN rehearsal of the whole flow (SM-1) | QA Tester | ∥ A | `docs/test-results.md` |
| P7-6 | Fix every Critical, High and Medium finding (or defer it with the owner's OK); the agent that found each one re-verifies it | Owners of the affected files, then the reviewers | → A | Closed findings |
| P7-7 | Final docs sync; mark the docs as matching the release-candidate build | Lead Developer | → P7-6 | `docs/` |

## File ownership in this phase
The same as in Phases 1–6: the agent that owns a file fixes its findings. **Reviewers stay read-only.**

## Gate 7: release candidate (exit criteria)
- [ ] TC-01 to TC-17 all pass on a fresh database, and the results are recorded in `docs/test-results.md`.
- [ ] No open Critical or High findings. Medium findings are fixed or deferred with the owner's approval.
- [ ] Lighthouse on `index.php`: SEO at least 95, Performance at least 90.
- [ ] The 5-device LAN rehearsal has been done (SM-1).
- [ ] The docs match the build, and the owner approves the release candidate.
