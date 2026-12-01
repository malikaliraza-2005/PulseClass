<?php
/**
 * Auth and guards (architecture.md §5, §7.1; SEC-3, SEC-4, SEC-5).
 *
 * Guards terminate the request: pages get a redirect or a minimal 403 page,
 * API files (IS_API) get a JSON error. The only $_SESSION keys used here are
 * instructor_id and csrf (database.md §4).
 *
 * require_owner(), voter_token() and require_active_lecture() are added by the
 * phases that first use them (Phases 3 and 4).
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
 * A minimal 403 page with the normal header and footer, then stop.
 * Used for a failed CSRF check and (from Phase 4) for a non-owner.
 * Assumes the page lives in instructor/.
 */
function forbidden_page(string $heading, string $message): never
{
    discard_output();
    ob_start();
    http_response_code(403);

    $rootPath = '../';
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
