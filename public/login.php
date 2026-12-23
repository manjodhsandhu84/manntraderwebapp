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
$email = ''; $errors = []; $formError = '';
$addProduct = $add ? find_product($add) : null;
$wishProduct = $wish ? find_product($wish) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(input_str($_POST, 'email'));
    $password = input_str($_POST, 'password');
    if (!csrf_check($_POST['csrf'] ?? null))      $formError = 'Your session expired. Please try again.';
    elseif (!$dbReady)                            $formError = 'Login is not working yet: the database is not connected. Import database/schema.sql and seed.sql in phpMyAdmin, then copy .env.example to .env and set DB_USER and DB_PASS.';
    elseif ($wait = login_locked_for())           $formError = 'Too many failed attempts. Try again in ' . ceil($wait / 60) . ' minute(s).';
    elseif ($email === '' || $password === '')    $formError = 'Enter your email and password.';
    else {
        try { $uid = attempt_login(db(), $email, $password); }
        catch (Throwable $e) { error_log('login failed: ' . $e->getMessage()); $uid = null; $formError = 'We could not log you in. Please try again.'; }
        if ($uid) finish_login($uid, $next, $add, 'Welcome back!', $wish);
        if (!$formError) $formError = 'Email or password is incorrect.';
    }
}

$pwChanged = !empty($_SESSION['pw_changed']); unset($_SESSION['pw_changed']);
$qs = http_build_query(array_filter(['next' => $next !== '/' ? $next : null, 'add' => $add, 'wish' => $wish]));
$pageTitle = 'Login | Mann Traders';
include __DIR__ . '/../views/partials/header.php';
include __DIR__ . '/../views/partials/auth-field.php';
?>
<main class="flex-1 w-full max-w-md mx-auto px-gutter-md py-gutter-xl">
  <div class="bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-gutter-lg md:p-gutter-xl shadow-sm flex flex-col gap-gutter-md">
    <div class="flex flex-col gap-1">
      <h1 class="font-headline text-headline-md">Log in</h1>
      <p class="font-body text-body-md text-light-on-surface-variant">Log in to add to cart, place orders and track deliveries.</p>
    </div>

    <?php if ($addProduct): ?>
      <div class="flex items-center gap-gutter-sm rounded-md bg-light-primary-container/40 border border-light-outline-variant px-gutter-md py-3">
        <span class="material-symbols-outlined text-light-primary">shopping_cart</span>
        <p class="font-body text-body-sm"><strong><?= e($addProduct['name']) ?></strong> will be added to your cart after you log in.</p>
      </div>
    <?php endif; ?>
    <?php if ($wishProduct): ?>
      <div class="flex items-center gap-gutter-sm rounded-md bg-light-primary-container/40 border border-light-outline-variant px-gutter-md py-3">
        <span class="material-symbols-outlined text-light-primary">favorite</span>
        <p class="font-body text-body-sm"><strong><?= e($wishProduct['name']) ?></strong> will be saved to your wishlist after you log in.</p>
      </div>
    <?php endif; ?>
    <?php if ($pwChanged): ?><div role="status" class="rounded-md border border-success text-success px-gutter-md py-3 font-body text-body-md">Your password is changed. Log in with the new one.</div><?php endif; ?>
    <?php if ($formError): ?><div role="alert" class="rounded-md border border-light-error bg-light-error-container text-light-on-error-container px-gutter-md py-3 font-body text-body-md"><?= e($formError) ?></div><?php endif; ?>
    <?php if (!$dbReady && !$formError): ?><div role="alert" class="rounded-md border border-light-error bg-light-error-container text-light-on-error-container px-gutter-md py-3 font-body text-body-sm"><strong>Login is not working yet: the database is not connected.</strong> Import <code>database/schema.sql</code> and <code>seed.sql</code>, then set <code>DB_USER</code> and <code>DB_PASS</code> in <code>.env</code>.</div><?php endif; ?>

    <form method="post" action="/login.php<?= $qs ? '?' . e($qs) : '' ?>" novalidate class="flex flex-col gap-gutter-md">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <?php auth_field('email', 'Email address', $email, $errors, 'email', 'email');
            auth_field('password', 'Password', '', $errors, 'password', 'current-password'); ?>
      <a href="/forgot-password.php<?= $qs ? '?' . e($qs) : '' ?>" class="self-end -mt-gutter-sm py-1 font-label text-label-lg text-light-primary hover:underline">Forgot password?</a>
      <button type="submit" class="w-full px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90 disabled:opacity-50 disabled:cursor-not-allowed">Log in</button>
    </form>

    <div class="flex items-center gap-gutter-sm text-light-on-surface-variant"><span class="flex-1 h-px bg-light-outline-variant"></span><span class="font-label text-label-sm">New to Mann Traders?</span><span class="flex-1 h-px bg-light-outline-variant"></span></div>
    <a href="/register.php<?= $qs ? '?' . e($qs) : '' ?>" class="w-full text-center px-gutter-lg py-3 rounded border border-light-primary text-light-primary font-headline text-label-lg hover:bg-light-primary-container/40">Create an account</a>
  </div>
</main>
<script src="/assets/js/password-toggle.js" defer></script>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
