<?php
/**
 * Page head, site header, toast container and the opening <main>.
 *
 * View variables, set by the page's logic block before this file is included:
 *   $pageTitle   string  bare page name (used as $meta['title'] when that is missing)
 *   $pageScripts array   page JS filenames in assets/js/ (footer.php loads them)
 *   $meta        array   seo_head() keys: title, description, robots, canonical, og, jsonld
 *   $htmlClass   string  class for <html>, for example 'pc-live'
 *   $rootPath    string  relative path from the page to the app root ('' or '../')
 * All are optional. Requires e() from includes/functions.php (loaded by init.php).
 */

$pageTitle = isset($pageTitle) ? (string) $pageTitle : '';
$pageScripts = (isset($pageScripts) && is_array($pageScripts)) ? $pageScripts : [];
$meta = (isset($meta) && is_array($meta)) ? $meta : [];
$htmlClass = isset($htmlClass) ? trim((string) $htmlClass) : '';
$rootPath = isset($rootPath) ? (string) $rootPath : '';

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
<link rel="stylesheet" href="<?= e($rootPath . 'assets/vendor/bootstrap/css/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= e($rootPath . 'assets/css/style.css' . asset_version('assets/css/style.css')) ?>">
</head>
<body data-api-base="<?= e($rootPath) ?>api/">
<header class="pc-site-header">
    <div class="container-xxl py-3">
        <span class="pc-wordmark">PulseClass</span>
    </div>
</header>
<div id="pc-toasts" class="toast-container position-fixed p-3 pc-toasts" aria-live="polite" aria-atomic="false"></div>
<main id="main">
