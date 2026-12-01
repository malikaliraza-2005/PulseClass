# Phase 7: Hardening and full audits

| | |
| --- | --- |
| **Status** | **Done.** Release candidate approved by the owner on 2026-12-02. The analysis was confirmed on 2026-12-01 (decisions D1–D7 below). Branch: `phase-7/hardening`. |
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
| D7 | (2026-12-02) SEC-7-1: XAMPP's own pages are restricted to the laptop (`Require local`, `httpd-xampp.conf`, backed up first). SEC-7-2 and SEC-7-4 are accepted as they are. |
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

## Audit round (2026-12-01)
Before the audits: the database was rebuilt fresh (D1), strict `sql_mode` set per connection (D5, ADR-0010), Apache hardened (D4), and the owner's script written ([demo-rehearsal.md](../demo-rehearsal.md)).

| Audit | Result |
| --- | --- |
| Security ([report](../reviews/security-phase-7.md)) | 0 Critical/High/Medium; SEC-1..10 and the anonymity statement pass; D4/D5 closures verified. SEC-7-1 (Low, XAMPP's demo site and `phpinfo.php` on the LAN), SEC-7-2 and SEC-7-4 (Info, MariaDB on all interfaces; Apache access log has student IPs): owner decisions at the gate. SEC-7-3 (Info, session files for cookie-less requests): fixed in `init.php`. The `security-review` skill could not run (no git remote); an independent full read found nothing new. |
| QA ([test-results](../test-results.md)) | TC-01 to TC-17 pass on the fresh database (TC-03 scan and TC-17 Lighthouse are the owner's); NFR-1, 5, 7, 8, 9 pass; all 13 Module 7 states triggered; simulated SM-1 with 5 students in 15.5 s; strict mode saves every maximum-length field. QA-7-1 (Low, docs): fixed with UI-7-1. |
| Code ([report](../reviews/code-phase-7.md)) | 3 Low, 6 Info. Fixed: CODE-7-1 (strict mode documented, ADR-0010), CODE-7-2 (database.md §6.5, §6.7, §6.8 bound parameters, §6.9a added), CODE-7-3 (sitemap built, §7.11 placement, tree), CODE-7-4 (cross-references), CODE-7-7 (`console.error` for non-network errors). Accepted for Phase 8: CODE-7-5, 7-6, 7-8. |
| UI ([report](../reviews/ui-phase-7.md)) | 5 Low. Fixed: UI-7-1 (ended is a neutral alert on index), UI-7-3 (re-teach on a phone), UI-7-4 (budget figures), UI-7-5 (ended live grid). Deferred to Phase 8: UI-7-2 (styled 404), UI-4-12. Closed: UI-3-6 (accepted), UI-3-10 (already fixed). UI-4-7: the owner's 3 m check. |
| SEO ([report](../reviews/seo-phase-7.md)) | 6 Low, 3 Info. Fixed: SEO-7-1 (`sitemap.php`, 404 on the LAN), SEO-7-2 (no Mono preload on index), SEO-7-3 (`no-cache` on index), SEO-7-4 (image cache), SEO-7-5 (Log in target), SEO-7-6 (card type). Estimate: Lighthouse mobile Performance about 95–100, SEO 100. CLS 0 on every page. |
| Lead re-test | API and flow suites 36/29/25/43 pass after the session change; index states, headers and cache verified with curl; UI-7-3 and UI-7-5 measured in the browser; no JS errors. |

## File ownership in this phase
The same as in Phases 1–6: the agent that owns a file fixes its findings. **Reviewers stay read-only.**

## Gate 7: release candidate (exit criteria)
- [x] TC-01 to TC-17 all pass on a fresh database, and the results are recorded in `docs/test-results.md` (TC-03 scan and TC-17 part 3 are the owner's).
- [x] No open Critical or High findings. No Medium findings were raised.
- [ ] Lighthouse on `index.php`: SEO at least 95, Performance at least 90. **Not reported:** the owner approved without sending scores. The SEO reviewer's headless estimate is SEO 100, Performance about 95–100 (not a Lighthouse run).
- [ ] The 5-device LAN rehearsal has been done (SM-1). **Not reported:** the owner approved without a rehearsal result. QA's simulated 5-student run passed (15.5 s). Do it before the live demo ([demo-rehearsal.md](../demo-rehearsal.md)).
- [x] The docs match the build, and the owner approves the release candidate (2026-12-02).
