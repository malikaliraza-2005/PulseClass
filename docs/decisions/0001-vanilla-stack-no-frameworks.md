# ADR-0001: Vanilla stack (HTML, CSS, JS, Bootstrap, PHP, MySQL) with no frameworks

- Status: Accepted
- Date: 2026-11-30
- Related: C-44, C-46; [architecture.md §1–3](../architecture.md)

## Context
This is a Web Lab OEL project. HTML5, CSS3, JavaScript, Bootstrap and PHP are **mandatory**, and each is graded on visible use. The project must run on a student laptop with XAMPP, often without internet access.

## Decision
- **Server:** PHP 8 with no framework and no Composer packages. PDO talks to MariaDB/MySQL.
- **Client:** vanilla ES2017 JavaScript with no modules, bundlers, transpilers or jQuery. Bootstrap 5.3 provides layout and components, and a required custom `style.css` holds the project's own CSS.
- **Mapping:** a Technology Mapping table ([architecture.md §2](../architecture.md#2-technology-mapping-grading-reference)) states which technology owns which concern. The six CSS deliverables (CSS-1 to CSS-6) make sure the custom CSS work is not hidden behind Bootstrap.

## Consequences
- Each of the five technologies can be pointed to in the code at the viva.
- With no build step, the project runs by copying files into `htdocs`.
- Shared behaviour has to be written by hand (`includes/*.php`, `api.js`), so module boundaries are spelled out in [architecture.md §5](../architecture.md#5-module-boundaries).
- **Forbidden:** React, Vue, Laravel, Node or npm builds, jQuery, Tailwind, and any CDN at runtime.

## Alternatives considered
- **A PHP framework (Laravel, Slim):** breaks the "plain PHP" expectation and needs Composer.
- **A JS framework (React, Vue):** not allowed, and it would hide the vanilla JS that is being graded.
- **A Node backend:** PHP is mandatory.
