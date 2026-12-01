<?php
/**
 * Domain helpers: escaping, JSON input/output, request reading (post_string, clean_text,
 * normalize_email, is_post, request_host), redirects, asset versioning, PIN generation,
 * the join URL and the duplicate-key test. Database queries live in lectures.php and auth.php.
 *
 * No $_SESSION access here, and nothing is echoed outside the JSON helpers and redirect()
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

/** The largest JSON request body accepted (SEC-4-3). */
const JSON_BODY_MAX_BYTES = 8192;

/**
 * Decode the request body as a JSON object and return it as an array.
 * Anything other than a JSON object (empty body, invalid JSON, a list,
 * a scalar or null) ends the request with 400 INVALID_INPUT.
 */
function read_json_body(): array
{
    // SEC-4-1: only real JSON requests. A cross-site <form> can send text/plain or
    // form-encoded bodies without a CORS preflight, but never application/json.
    $type = strtolower(trim(explode(';', (string) ($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
    if ($type !== 'application/json') {
        json_error(400, 'INVALID_INPUT', 'The request body must be sent as application/json.');
    }

    // SEC-4-3: every request body in this API is a few hundred bytes.
    $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($length > JSON_BODY_MAX_BYTES) {
        json_error(400, 'INVALID_INPUT', 'The request body is too large.');
    }
    $raw = file_get_contents('php://input', false, null, 0, JSON_BODY_MAX_BYTES + 1);
    if ($raw !== false && strlen($raw) > JSON_BODY_MAX_BYTES) {
        json_error(400, 'INVALID_INPUT', 'The request body is too large.');
    }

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
 * Whether cleaned text can be read (SEC-5-1). It must have at least one visible character
 * (not a space, control, format character, combining mark, Hangul filler or the blank
 * Braille pattern U+2800, SEC-5-5), no control
 * characters other than tab and line breaks, and no bidi embedding, override or isolate
 * controls (U+202A to U+202E, U+2066 to U+2069), which can reverse what is shown. The text
 * is still stored raw (ADR-0006); this only decides whether it is accepted.
 */
function is_readable_text(string $text): bool
{
    if (preg_match('/[^\p{C}\p{Z}\p{M}\s\x{3164}\x{115F}\x{1160}\x{FFA0}\x{2800}]/u', $text) !== 1) {
        return false;
    }
    return preg_match('/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}-\x{009F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', $text) !== 1;
}

/**
 * An email as it is stored and looked up (SEC-5): cleaned and lowercased.
 */
function normalize_email(string $value): string
{
    return mb_strtolower(clean_text($value), 'UTF-8');
}

/** The PIN alphabet: no 0, O, 1, I or L (FR-1.5 AC1). 31 characters. */
const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
const CODE_LENGTH = 6;

/**
 * A new lecture code: 6 characters from CODE_ALPHABET, each from random_int (FR-1.5 AC1).
 * Uniqueness is the database's job (UNIQUE lecture_code); create.php retries on 23000.
 */
function generate_code(): string
{
    $code = '';
    $last = strlen(CODE_ALPHABET) - 1;
    for ($i = 0; $i < CODE_LENGTH; $i++) {
        $code .= CODE_ALPHABET[random_int(0, $last)];
    }
    return $code;
}

/**
 * The Host header if it is a plain host name, IPv4 or [IPv6] address with an optional
 * port; otherwise 'localhost'. The header comes from the client, so it is checked.
 */
function request_host(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (is_string($host) && preg_match('/\A(?:[A-Za-z0-9.-]+|\[[0-9A-Fa-f:.]+\])(?::[0-9]{1,5})?\z/', $host) === 1) {
        return $host;
    }
    return 'localhost';
}

/**
 * True when the page was opened through a name or address that only this computer can
 * reach (FR-1.6 AC4): localhost and *.localhost, any 127.x / ::1 loopback address
 * (also IPv4-mapped), and the unspecified 0.0.0.0 / ::. A join URL built from such a
 * host cannot work on a phone (SEC-3-1).
 */
function is_localhost_request(): bool
{
    if (defined('APP_PUBLIC_URL') && APP_PUBLIC_URL !== '') {
        return false;
    }
    $host = strtolower(request_host());
    if (str_starts_with($host, '[')) {
        $host = substr($host, 1, (int) strpos($host, ']') - 1);     // [ipv6]:port -> ipv6
    } else {
        $host = preg_replace('/:[0-9]+\z/', '', $host) ?? '';        // name:port -> name
    }
    $host = rtrim($host, '.');

    if ($host === 'localhost' || str_ends_with($host, '.localhost')) {
        return true;
    }
    if (filter_var($host, FILTER_VALIDATE_IP) === false) {
        return false;                                                // a LAN or public name
    }
    if (str_starts_with($host, '::ffff:')) {
        $host = substr($host, 7);                                    // IPv4-mapped IPv6
    }
    $packed = @inet_pton($host);
    if ($packed === false) {
        return false;
    }
    if (strlen($packed) === 4) {
        return $packed[0] === "\x7f" || $packed === "\0\0\0\0";      // 127.0.0.0/8, 0.0.0.0
    }
    return $packed === inet_pton('::1') || $packed === inet_pton('::');
}

/**
 * The student join URL for a code (FR-1.6 AC2; Phase 3 D2): built from APP_PUBLIC_URL
 * when it is set, otherwise from the Host the instructor used, so it is the address
 * phones on the same network can reach.
 */
function join_url(string $code): string
{
    $base = (defined('APP_PUBLIC_URL') && APP_PUBLIC_URL !== '')
        ? rtrim((string) APP_PUBLIC_URL, '/')
        : 'http://' . request_host() . APP_BASE_PATH;

    return $base . '/join.php?code=' . rawurlencode($code);
}

/**
 * True when a PDOException is a duplicate-key error (MySQL/MariaDB errno 1062).
 * SQLSTATE 23000 alone also covers foreign-key and NOT NULL failures (SEC-3-2).
 */
function is_duplicate_key(PDOException $ex): bool
{
    return $ex->getCode() === '23000' && (int) ($ex->errorInfo[1] ?? 0) === 1062;
}

/**
 * The three vote levels and their weights (requirements.md FR-3.1, the single source).
 * Keys are the stored understanding_level values.
 */
const VOTE_LEVELS = ['understood' => 100, 'confused' => 50, 'lost' => 0];

/**
 * A topic's score from its vote counts (requirements.md §3.1; ADR-0005):
 * null when there are no votes, otherwise round((100U + 50C + 0L) / N), halves up.
 */
function compute_score(int $understood, int $confused, int $lost): ?int
{
    $total = $understood + $confused + $lost;
    if ($total === 0) {
        return null;
    }
    $points = VOTE_LEVELS['understood'] * $understood
        + VOTE_LEVELS['confused'] * $confused
        + VOTE_LEVELS['lost'] * $lost;
    return (int) round($points / $total);
}

/**
 * The overall comprehension score of a lecture (requirements.md §3.3; FR-6.3 AC2):
 * vote-weighted across all topics, so it is compute_score() of the summed counts, never the
 * mean of the topic scores. null when nobody voted. $topics are topic_stats() rows.
 */
function overall_score(array $topics): ?int
{
    $sum = ['understood' => 0, 'confused' => 0, 'lost' => 0];
    foreach ($topics as $topic) {
        foreach ($sum as $level => $count) {
            $sum[$level] = $count + (int) $topic['breakdown'][$level];
        }
    }
    return compute_score($sum['understood'], $sum['confused'], $sum['lost']);
}

/**
 * "Re-teach first" (FR-6.3 AC3): topics with at least one vote, lowest score first, then
 * more lost votes, then entry order (topic_id); at most $limit. $topics are topic_stats() rows.
 */
function reteach_topics(array $topics, int $limit = 2): array
{
    $voted = array_values(array_filter($topics, static fn(array $t): bool => $t['total_votes'] > 0));
    usort($voted, static fn(array $a, array $b): int =>
        [$a['score'], -$a['breakdown']['lost'], $a['topic_id']] <=> [$b['score'], -$b['breakdown']['lost'], $b['topic_id']]);
    return array_slice($voted, 0, $limit);
}

/**
 * The band for a rounded score (requirements.md §3.2): good 80–100, watch 60–79,
 * attention 0–59, none for null (no votes).
 */
function band_for(?int $score): string
{
    if ($score === null) {
        return 'none';
    }
    if ($score >= 80) {
        return 'good';
    }
    if ($score >= 60) {
        return 'watch';
    }
    return 'attention';
}

/**
 * A positive integer ID from decoded JSON or a query string: an int, or a string of
 * digits only. Anything else (0, negatives, floats, "12abc", arrays, null) gives 0.
 */
function positive_int(mixed $value): int
{
    if (is_int($value)) {
        return $value > 0 ? $value : 0;
    }
    if (is_string($value) && preg_match('/\A[1-9][0-9]{0,9}\z/', $value) === 1) {
        return (int) $value;
    }
    return 0;
}
