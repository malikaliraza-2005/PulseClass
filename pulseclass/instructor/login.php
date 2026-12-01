<?php
/**
 * Instructor login (FR-1.2 AC1, AC2; SEC-4, SEC-5; design.md §6.7).
 * GET shows the form (with a success alert after registration). POST checks the
 * credentials: success redirects to the dashboard, any failure shows one generic message.
 */
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

redirect_if_logged_in();   // Phase 2 D3

$email = '';
$failed = false;
$registered = (($_GET['registered'] ?? '') === '1');

if (is_post()) {
    $email = normalize_email(post_string('email'));
    $password = post_string('password');

    $row = false;
    if ($email !== '') {
        $stmt = db()->prepare('SELECT id, password_hash FROM instructors WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
    }

    if ($row === false) {
        // Phase 2 D5: an unknown email costs one bcrypt run at the current default cost,
        // the same as checking a real (rehashed-on-login) password, so timing reveals nothing.
        password_hash($password, PASSWORD_DEFAULT);
    } elseif (password_verify($password, (string) $row['password_hash'])) {
        $instructorId = (int) $row['id'];
        $hash = (string) $row['password_hash'];

        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $stmt = db()->prepare('UPDATE instructors SET password_hash = ? WHERE id = ?');
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $instructorId]);
        }

        login_instructor($instructorId);
        redirect('dashboard.php');
    }

    // FR-1.2 AC2: one message for every failure (unknown email, wrong or empty password).
    $failed = true;
    $registered = false;
}

$rootPath = '../';
$pageTitle = 'Log in';
$meta = ['title' => $pageTitle, 'robots' => 'noindex,follow'];
$pageScripts = ['forms.js'];
$showAnonymityNote = false;

/* ---- view ---- */
require __DIR__ . '/../includes/header.php';
?>
<div class="container-xxl py-4 py-lg-5">
    <div class="pc-width-form">
        <h1 class="mb-4">Log in</h1>

<?php if ($registered): ?>
        <div class="alert alert-success" role="status">Account created. Log in with your email and password.</div>
<?php endif; ?>

        <form method="post" action="login.php" class="pc-validate" novalidate>
<?php if ($failed): ?>
            <div class="alert alert-danger" role="alert" id="login-error">Invalid email or password.</div>
<?php endif; ?>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= e($email) ?>" autocomplete="username" required<?= $failed ? ' autofocus' : '' ?>
                       spellcheck="false" autocapitalize="none"
                       data-missing-message="Enter your email address."
                       data-invalid-message="Enter a valid email address, like name@example.com."
                       data-feedback="email-feedback"
                       aria-describedby="<?= $failed ? 'login-error ' : '' ?>email-feedback">
                <div id="email-feedback" class="invalid-feedback"></div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="input-group has-validation">
                    <input type="password" id="password" name="password" class="form-control"
                           autocomplete="current-password" required
                           data-missing-message="Enter your password." data-feedback="password-feedback"
                           aria-describedby="password-feedback">
                    <button type="button" class="btn btn-outline-primary" data-pc-password-toggle="password"
                            aria-pressed="false" aria-label="Show password" hidden>Show</button>
                    <div id="password-feedback" class="invalid-feedback"></div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Log in</button>
        </form>

        <p class="mt-4 mb-0">New here? <a href="register.php">Create an instructor account</a></p>
    </div>
</div>
<?php
require __DIR__ . '/../includes/footer.php';
