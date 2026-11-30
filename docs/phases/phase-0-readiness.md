# Phase 0: Readiness and sign-off

| | |
| --- | --- |
| **Status** | **Done** (2026-12-01). Every task is complete and Gate 0 has passed. Branch: `phase-0/readiness`. |
| **Slices** | None. **No application code is written in this phase.** |
| **Goal** | Remove every blocker so that Phase 1 can start with a compliant environment, an approved design and a repository the review skills can work with |
| **Depends on** | Nothing |
| **Next** | [Phase 1: Foundation](phase-1-foundation.md) |
| **Rules** | [Agent roster, orchestration rules and checklist](../implementation-plan.md) |

## Inputs to read
- [open-questions.md](../open-questions.md): Q1–Q7
- [design.md](../design.md) and [ADR-0009](../decisions/0009-atkinson-hyperlegible-typeface.md)
- [integrations.md](../integrations.md): what to vendor
- [implementation-plan.md §3](../implementation-plan.md#3-seo-scope-what-seo-friendly-means-for-this-app): SEO scope

## Tasks

| ID | Task | Agent | Group | Output |
| --- | --- | --- | --- | --- |
| P0-1 ✅ | Upgrade XAMPP to PHP 8.x and confirm with `C:\xampp\php\php.exe -v` | **Owner** (you) | ∥ A | **Done**: XAMPP 8.2.12 (PHP 8.2.12, MariaDB 10.4.32) at `C:\xampp`, verified over HTTP; commit `75354a0` |
| P0-2 ✅ | Answer open questions Q2–Q7, or accept their defaults | **Owner** | ∥ A | **Done**: all defaults accepted; commit `3107f29`. New Q8 (missing glyphs) is open with a default. |
| P0-3 ✅ | Approve `design.md` and ADR-0009 (the font), and decide on the breakdown strip (FR-5.3 AC5) | **Owner** + UI/UX Designer | ∥ A | **Done**: both Accepted on 2026-12-01; the breakdown strip is kept |
| P0-4 ✅ | `git init`; `.gitignore` excluding `pulseclass/config.php` and `docs/reviews/*.tmp`; initial commit of the docs | Lead Developer | ∥ A | **Done**: commit `3701e35` |
| P0-5 ✅ | Download and vendor Bootstrap 5.3.x, qrcodejs and the Atkinson Hyperlegible Next and Mono `woff2` files plus `OFL.txt`; record the exact versions | Frontend Developer | → P0-1 | **Done**: Bootstrap 5.3.9, qrcodejs `04f46c6`, Atkinson Next 2.001 (variable) and Mono 2.001; versions and SHA-256 in `integrations.md`; commit `3107f29` |
| P0-6 ✅ | Check whether Atkinson Hyperlegible Next has `tnum` (tabular figures); finalise the numeral rule in `design.md` §4.2 | UI/UX Designer | → P0-5 | **Done**: Next has `tnum`; numerals stay in Next with `tabular-nums`; commit `3107f29` |
| P0-7 ✅ | Confirm the SEO scope and the robots matrix (SEO-3) | SEO Specialist (desk review done by the Lead) | ∥ A | **Done**: [reviews/seo-phase-0.md](../reviews/seo-phase-0.md). The scope and matrix are confirmed. Findings SEO-0-1 (raised as Q7), SEO-0-3 and SEO-0-4 are carried forward. |

Legend: **∥ A** means the task runs in parallel group A; → means it waits for the task named.

## File ownership in this phase

| File / folder | Owner |
| --- | --- |
| `.gitignore`, repository setup | Lead Developer |
| `pulseclass/assets/vendor/**` | Frontend Developer |
| `docs/design.md` | UI/UX Designer |
| `docs/reviews/seo-phase-0.md` | SEO Specialist |

## Gate 0 (exit criteria)
- [x] `php -v` reports 8.x (8.2.12).
- [x] Q1–Q7 are resolved, or their defaults have been accepted in writing.
- [x] `design.md` and ADR-0009 have status **Accepted**.
- [x] The git repository exists, with the docs committed.
- [x] The vendor files are in place, and their versions are recorded.
- [x] The owner approves the start of Phase 1 (2026-12-01). Code starts only after the Phase 1 analysis is confirmed.
