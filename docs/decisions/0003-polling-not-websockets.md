# ADR-0003: Live updates use `setTimeout` polling, not WebSockets or SSE

- Status: Accepted
- Date: 2026-11-30
- Related: FR-4.3, FR-5.1, NFR-2, NFR-3, NFR-9; review issues C-27, C-42

## Context
The instructor needs updates within a few seconds, and students need the question feed and the "lecture ended" signal. Apache with mod_php on XAMPP cannot hold many long-lived connections, and a WebSocket server would need a non-PHP runtime or extra software.

## Decision
- The instructor polls `get_live_stats` every **2.5 s** (changed from 3 s in Phase 4, D1), and each student polls `get_questions` every **5 s**.
- Polls use **`setTimeout` chaining**: the next poll is scheduled after the current one finishes. `setInterval` is not used, so requests never pile up.
- Polling stops when the lecture has ended. On a network error, the page shows one toast and keeps polling.
- API endpoints call `session_write_close()` early, so polls don't block votes on the session lock.

## Consequences
- With 100 students, the load is about 20 requests per second, which XAMPP handles (NFR-2).
- The worst-case latency is one poll interval plus the request time (NFR-3: 3 s or less on the instructor side, which the 2.5 s interval leaves room for).
- It is simple to build and to explain, and it works through any LAN or hotspot.
- **Deferred:** exponential back-off, `last_change` short-circuiting and pausing in hidden tabs ([C]).

## Alternatives considered
- **WebSockets:** need a separate server process (Ratchet or Node), which falls outside the stack and setup scope.
- **Server-Sent Events:** each open stream holds an Apache worker. 100 students would exhaust XAMPP's default worker limits.
- **Long polling:** the same worker-holding problem, with more complexity.
