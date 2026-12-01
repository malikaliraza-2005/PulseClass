<?php
/**
 * Page head, site header and the opening <main>. The toast container is in footer.php.
 *
 * View variables, set by the page's logic block before this file is included:
 *   $pageTitle   string  bare page name (used as $meta['title'] when that is missing)
 *   $pageScripts array   page JS filenames in assets/js/ (footer.php loads them)
 *   $meta        array   seo_head() keys: title, description, robots, canonical, og, jsonld
 *   $htmlClass   string  class for <html>, for example 'pc-live'
 *   $rootPath    string  relative path from the page to the app root ('' or '../')
 *   $bodyData    array   extra data-* attributes for <body>, e.g. ['lecture-id' => 5]
 *                        (keys must match ^[a-z][a-z0-9-]*$; others are skipped and logged)
 *   $preloadPinFont bool  preload the Atkinson Mono PIN font (pages that show or take a PIN)
 *   $vendorScripts array  library files in assets/vendor/, loaded by footer.php before api.js
 *   $showAnonymityNote bool footer.php shows the anonymity line unless this is false
 *   $headerContainer string container class for the header row (default 'container-xxl')
 *   $instructor  ?array  the logged-in instructor (from require_login()); when set, the
 *                        header shows the instructor navbar with the name and Log out
 *   $showEndLecture bool  the live page: an End lecture button in the navbar opens the
 *                        End modal (includes/end_modal.php), so it costs the map no height
 *                        (design.md §6.3; Phase 6 UI-6-2)
 * All are optional. Requires e() from includes/functions.php (loaded by init.php)
 * and, when $instructor is set, csrf_field() from includes/auth.php.
 */

$pageTitle = isset($pageTitle) ? (string) $pageTitle : '';
$pageScripts = (isset($pageScripts) && is_array($pageScripts)) ? $pageScripts : [];
$meta = (isset($meta) && is_array($meta)) ? $meta : [];
$htmlClass = isset($htmlClass) ? trim((string) $htmlClass) : '';
$rootPath = isset($rootPath) ? (string) $rootPath : '';
$instructor = (isset($instructor) && is_array($instructor)) ? $instructor : null;
$bodyData = (isset($bodyData) && is_array($bodyData)) ? $bodyData : [];
$headerContainer = (isset($headerContainer) && preg_match('/\A[a-z0-9 -]+\z/', (string) $headerContainer) === 1)
    ? (string) $headerContainer : 'container-xxl';
$preloadPinFont = !empty($preloadPinFont);

if (!isset($meta['title']) || trim((string) $meta['title']) === '') {
    $meta['title'] = $pageTitle;
}

require_once __DIR__ . '/seo.php';
?>
<!doctype html>
<html lang="en"<?php if ($htmlClass !== ''): ?> class="<?= e($htmlClass) ?>"<?php endif; ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php seo_head($meta, $rootPath); ?>
<?php if (isset($_SESSION['csrf']) && is_string($_SESSION['csrf'])): ?>
<meta name="csrf-token" content="<?= e($_SESSION['csrf']) ?>">
<?php endif; ?>
<link rel="preload" href="<?= e($rootPath . 'assets/vendor/fonts/atkinson-hyperlegible-next-latin-var.woff2') ?>" as="font" type="font/woff2" crossorigin>
<?php if ($preloadPinFont): ?>
<link rel="preload" href="<?= e($rootPath . 'assets/vendor/fonts/atkinson-hyperlegible-mono-latin-600.woff2') ?>" as="font" type="font/woff2" crossorigin>
<?php endif; ?>
<link rel="stylesheet" href="<?= e($rootPath . 'assets/vendor/bootstrap/css/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= e($rootPath . 'assets/css/style.css' . asset_version('assets/css/style.css')) ?>">
</head>
<body data-api-base="<?= e($rootPath) ?>api/"<?php
foreach ($bodyData as $dataKey => $dataValue) {
    if (is_string($dataKey) && preg_match('/\A[a-z][a-z0-9-]*\z/', $dataKey) === 1 && $dataKey !== 'api-base') {
        echo ' data-', $dataKey, '="', e((string) $dataValue), '"';
    } else {
        error_log('header.php: skipped an invalid $bodyData key');
    }
}
?>>
<a class="visually-hidden-focusable pc-skip-link" href="#main">Skip to main content</a>
<header class="pc-site-header">
<?php if ($instructor !== null): ?>
    <nav class="<?= e($headerContainer) ?> py-2 d-flex flex-wrap align-items-center column-gap-3 row-gap-2" aria-label="Instructor">
        <a class="pc-wordmark" href="<?= e($rootPath . 'instructor/dashboard.php') ?>">PulseClass</a>
        <div class="d-flex flex-wrap align-items-center justify-content-end column-gap-3 row-gap-2 ms-auto">
<?php if (!empty($showEndLecture)): ?>
            <button type="button" class="btn btn-outline-danger" id="pc-end-open" data-bs-toggle="modal" data-bs-target="#pc-end-modal">End lecture</button>
<?php endif; ?>
            <span class="text-body-secondary text-break"><?= e($instructor['name'] ?? '') ?></span>
            <form method="post" action="<?= e($rootPath . 'instructor/logout.php') ?>" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-primary">Log out</button>
            </form>
        </div>
    </nav>
<?php else: ?>
    <div class="<?= e($headerContainer) ?> py-3">
        <span class="pc-wordmark">PulseClass</span>
    </div>
<?php endif; ?>
</header>
<main id="main">
