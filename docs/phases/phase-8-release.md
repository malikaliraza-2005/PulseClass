# Phase 8: Release and showcase (optional)

| | |
| --- | --- |
| **Status** | Not started. **This phase runs only when the owner triggers it.** |
| **Slices** | None. This is packaging and presentation. |
| **Goal** | Present the project: a README, a demo video script and screenshots, a LinkedIn post, and, only if chosen, a hardened public deployment |
| **Requirements** | SEO-5, SEO-6, SEO-7 (public only); the security re-audit for public hosting |
| **Depends on** | [Phase 7](phase-7-hardening.md) gate |
| **Next** | None |

## Inputs to read
- [product.md](../product.md) (the summary, for the README and the post)
- [design.md §10](../design.md#10-content-and-microcopy) (voice)
- [integrations.md](../integrations.md) (setup steps for the README)
- [requirements.md §5](../requirements.md#5-seo-requirements) (SEO-5 to SEO-7)

## Tasks

| ID | Task | Agent | Output |
| --- | --- | --- | --- |
| P8-1 | `README.md`: what it is, screenshots, stack, XAMPP setup, the demo login, a link to `docs/` | Lead Developer | `README.md` at the repository root |
| P8-2 | A 60–90 s demo script (a phone votes "Lost" and the projector row turns red within 3 s) and a screenshot set (the Confusion Map, the phone voting screen, the printed summary). Use the seed data only. | UI/UX Designer | `docs/showcase.md` |
| P8-3 | LinkedIn post draft. Once the app is public, check the OG preview with LinkedIn Post Inspector. | SEO Specialist + Lead Developer | Draft text in `docs/showcase.md` |
| P8-4 | *Only if deploying publicly:* build the join URL with `https`; set the `secure` cookie flag; set `APP_PUBLIC_URL` (which enables the canonical link and sitemap, SEO-5 and SEO-6); serve the app at the domain root so that `robots.txt` takes effect ([open-questions.md](../open-questions.md) Q7); invite-only registration; a backup plan | Backend Developer + SEO Specialist | A public-ready build |
| P8-5 | *Only if P8-4 happens:* a security re-audit for internet exposure | Security Reviewer | `docs/reviews/security-phase-8.md` |

## Gate 8 (exit criteria)
- [ ] The README lets a new person run the app on XAMPP using only its own instructions.
- [ ] No real student data appears in any video or screenshot, and no `config.php` with a password is committed.
- [ ] If the app is deployed publicly, the P8-5 audit has no open Critical or High findings.
