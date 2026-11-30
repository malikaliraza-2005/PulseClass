# ADR-0005: A topic with zero votes scores `null`; the overall score is vote-weighted

- Status: Accepted
- Date: 2026-11-30
- Related: FR-5.2, FR-5.3, FR-6.3; [requirements.md §3](../requirements.md#3-scoring); review issues C-1, C-2, C-3

## Context
PRD v1.0 scored a topic with no votes as 100, which shows green. That is a false "everyone understands" signal, and it would also skew the summary average and the lowest-topic ranking. v1.0 also had two conflicting weight schemes (1.0/0.5/0.0 and 100/50/0), and its API example score was wrong: 4/10/14 is 32, not 46.

## Decision
- `score = null` when N = 0. Otherwise `score = (int) round((100·U + 50·C) / N)`.
- A `null` score maps to band `none`: a grey, full-width bar labelled "No votes yet". It is excluded from every average and ranking.
- The overall summary score is **vote-weighted**: `round(Σ(100U + 50C) / ΣN)`. It is never the mean of the topic scores.
- One weight table (100/50/0) is the single source. PHP computes `score` and `band`, and JS only renders them.
- There is no minimum-sample rule. Low vote counts are shown next to the score instead ("(1 vote)").

## Consequences
- The worked examples in [requirements.md §3.4](../requirements.md#34-worked-examples-these-are-acceptance-tests-tc-05) are acceptance tests (TC-05, TC-16). For example, the overall score is 58, while a naive mean would give 39.
- JSON `score` can be `null`, so JS must handle it: remove `aria-valuenow` and use full width with grey.

## Alternatives considered
- **Score 100 for no votes (v1.0):** misleading.
- **Score 0 for no votes:** a false alarm (red pulse).
- **Hide topics with no votes:** the instructor loses sight of topics nobody has rated yet.
- **Mean of the topic scores for the overall:** over-weights topics with few votes.
