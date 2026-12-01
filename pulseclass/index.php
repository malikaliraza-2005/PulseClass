<?php
/**
 * Student entry: type the lecture code (FR-2.1; design.md §6.1).
 * The only indexable page (SEO-2, SEO-3, SEO-6 to SEO-8). The form GETs join.php.
 */
require __DIR__ . '/includes/init.php';

// FR-2.1 AC3: the two error states join.php can send back.
$errorMessages = [
    'invalid_code' => 'No session found with that PIN. Check the code on the screen.',
    'ended'        => 'That session has ended.',
];
$errorKey = $_GET['error'] ?? '';
$error = (is_string($errorKey) && isset($errorMessages[$errorKey])) ? $errorMessages[$errorKey] : '';
// The code the student typed comes back with an error, so it can be corrected in place.
$codeParam = $_GET['code'] ?? '';
$codeValue = ($error !== '' && is_string($codeParam) && preg_match('/\A[A-Za-z0-9]{1,6}\z/', $codeParam) === 1) ? $codeParam : '';

$description = "Tell your instructor which topics you're lost on, anonymously and in real time. Enter your lecture code to join.";

$rootPath = '';
$pageTitle = 'Join a lecture: anonymous feedback';   // SEO-3-4: says what the page is for
$meta = [
    'title'       => $pageTitle,
    'description' => $description,
    'robots'      => 'index,follow',
    'canonical'   => '',
    'og'          => [
        'title'        => 'PulseClass: anonymous, real-time lecture feedback',
        'description'  => $description,
        'type'         => 'website',
        'image'        => 'assets/img/og-image.png',
        'image_alt'    => 'PulseClass: three topic bars in green, amber and red, with the text "Anonymous, real-time lecture feedback".',
        'twitter_card' => 'summary_large_image',
    ],
    'jsonld'      => [
        '@context'            => 'https://schema.org',
        '@type'               => 'WebApplication',
        'name'                => 'PulseClass',
        'description'         => $description,
        'applicationCategory' => 'EducationalApplication',
        'operatingSystem'     => 'Web',
        'isAccessibleForFree' => true,
        'offers'              => [
            '@type'         => 'Offer',
            'price'         => 0,
            'priceCurrency' => 'USD',
        ],
    ],
];
// SEO-3-1: the JSON-LD names the app's address and image only when there is a public one.
$publicUrl = rtrim((string) APP_PUBLIC_URL, '/');
if ($publicUrl !== '') {
    $meta['jsonld']['url'] = $publicUrl . '/';
    $meta['jsonld']['image'] = $publicUrl . '/assets/img/og-image.png';
}
$pageScripts = ['forms.js'];
$preloadPinFont = true;

/* ---- view ---- */
require __DIR__ . '/includes/header.php';
?>
<div class="container-xxl py-4 py-lg-5">
    <div class="pc-width-form">
        <h1 class="mb-2">Join your lecture</h1>

        <form method="get" action="join.php" class="pc-validate" novalidate>
            <label for="code" class="form-label text-body-secondary mb-3">Type the code on your instructor's screen.</label>
            <input type="text" id="code" name="code"
                   class="form-control pc-pin-input mb-1<?= $error !== '' ? ' is-invalid' : '' ?>"<?= $error !== '' ? ' aria-invalid="true" autofocus' : '' ?>
                   value="<?= e($codeValue) ?>" data-pc-code
                   required minlength="6" maxlength="6" pattern="[A-Za-z0-9]{6}"
                   autocomplete="off" autocapitalize="characters" inputmode="text" spellcheck="false"
                   data-missing-message="Type the 6-character code."
                   data-invalid-message="The code has 6 letters and numbers."
                   data-feedback="code-feedback" aria-describedby="code-feedback">
            <div id="code-feedback" class="invalid-feedback mb-2"><?= e($error) ?></div>
            <button type="submit" class="btn btn-primary btn-lg w-100 mt-3">Join</button>
        </form>

        <p class="mt-5 mb-0">Instructor? <a href="instructor/login.php">Log in</a></p>
    </div>
</div>
<?php
require __DIR__ . '/includes/footer.php';
