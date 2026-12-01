<?php
/**
 * Instructor logout (FR-1.2 AC3; SEC-3). POST only, with the CSRF token from the
 * navbar form. No view: it always redirects.
 */
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

// A GET never logs out (a link or prefetch must not end the session).
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('dashboard.php');
}

// Already logged out (for example the session expired): nothing to end.
if (current_instructor() === null) {
    redirect('login.php');
}

csrf_check();
logout_instructor();
redirect('login.php');
