# Open Questions

These decisions belong to the **project owner**. Until each one is answered, implementation uses the stated default. When a question is answered, move it to "Resolved" with the date, and update the affected docs or ADR.

| # | Question | Default until answered | Blocks | Affects |
| --- | --- | --- | --- | --- |
| Q1 | **PHP version.** XAMPP on this machine has PHP **7.4.2**, but the stack requires PHP 8. Upgrade XAMPP (recommended), or get the course to accept 7.4? | Upgrade to a PHP 8.2 XAMPP | **All slices (P0)** | [integrations.md §2](integrations.md#2-runtime-environment-xampp), R7 |
| Q2 | **QR library.** Does the course allow one vendored, MIT-licensed plain-JS file (`qrcode.min.js`)? | Allowed; QR is [S] | S2 | FR-1.6 AC3, [ADR-0007](decisions/0007-vendored-assets-offline.md) |
| Q3 | **Timezone.** Is Asia/Karachi (UTC+05:00) correct? | Asia/Karachi | S0 (`config.php`) | A7, [architecture.md §7.4](architecture.md#74-configuration) |
| Q4 | **Instructor registration.** Keep it open to anyone on the LAN, or require a registration code from `config.php`? | Open (A4) | S1 | FR-1.1 |
| Q5 | **Self-upvotes.** Should students be blocked from upvoting their own questions? | Allowed; blocking is [C] | S6 | FR-4.4 |
| Q6 | **Team size and deadline.** These decide where to stop among the [M], [S] and [C] items. | All [M] and [S] items; [C] only if time allows | Planning | [implementation-plan.md](implementation-plan.md) |

## Resolved

_None yet._
