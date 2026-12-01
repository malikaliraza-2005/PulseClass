<?php
/**
 * XML sitemap (SEO-5). It lists only index.php, the one indexable page, with an absolute
 * URL from APP_PUBLIC_URL. On the LAN APP_PUBLIC_URL is '', so it answers 404 (SEO-0-4).
 * Phase 8 adds the "Sitemap:" line to robots.txt when the app is deployed publicly.
 */
const NO_SESSION = true;   // nothing here needs a session (SEC-7-3)
require __DIR__ . '/includes/init.php';

if (APP_PUBLIC_URL === '') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Robots-Tag: noindex');
    echo "Not found\n";
    exit;
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
echo '  <url><loc>', e(rtrim(APP_PUBLIC_URL, '/') . '/'), '</loc></url>', "\n";
echo '</urlset>', "\n";
