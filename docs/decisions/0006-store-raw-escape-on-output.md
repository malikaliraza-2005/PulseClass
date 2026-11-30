# ADR-0006: Store user text raw and escape it on output

- Status: Accepted
- Date: 2026-11-30
- Related: FR-4.1 AC3, SEC-6, TC-10; review issue C-20

## Context
PRD v1.0 stripped tags on input and required `htmlspecialchars` only in PHP views. But the question text reaches both pages through JSON and is rendered by JavaScript. If that JS used `innerHTML`, stored XSS would run on the instructor's dashboard. Stripping on input also mangles legitimate questions, such as "Why does `<br>` break my form?".

## Decision
- **Input:** trim, check the length, and store the text exactly as typed. There is no `strip_tags` and no HTML-encoding.
- **PHP output:** always go through `e($s)` = `htmlspecialchars($s, ENT_QUOTES, 'UTF-8')`.
- **JS output:** user data is rendered only with `textContent` or `createElement`. **`innerHTML` with user data is forbidden.** `innerHTML` may be used only for static markup written in the code.
- API responses always send `Content-Type: application/json`.

## Consequences
- Questions keep their original text, and escaping always fits the output context.
- Every new rendering path has to follow the rule. The self-review checklist checks it, and TC-10 tests it.

## Alternatives considered
- **Sanitise on input (v1.0):** loses data and does not protect the JS rendering path.
- **HTML-encode on input:** double-encodes in PHP views and breaks the length rules.
- **CSP:** deferred as out of scope; it would only be defence in depth.
