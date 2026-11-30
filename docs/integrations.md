# Integrations and Environment

PulseClass has **no external services**: no third-party APIs, no CDNs at runtime, no email, no LMS. Its only "integrations" are two vendored front-end libraries and the local XAMPP runtime.

## 1. Vendored libraries

| Library | Version | Licence | Location | Used by | Purpose |
| --- | --- | --- | --- | --- | --- |
| Bootstrap | 5.3.x (pin the exact version when downloading) | MIT | `pulseclass/assets/vendor/bootstrap/css/bootstrap.min.css`, `.../js/bootstrap.bundle.min.js` | Every page | Grid, components, toast, modal, collapse, validation styles |
| qrcodejs | Latest release of davidshimjs/qrcodejs | MIT | `pulseclass/assets/vendor/qrcode.min.js` | `live.js` | Render the join-URL QR code in the browser (FR-1.6 AC3, [S]) |
| Atkinson Hyperlegible Next | Latin subset `woff2`, weights 400, 600, 700 | SIL OFL 1.1 | `pulseclass/assets/vendor/fonts/` (+ `OFL.txt`) | `style.css` `@font-face` | UI typeface ([ADR-0009](decisions/0009-atkinson-hyperlegible-typeface.md)). Has `tnum`? *Record here during S0.* |
| Atkinson Hyperlegible Mono | Latin subset `woff2`, weight 600 | SIL OFL 1.1 | `pulseclass/assets/vendor/fonts/` | `style.css` `@font-face` | PIN display and input only |

Rules:
- Download each file **once**, commit it, and never load it from a CDN ([ADR-0007](decisions/0007-vendored-assets-offline.md)).
- No other third-party code: no jQuery, Popper (it ships inside the bundle), icon fonts, or Composer or npm packages. The only other third-party *assets* allowed are the two font families above.
- Record the exact versions here after downloading.
- Whether qrcodejs is allowed is still open ([open-questions.md](open-questions.md) Q2). If it is rejected, drop FR-1.6 AC3 and show only the PIN and URL.

## 2. Runtime environment: XAMPP

| Component | Required | Note |
| --- | --- | --- |
| Apache | 2.4 | Bundled with XAMPP |
| PHP | **8.0+** (8.2 recommended) | **This machine currently has PHP 7.4.2, which is not compliant.** Upgrade XAMPP first (R7). |
| PHP extensions | `pdo_mysql`, `mbstring` | Both are enabled by default in XAMPP. Check with `php -m`. |
| DB | MariaDB 10.4+ or MySQL 8.0+ | XAMPP bundles MariaDB |
| phpMyAdmin | any | Used only to import `schema.sql` and `seed.sql` |

## 3. Setup and LAN demo procedure

1. **Install XAMPP with PHP 8.x.** Check with `C:\xampp\php\php.exe -v`. An older XAMPP bundle with PHP 7.4 does **not** meet the stack constraint. Start Apache and MySQL from the XAMPP Control Panel.
2. **Deploy the project.** Copy `pulseclass/` to `C:\xampp\htdocs\pulseclass\`, or create a directory junction: `mklink /J C:\xampp\htdocs\pulseclass "<repo>\pulseclass"`. Put the Bootstrap 5.3.x dist files and `qrcode.min.js` into `assets/vendor/`. This is a one-time download, and after it no internet is needed.
3. **Create the database.** Open phpMyAdmin (`http://localhost/phpmyadmin`), then Import `sql/schema.sql`, then `sql/seed.sql`.
4. **Configure.** Edit `config.php`: set the DB credentials (XAMPP default: `root` with an empty password), `APP_BASE_PATH = '/pulseclass'`, the timezone and the DB offset. The app sets the offset on each connection with `SET time_zone = '+05:00'`, because XAMPP's MariaDB has no named-timezone tables.
5. **Find the LAN IP.** Run `ipconfig` and note the IPv4 address of the Wi-Fi adapter, for example `192.168.1.20`.
6. **Open the firewall.** Allow "Apache HTTP Server" (`httpd.exe`) through Windows Defender Firewall on **Private** networks, and set the Wi-Fi network profile to Private.
7. **Open the app via the LAN IP, not localhost.** On the instructor laptop, go to `http://192.168.1.20/pulseclass/instructor/login.php` and log in as `demo@pulseclass.test` / `Demo@1234`. The QR code and URL will then contain the reachable address. The live page warns if it was opened via localhost.
8. **Connect the students.** Students join the same Wi-Fi network. If campus Wi-Fi blocks device-to-device traffic (client isolation), turn on Windows **Mobile Hotspot** on the laptop or use a phone hotspot, and use the laptop's IP on that network. For the Windows hotspot this is usually `192.168.137.1`.
9. **Single-machine fallback.** Use several *different* browsers or browser profiles as students. All incognito windows of one browser share one cookie jar, so they count as one student.

## 4. Browser APIs relied on

| API | Where | Fallback |
| --- | --- | --- |
| `fetch`, `Promise`, `async/await` | `api.js` | None needed: every target browser supports them (NFR-6) |
| `localStorage` | `student.js` (UI restore only) | Wrap in `try/catch`. If it is unavailable, skip the restore. The server still holds the truth. |
| `Element.dataset` | All page scripts | n/a |

There is **no `crypto.randomUUID`** and no other secure-context-only API, because the demo runs on plain HTTP over a LAN IP, where those APIs are unavailable. Tokens are generated server-side ([ADR-0002](decisions/0002-server-issued-voter-tokens.md)).
