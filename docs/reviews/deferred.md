# Deferred findings

Findings left open at a phase gate. Medium findings need the owner's OK to be listed here; Low findings are logged and picked up in Phase 7 or the phase named.

| ID | Severity | Finding | Why deferred | Pick up in |
| --- | --- | --- | --- | --- |
| SEC-1-2 (part) | Low | Apache `Server` header and error pages show the full version (`ServerTokens`, `ServerSignature`) | Server-config only (`httpd.conf`), not app code; `X-Powered-By` and `nosniff` are fixed in the app | Phase 7 (owner's XAMPP config) |
| SEC-1-3 | Low | HTTP `TRACE` is enabled | `TraceEnable` is server-config only | Phase 7 (owner's XAMPP config) |
| SEC-1-4 | Low | `api/` paths with `%2f`, `%5c` or `%00` get Apache's HTML 404 | Apache rejects them before the rewrite runs; nothing is exposed | Phase 7 |
| SEC-1-7 | Low | MariaDB runs without a strict `sql_mode`, so over-long values would be truncated | PHP validates every length before writing (`mb_strlen`); defence in depth only | Phase 7 |
| (known) | Low | `/pulseclass/api` without a slash gets Apache's HTML 301; `api/.htaccess` gets Apache's HTML 403 | Apache's own behaviour; nothing is exposed | Phase 7 |
| UI-1-7 (part) | Low | Nav pills, badges and the `info` toast still use Bootstrap defaults | Themed when the phase that first uses them is built | Phases 2–6 |
| UI-1-10 | Low | The Mono font is not preloaded, so the PIN may swap fonts | Only the PIN pages need it | Phase 3 (P3-5) |
| UI-1-11 | Low | No skip link or `nav` landmark yet | The instructor navbar arrives in Phase 2 | Phase 2 (P2-4) |
| CODE-1-4 | Low | The login path in `api.js` is a constant | It is relative to `data-api-base`, as specified; no change needed | Closed (no action) |
