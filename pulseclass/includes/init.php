<?php
/**
 * Bootstrap layer, required first by every entry file.
 *
 * Loads config, db.php and functions.php; sets the timezone, the error mode
 * and the session; starts the session. Never outputs anything except the
 * generic 500 responses on errors or a missing config.php.
 * seo.php is NOT loaded here: header.php loads it, so API requests never do.
 * An entry file that needs no session (sitemap.php) defines NO_SESSION first. An API
 * request without the session cookie gets no session either: it cannot be joined or
 * logged in, so $_SESSION is just empty and the normal checks answer 401/403 (SEC-7-3).
 */

$isApi = defined('IS_API');
$startSession = !defined('NO_SESSION') && (!$isApi || isset($_COOKIE['PULSECLASS']));

// Errors are logged, never shown (SEC-10). XAMPP's php.ini has display_errors=On.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('zend.exception_ignore_args', '1');

// Buffer all output. API responses must be pure JSON, so stray output can be
// discarded; pages can still be swapped for the generic 500 page when an error
// happens after output has started (QA O-8), and redirects work after output.
ob_start();

if (!is_file(__DIR__ . '/../config.php')) {
    if ($isApi) {
        require_once __DIR__ . '/functions.php';
        json_error(500, 'SERVER_ERROR', 'The server is not configured.');
    }
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'PulseClass is not configured: copy config.example.php to config.php and edit it.';
    exit;
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

date_default_timezone_set(APP_TIMEZONE);

// Log a throwable without leaking secrets: 64-hex values (voter and CSRF
// tokens) are redacted, and the message is capped in length.
$logThrowable = static function (Throwable $ex): void {
    $message = preg_replace('/[0-9a-f]{64}/i', '[redacted]', $ex->getMessage()) ?? '';
    if (strlen($message) > 500) {
        $message = substr($message, 0, 500) . '...';
    }
    error_log(sprintf(
        'PulseClass %s %s: %s in %s:%d',
        defined('IS_API') ? 'API' : 'page',
        get_class($ex),
        $message,
        $ex->getFile(),
        $ex->getLine()
    ));
};

$fatalTypes = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR;

if ($isApi) {
    header('X-Robots-Tag: noindex');

    // Warnings and notices become exceptions (respecting error_reporting() and @).
    set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        throw new ErrorException($message, 0, $severity, $file, $line);
    });

    set_exception_handler(static function (Throwable $ex) use ($logThrowable): void {
        $logThrowable($ex);
        discard_output();
        json_error(500, 'SERVER_ERROR', 'Something went wrong. Please try again.');
    });

    register_shutdown_function(static function () use ($fatalTypes): void {
        $err = error_get_last();
        if ($err === null || !($err['type'] & $fatalTypes)) {
            return;
        }
        // PHP has already logged the fatal error itself (log_errors).
        discard_output();
        if (!headers_sent()) {
            json_error(500, 'SERVER_ERROR', 'Something went wrong. Please try again.');
        }
    });
} else {
    // Pages: warnings and notices keep PHP's normal handling (logged, not shown).
    // Uncaught exceptions and fatal errors get a generic, self-contained 500 page.
    $sendErrorPage = static function (): void {
        discard_output();
        if (headers_sent()) {
            return;
        }
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html>' . "\n"
            . '<html lang="en">' . "\n"
            . '<head>' . "\n"
            . '<meta charset="utf-8">' . "\n"
            . '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n"
            . '<meta name="robots" content="noindex,nofollow">' . "\n"
            . '<title>Something went wrong | PulseClass</title>' . "\n"
            . '</head>' . "\n"
            . '<body>' . "\n"
            . '<h1>Something went wrong</h1>' . "\n"
            . '<p>Something went wrong on the server. Try again.</p>' . "\n"
            . '</body>' . "\n"
            . '</html>' . "\n";
    };

    set_exception_handler(static function (Throwable $ex) use ($logThrowable, $sendErrorPage): void {
        $logThrowable($ex);
        $sendErrorPage();
        exit;
    });

    register_shutdown_function(static function () use ($sendErrorPage, $fatalTypes): void {
        $err = error_get_last();
        if ($err === null || !($err['type'] & $fatalTypes)) {
            return;
        }
        // PHP has already logged the fatal error itself (log_errors).
        $sendErrorPage();
    });

    unset($sendErrorPage);
}

unset($logThrowable, $fatalTypes, $isApi);

// Session hardening (SEC-4), with PulseClass's own cookie name and save path,
// so other PHP apps on the host never garbage-collect these sessions (SEC-1-5).
ini_set('session.gc_maxlifetime', '14400');
ini_set('session.use_strict_mode', '1');
session_name('PULSECLASS');

$sessionDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pulseclass_sessions';
if (!is_dir($sessionDir)) {
    @mkdir($sessionDir, 0700, true);
}
if (is_dir($sessionDir) && is_writable($sessionDir)) {
    session_save_path($sessionDir);
} else {
    error_log('PulseClass: session directory ' . $sessionDir . ' is not writable; using the default session.save_path.');
}
unset($sessionDir);

// Every page starts a session, so every response says no-store: the browser must not show
// a cached instructor page after logout (Phase 2 D6). Set here so php.ini cannot change it.
session_cache_limiter('nocache');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => APP_BASE_PATH . '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
if ($startSession) {
    session_start();
} else {
    $_SESSION = [];   // nothing to read; no file, no cookie (SEC-7-3)
}
unset($startSession);
