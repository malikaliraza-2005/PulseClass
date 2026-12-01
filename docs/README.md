# PulseClass Documentation

This folder is the **source of truth** for PulseClass. Code follows these docs. If you change any behaviour in the code, update the matching doc in the same change.

## Reading order

| # | File | Answers | Read before... |
| --- | --- | --- | --- |
| 1 | [product.md](product.md) | Why are we building this, for whom, and what is in or out of scope? | anything |
| 2 | [requirements.md](requirements.md) | What exactly must the system do? (FR, scoring, UI states, NFR) | building any feature |
| 3 | [architecture.md](architecture.md) | How is it structured? Folders, modules, request lifecycle, auth, errors, config, security | writing any code |
| 3a | [design.md](design.md) | How does it look and read? Visual direction, tokens, Bootstrap theming, screen layouts, components, states, microcopy, accessibility | building any screen |
| 4 | [database.md](database.md) | Tables, constraints, seed data, canonical queries, `$_SESSION` keys | touching SQL |
| 5 | [api.md](api.md) | JSON endpoints, PHP page routes, envelopes, error codes | writing PHP endpoints or `fetch` calls |
| 6 | [integrations.md](integrations.md) | Vendored libraries, XAMPP, LAN demo setup | setup and deployment |
| 7 | [testing.md](testing.md) | Testing strategy and the 17 manual test cases | marking anything "done" |
| 7a | [demo-rehearsal.md](demo-rehearsal.md) | The owner's 5-device rehearsal (SM-1), Lighthouse run and 3 m projector check | the live demo |
| 8 | [implementation-plan.md](implementation-plan.md) | The agent roster, orchestration rules, SEO scope and the phase index | running any phase |
| 8a | [phases/](phases/) | One file per phase (0–8): tasks, assigned agents, parallel groups, file ownership, exit gate | starting that phase |
| 9 | [decisions/](decisions/) | Why key choices were made (ADRs) | changing a key choice |
| 10 | [open-questions.md](open-questions.md) | Decisions still waiting on the project owner | assuming a default |

## Precedence when documents disagree

1. `decisions/` (an accepted ADR) beats everything else on its own topic.
2. `database.md` and `api.md` beat prose in `requirements.md` on exact names, types and codes.
3. `requirements.md` beats `product.md` on behaviour.
4. Any disagreement is a documentation bug. Fix the docs first, then the code.

## Provenance

These docs were derived from `../pulseclass-prd-final.md` (PRD v2.0). That PRD came out of a Critic → Defender → Finalizer review of the original `../pulseclass-prd.md` (v1.0), and the review files are in `../prd-review/`. The PRD files are now **archived inputs**: from now on, edit the docs here, not the PRD.

Requirement IDs (FR-x.y, SEC-n, NFR-n, CSS-n, TC-nn, R-n, A-n) are unchanged from the PRD, so traceability is kept.

## Priority tags

**[M]** Must, **[S]** Should, **[C]** Could. Build every [M] item first, then [S]. Leave [C] items until everything else works.
