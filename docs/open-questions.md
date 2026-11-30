# Open Questions

These decisions belong to the **project owner**. Until each one is answered, implementation uses the stated default. When a question is answered, move it to "Resolved" with the date, and update the affected docs or ADR.

| # | Question | Default until answered | Blocks | Affects |
| --- | --- | --- | --- | --- |
| Q2 | **QR library.** Does the course allow one vendored, MIT-licensed plain-JS file (`qrcode.min.js`)? | Allowed; QR is [S] | S2 | FR-1.6 AC3, [ADR-0007](decisions/0007-vendored-assets-offline.md) |
| Q3 | **Timezone.** Is Asia/Karachi (UTC+05:00) correct? | Asia/Karachi | S0 (`config.php`) | A7, [architecture.md §7.4](architecture.md#74-configuration) |
| Q4 | **Instructor registration.** Keep it open to anyone on the LAN, or require a registration code from `config.php`? | Open (A4) | S1 | FR-1.1 |
| Q5 | **Self-upvotes.** Should students be blocked from upvoting their own questions? | Allowed; blocking is [C] | S6 | FR-4.4 |
| Q6 | **Team size and deadline.** These decide where to stop among the [M], [S] and [C] items. | All [M] and [S] items; [C] only if time allows | Planning | [implementation-plan.md](implementation-plan.md) |
| Q7 | **Public deployment path.** Crawlers only read `robots.txt` at the host root, so SEO-4 does nothing while the app lives under `/pulseclass/`. On a public deployment, serve the app at the domain root, or keep the subpath and place `robots.txt` at the host root by hand? | Domain root (`APP_BASE_PATH = ''`) for public deployment; the LAN keeps `/pulseclass` | Public deployment only (Phase 7) | SEO-4, [reviews/seo-phase-0.md](reviews/seo-phase-0.md) SEO-0-1 |

## Resolved

| # | Decision | Date | Notes |
| --- | --- | --- | --- |
| Q1 | **Upgraded to XAMPP 8.2.12** (PHP 8.2.12, MariaDB 10.4.32) at `C:\xampp`. The old 7.4.2 install is kept at `C:\xampp-old` as a backup. | 2026-12-01 | Checked over HTTP: `pdo_mysql` and `mbstring` are loaded, and PDO connects as `root`. Closes P0-1. |
