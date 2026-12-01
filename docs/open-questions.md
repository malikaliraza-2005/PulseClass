# Open Questions

These decisions belong to the **project owner**. Until each one is answered, implementation uses the stated default. When a question is answered, move it to "Resolved" with the date, and update the affected docs or ADR.

| # | Question | Default until answered | Blocks | Affects |
| --- | --- | --- | --- | --- |
| Q8 | **Glyphs missing from the font.** Atkinson Hyperlegible Next and Mono have no "✓" (U+2713) or "▲" (U+25B2). The vote "✓ " prefix and the upvote "▲" would render in the device's system font. Accept that, or draw both marks as small inline SVGs? | Accept the system-font fallback. It renders on every target browser. Re-check in the Phase 4 UI review (P4-9). | Phase 4 (P4-4), Phase 5b | [design.md §7.1](design.md), [integrations.md §1](integrations.md#1-vendored-libraries) |
| Q10 | **More than 50 open questions (SEC-5-2).** The open list shows the 50 most upvoted, oldest first (FR-4.3 AC2), on the student feed and the live queue. Once 50 are open, a newer question with no upvotes is not shown anywhere until others are answered or hidden. Many scripted joins (risk R1) could do this on purpose. | Accept: a real class rarely has 50 open questions, and **Hide** (5c) clears flooded items, which brings newer ones into view. | Gate 5 | [requirements.md FR-4.3](requirements.md), [database.md §6.7](database.md) |
| Q11 | **Emoji count twice in the browser (QA-5-1).** The textarea's `maxlength="200"` (FR-4.1 AC1) and the counter count UTF-16 units, so each emoji uses 2 of the 200; the server counts characters and would accept more. | Keep `maxlength` as the spec says: the browser is the stricter check and never sends what the server would reject. A question with many emoji is a little shorter. | Gate 5 | [requirements.md FR-4.1](requirements.md) |
| Q9 | **API request timeout.** `apiRequest()` had no timeout, so one hung request would stall the 3 s and 5 s polls (CODE-1-9). How long should a request wait? | 10 s, then reject with code `NETWORK` (the poll shows its one toast and carries on) | Phase 4 polling | [api.md §4](api.md#4-front-end-client-contract-assetsjsapijs) |

## Resolved

| # | Decision | Date | Notes |
| --- | --- | --- | --- |
| Q1 | **Upgraded to XAMPP 8.2.12** (PHP 8.2.12, MariaDB 10.4.32) at `C:\xampp`. The old 7.4.2 install is kept at `C:\xampp-old` as a backup. | 2026-12-01 | Checked over HTTP: `pdo_mysql` and `mbstring` are loaded, and PDO connects as `root`. Closes P0-1. |
| Q2 | **QR library allowed.** One vendored, MIT-licensed plain-JS file (`qrcode.min.js`); the QR code stays [S]. | 2026-12-01 | Default accepted by the owner. Vendored in P0-5. |
| Q3 | **Timezone: Asia/Karachi** (UTC+05:00). `APP_TIMEZONE = 'Asia/Karachi'`, `DB_TIME_ZONE = '+05:00'`. | 2026-12-01 | Default accepted by the owner. |
| Q4 | **Instructor registration is open** to anyone on the LAN (A4). No registration code. | 2026-12-01 | Default accepted by the owner. Revisit only for public deployment (P8-4). |
| Q5 | **Self-upvotes are allowed.** Blocking them stays [C] and is not built. | 2026-12-01 | Default accepted by the owner. |
| Q6 | **Scope: all [M] and [S] items; [C] only if time allows.** | 2026-12-01 | Default accepted by the owner. Team size and deadline were not given; if either is tight, the owner says so and [S] items are cut first. |
| Q7 | **Public deployment serves the app at the domain root** (`APP_BASE_PATH = ''`), so `robots.txt` is the host root file. The LAN keeps `/pulseclass`. | 2026-12-01 | Default accepted by the owner. Resolves SEO-0-1. |
