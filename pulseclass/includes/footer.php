<?php
/**
 * Closes <main>, prints the anonymity footer (unless $showAnonymityNote is false), the single toast container (after the page
 * content, so its close buttons come next in tab order) and loads the scripts (all deferred).
 * Uses $rootPath, $pageScripts and asset_version(), set up by header.php.
 */

$rootPath = isset($rootPath) ? (string) $rootPath : '';
$pageScripts = (isset($pageScripts) && is_array($pageScripts)) ? $pageScripts : [];
// Vendor libraries a page needs (e.g. 'qrcode.min.js'), from assets/vendor/, loaded before the app scripts
$vendorScripts = (isset($vendorScripts) && is_array($vendorScripts)) ? $vendorScripts : [];
// The anonymity promise is for students; instructor pages (which do ask for a name and
// email) set $showAnonymityNote = false (Phase 2, UI-2-4).
$showAnonymityNote = isset($showAnonymityNote) ? (bool) $showAnonymityNote : true;
?>
</main>
<?php if ($showAnonymityNote): ?>
<footer class="pc-site-footer mt-4 mt-lg-5">
    <div class="container-xxl py-3">
        <p class="pc-fine mb-0">Anonymous. PulseClass never asks for your name, email or student ID.</p>
    </div>
</footer>
<?php endif; ?>
<div id="pc-toasts" class="toast-container position-fixed bottom-0 end-0 p-3" aria-live="polite" aria-atomic="false"></div>
<script src="<?= e($rootPath . 'assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>" defer></script>
<?php foreach ($vendorScripts as $script): ?>
<?php if (is_string($script) && preg_match('/\A[a-z0-9_.-]+\.js\z/', $script) === 1 && is_file(dirname(__DIR__) . '/assets/vendor/' . $script)): ?>
<script src="<?= e($rootPath . 'assets/vendor/' . $script) ?>" defer></script>
<?php else: ?>
<?php error_log('footer.php: skipped an invalid $vendorScripts entry'); ?>
<?php endif; ?>
<?php endforeach; ?>
<script src="<?= e($rootPath . 'assets/js/api.js' . asset_version('assets/js/api.js')) ?>" defer></script>
<?php foreach ($pageScripts as $script): ?>
<?php if (is_string($script) && preg_match('/\A[a-z0-9_-]+\.js\z/', $script) === 1): ?>
<script src="<?= e($rootPath . 'assets/js/' . $script . asset_version('assets/js/' . $script)) ?>" defer></script>
<?php else: ?>
<?php error_log('footer.php: skipped an invalid $pageScripts entry'); ?>
<?php endif; ?>
<?php endforeach; ?>
</body>
</html>
