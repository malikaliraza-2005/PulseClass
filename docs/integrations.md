# Integrations and Environment

PulseClass has **no external services**: no third-party APIs, no CDNs at runtime, no email, no LMS. Its only "integrations" are two vendored front-end libraries and the local XAMPP runtime.

## 1. Vendored libraries

| Library | Version | Licence | Location | Used by | Purpose |
| --- | --- | --- | --- | --- | --- |
| Bootstrap | **5.3.9** (released 2026-11-11), from the official `bootstrap-5.3.9-dist.zip` | MIT (`bootstrap/LICENSE`) | `pulseclass/assets/vendor/bootstrap/css/bootstrap.min.css` (+ `.map`), `.../js/bootstrap.bundle.min.js` (+ `.map`) | Every page | Grid, components, toast, modal, collapse, validation styles |
| qrcodejs | davidshimjs/qrcodejs **commit `04f46c6`** (2015-11-25, the last commit; the project has no tagged releases) | MIT (`qrcode.LICENSE`) | `pulseclass/assets/vendor/qrcode.min.js` | `live.js` | Render the join-URL QR code in the browser (FR-1.6 AC3, [S]) |
| Atkinson Hyperlegible Next | **Version 2.001**, Google Fonts `v7`. Latin subset, **one variable `woff2`** (`wght` axis 200–800) that covers 400, 600 and 700 | SIL OFL 1.1 (`fonts/OFL-next.txt`) | `pulseclass/assets/vendor/fonts/atkinson-hyperlegible-next-latin-var.woff2` | `style.css` `@font-face` with `font-weight: 200 800` (the file's axis) | UI typeface ([ADR-0009](decisions/0009-atkinson-hyperlegible-typeface.md)). **Has `tnum`: yes** (see below). |
| Atkinson Hyperlegible Mono | **Version 2.001**, Google Fonts `v8`. Latin subset, static weight 600 | SIL OFL 1.1 (`fonts/OFL-mono.txt`) | `pulseclass/assets/vendor/fonts/atkinson-hyperlegible-mono-latin-600.woff2` | `style.css` `@font-face` | PIN display and input only |

Downloaded 2026-12-01 (P0-5). SHA-256 of the files the app loads:

| File | SHA-256 |
| --- | --- |
| `bootstrap/css/bootstrap.min.css` | `9caac977a0af0c2229abd397eee3345899c4020da2a1a0b711c1cc543fe3719d` |
| `bootstrap/js/bootstrap.bundle.min.js` | `4ad2ad30a7df1fa0a615c4cfeb1aeffbe92019a8dff0262c99464acbd56dca5c` |
| `qrcode.min.js` | `c541ef06327885a8415bca8df6071e14189b4855336def4f36db54bde8484f36` |
| `fonts/atkinson-hyperlegible-next-latin-var.woff2` | `18b2a1a39a2fa298b0ba5390aca68462669826c90925656f1c1f6796e0e1bbaf` |
| `fonts/atkinson-hyperlegible-mono-latin-600.woff2` | `a52c1396b3cc1b7c7e52dcb39ed9ed2aeb1b7b0ff3572bca076e441aa7d906f6` |

The Bootstrap `.map` files are kept so the browser's developer tools don't log source-map warnings. The app never requests them.

**Font check (P0-6),** done with fontTools on the vendored files:
- **Next:** its GSUB features are `ccmp`, `frac`, `locl`, `pnum` and `tnum`. The default digits are **proportional** (widths 407–648 units). With `tnum` on, all ten digits are 632 units. So `font-variant-numeric: tabular-nums` works, and it must be set explicitly.
- **Mono:** its digits are fixed-width by default (632 units).
- **Missing glyphs:** neither font has "✓" (U+2713) or "▲" (U+25B2). Both fall back to the system font ([open-questions.md](open-questions.md) Q8). Both have "…" and "—".

Rules:
- Download each file **once**, commit it, and never load it from a CDN ([ADR-0007](decisions/0007-vendored-assets-offline.md)).
- No other third-party code: no jQuery, Popper (it ships inside the bundle), icon fonts, or Composer or npm packages. The only other third-party *assets* allowed are the two font families above.
- Record the exact version and SHA-256 here whenever a file is replaced.
- qrcodejs is allowed ([open-questions.md](open-questions.md) Q2, resolved).

## 2. Runtime environment: XAMPP

| Component | Required | Note |
| --- | --- | --- |
| Apache | 2.4 | Bundled with XAMPP |
| PHP | **8.1+** (8.2 recommended). The code uses the `never` return type. | This machine runs **PHP 8.2.12** (XAMPP 8.2.12, Q1 resolved). |
| PHP extensions | `pdo_mysql`, `mbstring` | Both are enabled by default in XAMPP. Check with `php -m`. |
| DB | MariaDB 10.4+ or MySQL 8.0+ | XAMPP bundles MariaDB |
| phpMyAdmin | any | Used only to import `schema.sql` and `seed.sql` |

## 3. Setup and LAN demo procedure

1. **Install XAMPP with PHP 8.x.** Check with `C:\xampp\php\php.exe -v`. An older XAMPP bundle with PHP 7.4 does **not** meet the stack constraint. Start Apache and MySQL from the XAMPP Control Panel.
2. **Enable compression.** In `C:\xampp\apache\conf\httpd.conf`, uncomment `LoadModule deflate_module modules/mod_deflate.so`, then restart Apache (SEO-9). `mod_headers` is already on.
   **Hide the server version and turn off TRACE** (SEC-1-2, SEC-1-3; Phase 7 D4). In `C:\xampp\apache\conf\extra\httpd-default.conf` set `ServerTokens Prod` and `ServerSignature Off`, and add `TraceEnable Off`. Check with `C:\xampp\apache\bin\httpd.exe -t`, then restart Apache. Expected: the `Server` header reads just `Apache`, and a `TRACE` request gets 405.
   **Keep XAMPP's own pages on this machine** (SEC-7-1). At the end of `C:\xampp\apache\conf\extra\httpd-xampp.conf` add two `<LocationMatch>` blocks with `Require local`: one for `^/(dashboard|img|xampp|webalizer)(/|$)` and one for `^/(index\.php|applications\.html|bitnami\.css)?$`. `/pulseclass/` is not affected, and phpMyAdmin is already local-only. Check with `httpd.exe -t`, restart Apache, then from a phone `http://<address>/dashboard/` should give 403.
3. **Deploy the project.** Copy `pulseclass/` to `C:\xampp\htdocs\pulseclass\`, or create a directory junction: `mklink /J C:\xampp\htdocs\pulseclass "<repo>\pulseclass"`. The vendor files are already committed in `assets/vendor/` (§1), so no internet is needed.
4. **Create the database.** Open phpMyAdmin (`http://localhost/phpmyadmin`), then Import `sql/schema.sql`, then `sql/seed.sql`.
5. **Configure.** Edit `config.php`: set the DB credentials (XAMPP default: `root` with an empty password), `APP_BASE_PATH = '/pulseclass'`, the timezone and the DB offset. The app sets the offset on each connection with `SET time_zone = '+05:00'`, because XAMPP's MariaDB has no named-timezone tables.
6. **Find the LAN IP.** Run `ipconfig` and note the IPv4 address of the Wi-Fi adapter, for example `192.168.1.20`.
7. **Open the firewall.** Allow "Apache HTTP Server" (`httpd.exe`) through Windows Defender Firewall on **Private** networks, and set the Wi-Fi network profile to Private.
8. **Open the app via the LAN IP, not localhost.** On the instructor laptop, go to `http://192.168.1.20/pulseclass/instructor/login.php` and log in as `demo@pulseclass.test` / `Demo@1234`. The QR code and URL will then contain the reachable address. The live page warns if it was opened via localhost.
9. **Connect the students.** Students join the same Wi-Fi network. If campus Wi-Fi blocks device-to-device traffic (client isolation), turn on Windows **Mobile Hotspot** on the laptop or use a phone hotspot, and use the laptop's IP on that network. For the Windows hotspot this is usually `192.168.137.1`.
10. **Single-machine fallback.** Use several *different* browsers or browser profiles as students. All incognito windows of one browser share one cookie jar, so they count as one student.

## 4. Browser APIs relied on

| API | Where | Fallback |
| --- | --- | --- |
| `fetch`, `Promise`, `async/await` | `api.js` | None needed: every target browser supports them (NFR-6) |
| `localStorage` | Not used (Phase 4 D2, Phase 5 D1: votes and upvotes are restored by the server) | If a later feature uses it, wrap it in `try/catch`; it is only ever a UI hint. |
| `Element.dataset` | All page scripts | n/a |

There is **no `crypto.randomUUID`** and no other secure-context-only API, because the demo runs on plain HTTP over a LAN IP, where those APIs are unavailable. Tokens are generated server-side ([ADR-0002](decisions/0002-server-issued-voter-tokens.md)).
