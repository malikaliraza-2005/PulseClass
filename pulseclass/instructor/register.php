<?php
/**
 * Instructor registration (FR-1.1; SEC-5; design.md §6.7).
 * GET shows the form. POST validates, creates the account and redirects to
 * login.php?registered=1 (Post/Redirect/Get), or shows the form again with errors.
 */
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

redirect_if_logged_in();   // Phase 2 D3

const PASSWORD_MIN_CHARS = 8;
const PASSWORD_MAX_BYTES = 72;   // bcrypt ignores anything after 72 bytes (Phase 2 D4)
const NAME_MAX_CHARS = 100;
const EMAIL_MAX_CHARS = 100;

$values = ['name' => '', 'email' => ''];
$errors = [];

if (is_post()) {
    $name = clean_text(post_string('name'));
    $email = normalize_email(post_string('email'));
    $password = post_string('password');
    $passwordConfirm = post_string('password_confirm');

    $values = ['name' => $name, 'email' => $email];

    if ($name === '') {
        $errors['name'] = 'Enter your name.';
    } elseif (mb_strlen($name, 'UTF-8') > NAME_MAX_CHARS) {
        $errors['name'] = 'Use 100 characters or fewer.';
    }

    if ($email === '') {
        $errors['email'] = 'Enter your email address.';
    } elseif (mb_strlen($email, 'UTF-8') > EMAIL_MAX_CHARS) {
        $errors['email'] = 'Use 100 characters or fewer.';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Enter a valid email address, like name@example.com.';
    }

    if ($password === '') {
        $errors['password'] = 'Enter a password.';
    } elseif (!mb_check_encoding($password, 'UTF-8') || str_contains($password, "\0")) {
        // A NUL byte would silently cut the password short in bcrypt (SEC-2-1).
        $errors['password'] = "That password contains a character that can't be used.";
    } elseif (mb_strlen($password, 'UTF-8') < PASSWORD_MIN_CHARS) {
        $errors['password'] = 'That password is too short.';
    } elseif (strlen($password) > PASSWORD_MAX_BYTES) {
        // The limit is 72 bytes, which is fewer than 72 characters for non-Latin scripts.
        $errors['password'] = 'That password is too long. Use a shorter one.';
    }

    if ($passwordConfirm === '') {
        $errors['password_confirm'] = 'Type the password again.';
    } elseif (!isset($errors['password']) && !hash_equals($password, $passwordConfirm)) {
        $errors['password_confirm'] = "The passwords don't match.";
    }

    if (!isset($errors['email'])) {
        $stmt = db()->prepare('SELECT 1 FROM instructors WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() !== false) {
            $errors['email'] = 'An account with this email already exists.';
        }
    }

    if ($errors === []) {
        try {
            $stmt = db()->prepare('INSERT INTO instructors (name, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            redirect('login.php?registered=1');
        } catch (PDOException $ex) {
            // Two registrations with the same email at the same moment: the UNIQUE key decides.
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $errors['email'] = 'An account with this email already exists.';
        }
    }
}

$rootPath = '../';
$pageTitle = 'Create an instructor account';
$meta = ['title' => $pageTitle, 'robots' => 'noindex,follow'];
$pageScripts = ['forms.js'];
$showAnonymityNote = false;
// The first error in field order gets autofocus, so it is reached and announced at once.
$firstError = null;
foreach (['name', 'email', 'password', 'password_confirm'] as $field) {
    if (isset($errors[$field])) {
        $firstError = $field;
        break;
    }
}

// A field with a server error gets is-invalid and aria-invalid (FR-1.1 AC2).
$invalidClass = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? ' is-invalid' : '';
};
$invalidAttr = static function (string $field) use ($errors, $firstError): string {
    if (!isset($errors[$field])) {
        return '';
    }
    return ' aria-invalid="true"' . ($field === $firstError ? ' autofocus' : '');
};

/* ---- view ---- */
require __DIR__ . '/../includes/header.php';
?>
<div class="container-xxl py-4 py-lg-5">
    <div class="pc-width-form">
        <h1 class="mb-4">Create an instructor account</h1>

        <form method="post" action="register.php" class="pc-validate" novalidate>
            <div class="mb-3">
                <label for="name" class="form-label">Your name</label>
                <input type="text" id="name" name="name" class="form-control<?= $invalidClass('name') ?>"<?= $invalidAttr('name') ?>
                       value="<?= e($values['name']) ?>" autocomplete="name" required maxlength="100"
                       data-invalid-message="Enter your name." data-feedback="name-feedback"
                       aria-describedby="name-feedback">
                <div id="name-feedback" class="invalid-feedback"><?= e($errors['name'] ?? '') ?></div>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control<?= $invalidClass('email') ?>"<?= $invalidAttr('email') ?>
                       value="<?= e($values['email']) ?>" autocomplete="email" required maxlength="100"
                       spellcheck="false" autocapitalize="none"
                       data-missing-message="Enter your email address."
                       data-invalid-message="Enter a valid email address, like name@example.com."
                       data-feedback="email-feedback" aria-describedby="email-feedback">
                <div id="email-feedback" class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group has-validation">
                    <input type="password" id="password" name="password" class="form-control<?= $invalidClass('password') ?>"<?= $invalidAttr('password') ?>
                           autocomplete="new-password" required minlength="8"
                           data-missing-message="Enter a password."
                           data-invalid-message="That password is too short." data-feedback="password-feedback"
                           aria-describedby="password-help password-feedback">
                    <button type="button" class="btn btn-outline-primary" data-pc-password-toggle="password"
                            aria-pressed="false" aria-label="Show password" hidden>Show</button>
                    <div id="password-feedback" class="invalid-feedback"><?= e($errors['password'] ?? '') ?></div>
                </div>
                <div id="password-help" class="form-text">At least 8 characters.</div>
            </div>

            <div class="mb-4">
                <label for="password_confirm" class="form-label">Confirm password</label>
                <div class="input-group has-validation">
                    <input type="password" id="password_confirm" name="password_confirm"
                           class="form-control<?= $invalidClass('password_confirm') ?>"<?= $invalidAttr('password_confirm') ?>
                           autocomplete="new-password" required data-match="password"
                           data-missing-message="Type the password again."
                           data-invalid-message="The passwords don't match." data-feedback="password_confirm-feedback"
                           aria-describedby="password_confirm-feedback">
                    <button type="button" class="btn btn-outline-primary" data-pc-password-toggle="password_confirm"
                            aria-pressed="false" aria-label="Show password confirmation" hidden>Show</button>
                    <div id="password_confirm-feedback" class="invalid-feedback"><?= e($errors['password_confirm'] ?? '') ?></div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Create account</button>
        </form>

        <p class="mt-4 mb-0">Already have an account? <a href="login.php">Log in</a></p>
    </div>
</div>
<?php
require __DIR__ . '/../includes/footer.php';
