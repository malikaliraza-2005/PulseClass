<?php
/**
 * Pure helpers: output escaping, JSON input/output and asset versioning.
 *
 * No $_SESSION access here, and nothing is echoed outside the JSON helpers
 * (architecture.md §5). Error codes come only from api.md §1.1.
 */

/**
 * Escape a value for HTML output (text and attribute context).
 * Null becomes an empty string without a deprecation notice.
 */
function e($s): string
{
    return htmlspecialchars((string) ($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Send a JSON envelope with the given HTTP status and stop.
 * Internal to json_ok() and json_error().
 */
function json_send(int $http, array $envelope): never
{
    $body = json_encode(
        $envelope,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );

    if ($body === false) {
        // Only reachable for unencodable data (e.g. INF/NAN or excessive depth).
        $http = 500;
        $body = '{"status":"error","code":"SERVER_ERROR","message":"Something went wrong. Please try again."}';
    }

    // Discard anything buffered (stray echo, whitespace, a BOM) so nothing
    // can precede the JSON envelope.
    discard_output();

    if (!headers_sent()) {
        http_response_code($http);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Robots-Tag: noindex');
    }

    echo $body;
    exit;
}

/**
 * Success envelope: {"status":"success","data":{...}}.
 * An empty array is sent as {} so `data` is always a JSON object.
 */
function json_ok(array $data): never
{
    json_send(200, [
        'status' => 'success',
        'data'   => $data === [] ? new stdClass() : $data,
    ]);
}

/**
 * Error envelope: {"status":"error","code":"<CODE>","message":"..."}.
 */
function json_error(int $http, string $code, string $message): never
{
    json_send($http, [
        'status'  => 'error',
        'code'    => $code,
        'message' => $message,
    ]);
}

/**
 * Decode the request body as a JSON object and return it as an array.
 * Anything other than a JSON object (empty body, invalid JSON, a list,
 * a scalar or null) ends the request with 400 INVALID_INPUT.
 */
function read_json_body(): array
{
    $raw = file_get_contents('php://input');

    if ($raw === false || trim($raw) === '') {
        json_error(400, 'INVALID_INPUT', 'The request body is empty.');
    }

    // Decode once as objects to tell {} apart from [], then once as arrays for use.
    $decoded = json_decode($raw, false, 64);
    if (json_last_error() !== JSON_ERROR_NONE || !($decoded instanceof stdClass)) {
        json_error(400, 'INVALID_INPUT', 'The request body must be a JSON object.');
    }

    $data = json_decode($raw, true, 64);
    return is_array($data) ? $data : [];
}

/**
 * Stop with 405 METHOD_NOT_ALLOWED (and an Allow header) unless the
 * request uses the given HTTP method.
 */
function require_method(string $method): void
{
    $method = strtoupper($method);
    $actual = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));

    if ($actual !== $method) {
        if (!headers_sent()) {
            header('Allow: ' . $method);
        }
        json_error(405, 'METHOD_NOT_ALLOWED', 'This endpoint only accepts ' . $method . ' requests.');
    }
}

/**
 * Cache-busting query string for an app asset, from its modification time
 * (SEO-9: assets are cached for a year, so a changed file needs a new URL).
 * $relPath is relative to the app root, for example 'assets/css/style.css'.
 * Returns '' if the file does not exist.
 */
function asset_version(string $relPath): string
{
    $file = dirname(__DIR__) . '/' . ltrim($relPath, '/');

    return is_file($file) ? '?v=' . filemtime($file) : '';
}

/**
 * Pages only: send a 302 to $location and stop (Post/Redirect/Get).
 * $location is a relative URL such as 'dashboard.php' or 'login.php?registered=1',
 * or an absolute path built from APP_BASE_PATH.
 */
function redirect(string $location): never
{
    // Drop any buffered output: a redirect has no body.
    discard_output();
    header('Location: ' . $location, true, 302);
    exit;
}

/**
 * Throw away everything buffered so far (all output-buffer levels).
 */
function discard_output(): void
{
    while (ob_get_level() > 0) {
        if (!@ob_end_clean()) {
            break;
        }
    }
}

/**
 * True when the request is a POST.
 */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * A POST field as a string. A missing field, or one sent as an array
 * (name[]=x), gives ''. The value is not trimmed.
 */
function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

/**
 * User text as it is stored (ADR-0006: raw, trimmed). Invalid UTF-8 gives ''
 * (MariaDB would otherwise store it as '?' without an error). Unicode spaces,
 * including no-break, ideographic and zero-width spaces and the BOM, are trimmed
 * from both ends, so a "blank" value is caught by the empty check.
 */
function clean_text(string $value): string
{
    if (!mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    $trimmed = preg_replace('/^[\s\p{Z}\x{200B}-\x{200D}\x{2060}\x{FEFF}]+|[\s\p{Z}\x{200B}-\x{200D}\x{2060}\x{FEFF}]+$/u', '', $value);
    return is_string($trimmed) ? $trimmed : '';
}

/**
 * An email as it is stored and looked up (SEC-5): cleaned and lowercased.
 */
function normalize_email(string $value): string
{
    return mb_strtolower(clean_text($value), 'UTF-8');
}
