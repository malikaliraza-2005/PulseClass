<?php
/**
 * Auth and guards (architecture.md §5, §7.1; SEC-3, SEC-4, SEC-5).
 *
 * Guards terminate the request: pages get a redirect or a minimal 403 page,
 * API files (IS_API) get a JSON error. The only $_SESSION keys used here are
 * instructor_id and csrf (database.md §4).
 *
 * Student API guards: require_joined() and require_active_lecture().
 */

/**
 * The logged-in instructor as ['id' => int, 'name' => string, 'email' => string],
 * or null when nobody is logged in. Looked up once per request. If the session
 * points at an instructor row that no longer exists, the login is dropped.
 */
function current_instructor(): ?array
{
    static $loaded = false;
    static $instructor = null;

    if ($loaded) {
        return $instructor;
    }
    $loaded = true;

    $id = $_SESSION['instructor_id'] ?? null;
    if (!is_int($id) || $id < 1) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, email FROM instructors WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if ($row === false) {
        unset($_SESSION['instructor_id'], $_SESSION['csrf']);
        return null;
    }

    $instructor = [
        'id'    => (int) $row['id'],
        'name'  => (string) $row['name'],
        'email' => (string) $row['email'],
    ];
    return $instructor;
}

/**
 * Login and register only (Phase 2 D3): a logged-in instructor goes to the dashboard.
 */
function redirect_if_logged_in(): void
{
    if (current_instructor() !== null) {
        redirect('dashboard.php');
    }
}

/**
 * Guard for every instructor page and endpoint. Returns the logged-in
 * instructor. Logged out: a page redirects to login.php, an API file
 * ends with 401 UNAUTHENTICATED (FR-1.2 AC4).
 */
function require_login(): array
{
    $instructor = current_instructor();
    if ($instructor !== null) {
        return $instructor;
    }

    if (defined('IS_API')) {
        json_error(401, 'UNAUTHENTICATED', 'Please log in again.');
    }
    redirect(APP_BASE_PATH . '/instructor/login.php');
}

/**
 * Log an instructor in (FR-1.2 AC1): a new session ID against session
 * fixation (SEC-4), then the instructor ID and a fresh CSRF token (SEC-3).
 */
function login_instructor(int $instructorId): void
{
    session_regenerate_id(true);
    $_SESSION['instructor_id'] = $instructorId;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/**
 * Log out (FR-1.2 AC3): clear and destroy the session and expire its cookie
 * with the same parameters it was set with.
 */
function logout_instructor(): void
{
    $_SESSION = [];
    session_unset();

    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'],
    ]);

    session_destroy();
}

/**
 * The hidden CSRF input for a POST form (SEC-3). Empty when there is no token
 * (logged out); csrf_check() then rejects the form.
 */
function csrf_field(): string
{
    $token = $_SESSION['csrf'] ?? '';
    if (!is_string($token) || $token === '') {
        return '';
    }
    return '<input type="hidden" name="csrf" value="' . e($token) . '">';
}

/**
 * Check the CSRF token of a state-changing request with hash_equals (SEC-3).
 * The token comes from the `csrf` form field, or from the X-CSRF-Token header
 * (fetch). On failure: a 403 page, or 403 CSRF_INVALID for API files.
 */
function csrf_check(): void
{
    $expected = $_SESSION['csrf'] ?? '';
    $given = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (is_string($expected) && $expected !== '' && is_string($given) && hash_equals($expected, $given)) {
        return;
    }

    if (defined('IS_API')) {
        json_error(403, 'CSRF_INVALID', 'Your page expired. Reload and try again.');
    }
    forbidden_page('Page expired', 'Your page expired. Reload and try again.');
}

/**
 * A minimal error page (403 or 404) with the normal header and footer, then stop.
 * Used for a failed CSRF check, a non-owner and a missing lecture.
 * $rootPath defaults to an instructor/ page. Always noindex,nofollow (SEO-0-3).
 */
