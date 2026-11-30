<?php
/**
 * Closes <main>, prints the anonymity footer and loads the scripts (all deferred).
 * Uses $rootPath, $pageScripts and asset_version(), set up by header.php.
 */

$rootPath = isset($rootPath) ? (string) $rootPath : '';
$pageScripts = (isset($pageScripts) && is_array($pageScripts)) ? $pageScripts : [];
?>
</main>
<footer class="pc-site-footer mt-4 mt-lg-5">
    <div class="container-xxl py-3">
        <p class="pc-fine mb-0">Anonymous. PulseClass never asks for your name, email or student ID.</p>
    </div>
</footer>
<script src="<?= e($rootPath . 'assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>" defer></script>
<script src="<?= e($rootPath . 'assets/js/api.js' . asset_version('assets/js/api.js')) ?>" defer></script>
<?php foreach ($pageScripts as $script): ?>
<?php if (is_string($script) && preg_match('/^[a-z0-9_-]+\.js$/', $script) === 1): ?>
<script src="<?= e($rootPath . 'assets/js/' . $script . asset_version('assets/js/' . $script)) ?>" defer></script>
<?php else: ?>
<?php error_log('footer.php: skipped an invalid $pageScripts entry'); ?>
<?php endif; ?>
<?php endforeach; ?>
</body>
</html>
