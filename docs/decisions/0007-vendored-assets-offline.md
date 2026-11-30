# ADR-0007: Vendor Bootstrap and qrcodejs locally; no CDNs or external APIs

- Status: Accepted (qrcodejs pending [open-questions.md](../open-questions.md) Q2)
- Date: 2026-11-30
- Related: NFR-7, FR-1.6 AC3, Risk R3; review issues C-26, C-41, C-44

## Context
Lab rooms often have no internet access, or they block student devices from reaching the internet. A CDN failure or an external QR API would break the demo. Students also need a QR code that encodes the laptop's **LAN** URL.

## Decision
- Bootstrap 5.3.x (the CSS and `bootstrap.bundle.min.js`) is copied into `assets/vendor/bootstrap/`.
- qrcodejs (MIT, dependency-free, plain JS) is copied into `assets/vendor/qrcode.min.js`. It renders the QR code in the browser from the join URL built by PHP from `HTTP_HOST`.
- No other third-party code is allowed. Nothing is loaded from the network at runtime.

## Consequences
- The app works fully offline on a LAN or hotspot (NFR-7).
- The exact library versions must be recorded in [integrations.md](../integrations.md).
- If the course rejects qrcodejs, FR-1.6 AC3 is dropped and students join by PIN and URL only. QR is [S], so nothing else depends on it.

## Alternatives considered
- **CDN links:** fail offline.
- **An external QR image API:** fails offline, and it leaks the lecture URL to a third party.
- **A QR generator written in PHP:** heavy, and moves visible JS work to the server.