function error_page(int $status, string $heading, string $message, string $rootPath = '../'): never
{
    discard_output();
    ob_start();
    http_response_code($status);

    $pageTitle = $heading;
    $meta = ['title' => $heading, 'robots' => 'noindex,nofollow'];
    $instructor = current_instructor();
    $pageScripts = [];
    $showAnonymityNote = false;

    require __DIR__ . '/header.php';
    ?>
<div class="container-xxl py-4">
    <div class="pc-width-form">
        <h1 class="mb-3"><?= e($heading) ?></h1>
        <div class="alert alert-danger" role="alert"><?= e($message) ?></div>
        <p class="mb-0"><a href="<?= e($rootPath . 'instructor/dashboard.php') ?>">Back to your lectures</a></p>
    </div>
</div>
<?php
    require __DIR__ . '/footer.php';
    exit;
}

/**
 * The 403 page.
 */
function forbidden_page(string $heading, string $message): never
{
    error_page(403, $heading, $message);
}

/**
 * Guard for every instructor resource (SEC-2). Returns the lecture row.
 * Logged out: as require_login(). Missing lecture: 404 page or 404 NOT_FOUND.
 * Another instructor's lecture: 403 page or 403 FORBIDDEN.
 */
function require_owner(PDO $pdo, int $lectureId): array
{
    $instructor = require_login();

    $lecture = false;
    if ($lectureId > 0) {
        $stmt = $pdo->prepare(
            'SELECT id, instructor_id, title, lecture_code, status, created_at, ended_at
               FROM lectures WHERE id = ?'
        );
        $stmt->execute([$lectureId]);
        $lecture = $stmt->fetch();
    }

    if ($lecture === false) {
        if (defined('IS_API')) {
            json_error(404, 'NOT_FOUND', 'That lecture does not exist.');
        }
        error_page(404, 'Lecture not found', "That lecture doesn't exist. Check the link, or open it from your lectures.");
    }

    if ((int) $lecture['instructor_id'] !== $instructor['id']) {
        if (defined('IS_API')) {
            json_error(403, 'FORBIDDEN', 'This lecture belongs to another instructor.');
        }
        forbidden_page('Not your lecture', 'This lecture belongs to another instructor.');
    }

    $lecture['id'] = (int) $lecture['id'];
    $lecture['instructor_id'] = (int) $lecture['instructor_id'];
    return $lecture;
}

/** A voter token: 32 random bytes as 64 lowercase hex characters (ADR-0002). */
const VOTER_TOKEN_PATTERN = '/\A[0-9a-f]{64}\z/';

/**
 * Give this browser session an anonymous voter token for the lecture, once
 * (FR-2.2 AC2; ADR-0002). Only join.php calls this. The token never leaves the server.
 */
function issue_voter_token(int $lectureId): void
{
    if (!isset($_SESSION['voter_tokens']) || !is_array($_SESSION['voter_tokens'])) {
        $_SESSION['voter_tokens'] = [];
    }
    $current = $_SESSION['voter_tokens'][$lectureId] ?? null;
    if (!is_string($current) || preg_match(VOTER_TOKEN_PATTERN, $current) !== 1) {
        $_SESSION['voter_tokens'][$lectureId] = bin2hex(random_bytes(32));
    }
}

/**
 * This browser's voter token for the lecture, or null if it never joined.
 * Phase 4 adds the API guard that turns null into 403 NOT_JOINED.
 */
function voter_token(int $lectureId): ?string
{
    $token = $_SESSION['voter_tokens'][$lectureId] ?? null;
    return (is_string($token) && preg_match(VOTER_TOKEN_PATTERN, $token) === 1) ? $token : null;
}

/**
 * Student endpoints: this browser's voter token for the lecture, or 403 NOT_JOINED
 * (FR-2.2 AC5; TC-15). The token is read from the session only, never from the request.
 */
function require_joined(int $lectureId): string
{
    $token = voter_token($lectureId);
    if ($token === null) {
        json_error(403, 'NOT_JOINED', 'Your session expired. Reopen the join link.');
    }
    return $token;
}

/**
 * Student writes: 410 LECTURE_ENDED unless the lecture is active (FR-3.4 AC2; TC-14).
 * $lecture is a row with a 'status' key.
 */
function require_active_lecture(array $lecture): void
{
    if (($lecture['status'] ?? '') !== 'active') {
        json_error(410, 'LECTURE_ENDED', 'This session has ended.');
    }
}

