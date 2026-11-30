# Reviews

Phase review and QA reports, written by the reviewer agents in [implementation-plan.md §1](../implementation-plan.md#1-agent-roster).

- File name: `{kind}-phase-{N}.md`, where `kind` is `qa`, `security`, `code`, `ui` or `seo`.
- Each finding has an ID (`{KIND}-{N}-{n}`, for example `SEO-0-2`), a severity (Critical, High, Medium or Low), the evidence and the owner agent.
- Reviewers never fix code. The owner agent fixes it and the same reviewer re-verifies ([implementation-plan.md §2.2](../implementation-plan.md#22-the-issue-loop)).
- Medium findings deferred with the owner's OK go in `deferred.md`.
- `*.tmp` files here are scratch and are git-ignored.
