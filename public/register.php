<?php
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/catalog.php';
require_once __DIR__ . '/../app/core/auth.php';
require_once __DIR__ . '/../app/core/cart.php';
session_boot();

$next = safe_next(input_str($_REQUEST, 'next', '/'));
$add  = filter_var(input_str($_REQUEST, 'add'), FILTER_VALIDATE_INT) ?: null;
$wish = filter_var(input_str($_REQUEST, 'wish'), FILTER_VALIDATE_INT) ?: null;
if (is_logged_in()) { header('Location: ' . $next); exit; }

$dbReady = db() !== null;
$v = ['name' => '', 'email' => '', 'mobile' => ''];
$errors = []; $formError = '';
$addProduct = $add ? find_product($add) : null;
$wishProduct = $wish ? find_product($wish) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim(input_str($_POST, $k));
    if (!csrf_check($_POST['csrf'] ?? null)) $formError = 'Your session expired. Please try again.';
    elseif (!$dbReady)                       $formError = 'Login is not working yet: the database is not connected. Import database/schema.sql and seed.sql in phpMyAdmin, then copy .env.example to .env and set DB_USER and DB_PASS.';
    if (!$formError && empty($_POST['terms'])) $errors['terms'] = 'Please accept the terms to continue.';
    if (!$formError && !$errors) {
        $res = register_user(db(), $v['name'], $v['email'], $v['mobile'], input_str($_POST, 'password'), input_str($_POST, 'confirm'));
        if ($res['ok']) finish_login($res['user_id'], $next, $add, 'Your account is ready. Welcome, ' . strtok($v['name'], ' ') . '!', $wish);
        $errors = $res['errors']; $formError = $errors['form'] ?? '';
    }
}

$qs = http_build_query(array_filter(['next' => $next !== '/' ? $next : null, 'add' => $add, 'wish' => $wish]));
$pageTitle = 'Create account | Mann Traders';
include __DIR__ . '/../views/partials/header.php';
include __DIR__ . '/../views/partials/auth-field.php';
?>
<main class="flex-1 w-full max-w-md mx-auto px-gutter-md py-gutter-xl">
  <div class="bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-gutter-lg md:p-gutter-xl shadow-sm flex flex-col gap-gutter-md">
    <div class="flex flex-col gap-1">
      <h1 class="font-headline text-headline-md">Create your account</h1>
      <p class="font-body text-body-md text-light-on-surface-variant">Shop, save your cart and track every order in one place.</p>
    </div>

    <?php if ($addProduct): ?>
      <div class="flex items-center gap-gutter-sm rounded-md bg-light-primary-container/40 border border-light-outline-variant px-gutter-md py-3">
        <span class="material-symbols-outlined text-light-primary">shopping_cart</span>
        <p class="font-body text-body-sm"><strong><?= e($addProduct['name']) ?></strong> will be added to your cart once your account is created.</p>
      </div>
    <?php endif; ?>
    <?php if ($wishProduct): ?>
      <div class="flex items-center gap-gutter-sm rounded-md bg-light-primary-container/40 border border-light-outline-variant px-gutter-md py-3">
        <span class="material-symbols-outlined text-light-primary">favorite</span>
        <p class="font-body text-body-sm"><strong><?= e($wishProduct['name']) ?></strong> will be saved to your wishlist once your account is created.</p>
      </div>
    <?php endif; ?>
    <?php if ($formError): ?><div role="alert" class="rounded-md border border-light-error bg-light-error-container text-light-on-error-container px-gutter-md py-3 font-body text-body-md"><?= e($formError) ?></div><?php endif; ?>
    <?php if (!$dbReady && !$formError): ?><div role="alert" class="rounded-md border border-light-error bg-light-error-container text-light-on-error-container px-gutter-md py-3 font-body text-body-sm"><strong>Login is not working yet: the database is not connected.</strong> Import <code>database/schema.sql</code> and <code>seed.sql</code>, then set <code>DB_USER</code> and <code>DB_PASS</code> in <code>.env</code>.</div><?php endif; ?>

    <form method="post" action="/register.php<?= $qs ? '?' . e($qs) : '' ?>" novalidate class="flex flex-col gap-gutter-md">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <?php auth_field('name', 'Full name', $v['name'], $errors, 'text', 'name');
            auth_field('email', 'Email address', $v['email'], $errors, 'email', 'email');
            auth_field('mobile', 'Mobile number', $v['mobile'], $errors, 'tel', 'tel', 'We call this number to confirm orders and deliveries.');
            auth_field('password', 'Password', '', $errors, 'password', 'new-password', 'At least 8 characters.');
            auth_field('confirm', 'Confirm password', '', $errors, 'password', 'new-password'); ?>
      <label class="flex items-start gap-gutter-sm">
        <input type="checkbox" name="terms" value="1" <?= !empty($_POST['terms']) ? 'checked' : '' ?> class="mt-1 rounded border-light-outline text-light-primary focus:ring-light-primary">
        <span class="font-body text-body-sm text-light-on-surface-variant">I agree to Mann Traders' terms of use, warranty and return policy.</span>
      </label>
      <?php if (isset($errors['terms'])): ?><span class="-mt-gutter-sm font-body text-body-sm text-light-error"><?= e($errors['terms']) ?></span><?php endif; ?>
      <button type="submit" class="w-full px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90 disabled:opacity-50 disabled:cursor-not-allowed">Create account</button>
    </form>

    <p class="font-body text-body-md text-center text-light-on-surface-variant">Already have an account? <a href="/login.php<?= $qs ? '?' . e($qs) : '' ?>" class="font-semibold text-light-primary hover:underline">Log in</a></p>
  </div>
</main>
<script src="/assets/js/password-toggle.js" defer></script>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
