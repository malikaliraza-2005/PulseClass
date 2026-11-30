<?php
/**
 * Bootstrap layer, required first by every entry file.
 *
 * Loads config, db.php and functions.php; sets the timezone, the API error
 * mode and the session cookie params; starts the session. Never outputs
 * anything except the 500 response when config.php is missing.
 * seo.php is NOT loaded here: header.php loads it, so API requests never do.
 */

$isApi = defined('IS_API');

if ($isApi) {
    // API responses must be pure JSON: buffer stray output so error paths can discard it.
    ini_set('display_errors', '0');
    ob_start();
}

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

if ($isApi) {
    header('X-Robots-Tag: noindex');

    // Log a throwable without leaking secrets: 64-hex values (voter and CSRF
    // tokens) are redacted, and the message is capped in length.
    $logThrowable = static function (Throwable $ex): void {
        $message = preg_replace('/[0-9a-f]{64}/i', '[redacted]', $ex->getMessage()) ?? '';
        if (strlen($message) > 500) {
            $message = substr($message, 0, 500) . '...';
        }
        error_log(sprintf(
            'PulseClass API %s: %s in %s:%d',
            get_class($ex),
            $message,
            $ex->getFile(),
            $ex->getLine()
        ));
    };

    $discardOutput = static function (): void {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    };

    // Warnings and notices become exceptions (respecting error_reporting() and @).
    set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        throw new ErrorException($message, 0, $severity, $file, $line);
    });

    set_exception_handler(static function (Throwable $ex) use ($logThrowable, $discardOutput): void {
        $logThrowable($ex);
        $discardOutput();
        json_error(500, 'SERVER_ERROR', 'Something went wrong. Please try again.');
    });

    register_shutdown_function(static function () use ($discardOutput): void {
        $err = error_get_last();
        $fatal = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR;
        if ($err === null || !($err['type'] & $fatal)) {
            return;
        }
        // PHP has already logged the fatal error itself (log_errors).
        $discardOutput();
        if (!headers_sent()) {
            json_error(500, 'SERVER_ERROR', 'Something went wrong. Please try again.');
        }
    });

    unset($logThrowable, $discardOutput);
}

unset($isApi);

// Session hardening (SEC-4).
ini_set('session.gc_maxlifetime', '14400');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => APP_BASE_PATH . '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
