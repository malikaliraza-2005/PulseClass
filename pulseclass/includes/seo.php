<?php
/**
 * SEO head output (SEO-1 to SEO-3, SEO-6 to SEO-8, SEO-10).
 *
 * seo_head() echoes only <head> children. Requires e() (includes/functions.php)
 * and, optionally, the APP_PUBLIC_URL constant (config.php; '' on the LAN).
 *
 * $meta keys: title, description, robots, canonical, og, jsonld.
 *   og: title, description, type, image (path or absolute URL), image_alt,
 *       twitter_card (default summary_large_image).
 */

const SEO_SITE_NAME = 'PulseClass';
const SEO_TITLE_MAX = 60;
const SEO_THEME_COLOR = '#1E4FB5';

/** The public origin plus base path, or '' on the LAN. */
function seo_public_url(): string
{
    return defined('APP_PUBLIC_URL') ? rtrim((string) APP_PUBLIC_URL, '/') : '';
}

function seo_head(array $meta, string $rootPath): void
{
    $public = seo_public_url();

    // Title (SEO-1)
    $pageTitle = trim((string) ($meta['title'] ?? ''));
    $fullTitle = $pageTitle === '' ? SEO_SITE_NAME : $pageTitle . ' | ' . SEO_SITE_NAME;
    if (mb_strlen($fullTitle) > SEO_TITLE_MAX) {
        error_log('seo_head: title exceeds ' . SEO_TITLE_MAX . ' characters (' . mb_strlen($fullTitle) . ')');
    }
    echo '<title>', e($fullTitle), "</title>\n";

    // Description (SEO-2)
    $description = trim((string) ($meta['description'] ?? ''));
    if ($description !== '') {
        echo '<meta name="description" content="', e($description), "\">\n";
    }

    // Robots (SEO-3)
    $robots = trim((string) ($meta['robots'] ?? ''));
    if ($robots === '') {
        $robots = 'noindex,nofollow';
    }
    echo '<meta name="robots" content="', e($robots), "\">\n";

    // Canonical (SEO-6): only on a public deployment
    $canonical = isset($meta['canonical']) ? trim((string) $meta['canonical']) : null;
    if ($public !== '' && $canonical !== null) {
        echo '<link rel="canonical" href="', e($public . '/' . ltrim($canonical, '/')), "\">\n";
    }

    // Open Graph and Twitter (SEO-7)
    if (isset($meta['og']) && is_array($meta['og'])) {
        $og = $meta['og'];
        $ogTitle = trim((string) ($og['title'] ?? '')) !== '' ? (string) $og['title'] : $fullTitle;
        $ogDesc = trim((string) ($og['description'] ?? '')) !== '' ? (string) $og['description'] : $description;
        $ogType = trim((string) ($og['type'] ?? '')) !== '' ? (string) $og['type'] : 'website';

        echo '<meta property="og:title" content="', e($ogTitle), "\">\n";
        if ($ogDesc !== '') {
            echo '<meta property="og:description" content="', e($ogDesc), "\">\n";
        }
        echo '<meta property="og:type" content="', e($ogType), "\">\n";
        echo '<meta property="og:site_name" content="', e(SEO_SITE_NAME), "\">\n";
        echo '<meta property="og:locale" content="en_US">', "\n";

        $hasImage = false;
        $image = trim((string) ($og['image'] ?? ''));
        if ($public !== '' && $image !== '') {
            $imageUrl = preg_match('#^https?://#i', $image) === 1
                ? $image
                : $public . '/' . ltrim($image, '/');
            echo '<meta property="og:image" content="', e($imageUrl), "\">\n";
            // Size and type let platforms lay out the card before fetching it (SEO-3-5)
            $imageFile = dirname(__DIR__) . '/' . ltrim($image, '/');
            $imageInfo = (preg_match('#^https?://#i', $image) !== 1 && is_file($imageFile)) ? @getimagesize($imageFile) : false;
            if (is_array($imageInfo)) {
                echo '<meta property="og:image:width" content="', (int) $imageInfo[0], "\">\n";
                echo '<meta property="og:image:height" content="', (int) $imageInfo[1], "\">\n";
                echo '<meta property="og:image:type" content="', e((string) $imageInfo['mime']), "\">\n";
            }
            $imageAlt = trim((string) ($og['image_alt'] ?? ''));
            if ($imageAlt !== '') {
                echo '<meta property="og:image:alt" content="', e($imageAlt), "\">\n";
            }
            $hasImage = true;
        }
        if ($public !== '' && $canonical !== null) {
            echo '<meta property="og:url" content="', e($public . '/' . ltrim($canonical, '/')), "\">\n";
        }

        $card = trim((string) ($og['twitter_card'] ?? ''));
        if ($card === '') {
            $card = $hasImage ? 'summary_large_image' : 'summary';
        }
        echo '<meta name="twitter:card" content="', e($card), "\">\n";
    }

    // JSON-LD (SEO-8); HEX flags stop "</script>" in data from breaking out
    if (isset($meta['jsonld']) && is_array($meta['jsonld'])) {
        $json = json_encode(
            $meta['jsonld'],
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if ($json !== false) {
            echo '<script type="application/ld+json">', $json, "</script>\n";
        } else {
            error_log('seo_head: jsonld could not be encoded');
        }
    }

    // Favicon and theme colour (SEO-10, D6)
    echo '<link rel="icon" href="', e($rootPath . 'favicon.svg'), "\" type=\"image/svg+xml\">\n";
    echo '<link rel="icon" href="', e($rootPath . 'favicon.ico'), "\" sizes=\"32x32\">\n";
    echo '<meta name="theme-color" content="', SEO_THEME_COLOR, "\">\n";
}
