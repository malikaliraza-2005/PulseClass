<?php
/**
 * Instructor login (FR-1.2 AC1, AC2; SEC-4, SEC-5; design.md §6.7).
 * GET shows the form (with a success alert after registration). POST checks the
 * credentials: success redirects to the dashboard, any failure shows one generic message.
 */
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

// Phase 2 D3: a logged-in instructor goes straight to the dashboard.
if (current_instructor() !== null) {
    redirect('dashboard.php');
}

// Phase 2 D5: checked when the email is unknown, so both failures take the same time.
// A bcrypt hash of a random string that was thrown away; nothing can match it.
const DUMMY_PASSWORD_HASH = '$2y$10$vT2DK0om7WSKsEIsz2gloOevgUEGZZ/Q0aInosgsB.cOcZsfALt9q';

$email = '';
$failed = false;
$registered = (($_GET['registered'] ?? '') === '1');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $email = mb_strtolower(trim(post_string('email')), 'UTF-8');
    $password = post_string('password');

    $row = false;
    if ($email !== '') {
        $stmt = db()->prepare('SELECT id, password_hash FROM instructors WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
    }

    $hash = ($row !== false) ? (string) $row['password_hash'] : DUMMY_PASSWORD_HASH;
    $passwordOk = password_verify($password, $hash);

    if ($row !== false && $passwordOk) {
        $instructorId = (int) $row['id'];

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
                       value="<?= e($email) ?>" autocomplete="username" required
                       spellcheck="false" autocapitalize="none"
                       data-invalid-message="Enter your email address." data-feedback="email-feedback"
                       aria-describedby="<?= $failed ? 'login-error ' : '' ?>email-feedback">
                <div id="email-feedback" class="invalid-feedback"></div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="input-group has-validation">
                    <input type="password" id="password" name="password" class="form-control"
                           autocomplete="current-password" required
                           data-invalid-message="Enter your password." data-feedback="password-feedback"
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
