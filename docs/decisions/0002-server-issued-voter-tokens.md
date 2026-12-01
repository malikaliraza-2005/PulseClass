# ADR-0002: Voter tokens are issued by the server and kept in the PHP session

- Status: Accepted
- Date: 2026-11-30
- Related: FR-2.2, SEC-7; review issues C-8, C-14, C-15, C-22

## Context
PRD v1.0 had the browser generate a 64-character token, keep it in `localStorage` and send it with every request. That allowed:
- unlimited ballot stuffing (a script can send any token it likes);
- token theft or forgery;
- failure of `crypto.randomUUID` on plain HTTP over a LAN IP, which is not a secure context.

It also contradicted the claim that it "prevents vote manipulation".

## Decision
- `join.php` issues one token per lecture per browser session: `$_SESSION['voter_tokens'][$lectureId] ??= bin2hex(random_bytes(32))`.
- The token lives **only** in the PHP session and in DB rows. It is never sent to, accepted from or displayed to the client.
- Student endpoints read the token from the session. If there is no token, they return 403 `NOT_JOINED`.
- `localStorage` is only a UI hint, used to restore which buttons were selected.
  - *Update 2026-12-01:* not used after all. Pressed votes (Phase 4 D2) and upvoted questions (Phase 5 D1) are restored by the server from the voter's own rows; the token still never leaves the server.

## Consequences
- A script cannot choose or forge tokens. Each new token needs a fresh cookie jar, which raises the cost of ballot stuffing.
- It is still possible to vote from several browsers or devices. This is stated honestly (Risk R1), and "Voters: N" helps the instructor spot it.
- PHP session lifetime matters: `gc_maxlifetime` is set to 4 h (SEC-4), and `session_write_close()` releases the session lock early (NFR-9).
- All incognito windows of one browser share one cookie jar, so they count as one student.

## Alternatives considered
- **Client-generated token (v1.0):** forgeable and needs a secure context.
- **IP-based identity:** breaks the anonymity promise, and NAT or a hotspot makes it inaccurate.
- **Student accounts:** contradicts the core goal of zero-registration feedback.
