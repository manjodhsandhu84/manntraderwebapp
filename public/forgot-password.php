<?php
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/catalog.php';
require_once __DIR__ . '/../app/core/password_reset.php';
require_once __DIR__ . '/../app/core/cart.php';
session_boot();

// Where the shopper was going before login is carried through, so it still works after the reset
$next = safe_next(input_str($_GET, 'next', '/'));
if (is_logged_in()) { header('Location: ' . $next); exit; }
$qs = http_build_query(array_filter(['next' => $next !== '/' ? $next : null, 'add' => filter_var(input_str($_GET, 'add'), FILTER_VALIDATE_INT) ?: null, 'wish' => filter_var(input_str($_GET, 'wish'), FILTER_VALIDATE_INT) ?: null]));
$q = $qs ? '?' . $qs : ''; $self = '/forgot-password.php' . $q;

$ready = db() !== null && mail_ready();
$email = trim(input_str($_POST, 'email')); $errors = []; $formError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = input_str($_POST, 'action'); $go = false;
    if (!csrf_check($_POST['csrf'] ?? null)) $formError = 'Your session expired. Please try again.';
    elseif ($action === 'restart') { unset($_SESSION['pw_reset']); $go = true; }
    elseif ($ready) {
        try {
            if ($action === 'send') { $err = reset_request(db(), $email); if ($err === 'Enter a valid email address.') $errors['email'] = $err; elseif ($err) $formError = $err; else $go = true; }
            elseif ($action === 'resend' && !empty($_SESSION['pw_reset'])) { $formError = reset_request(db(), $_SESSION['pw_reset']['email']) ?? ''; if (!$formError) { $_SESSION['flash'] = 'A new code is on its way.'; $go = true; } }
            elseif ($action === 'code' && !empty($_SESSION['pw_reset'])) { if ($err = reset_check_code(db(), input_str($_POST, 'code'))) $errors['code'] = $err; else $go = true; }
            elseif ($action === 'password') {
                $errors = password_errors(input_str($_POST, 'password'), input_str($_POST, 'confirm'));
                if (!reset_verified()) { $errors = []; unset($_SESSION['pw_reset']); $formError = 'That took too long, so please ask for a new code.'; }
                elseif (!$errors) {
                    if (reset_save(db(), input_str($_POST, 'password'))) { $_SESSION['pw_changed'] = true; header('Location: /login.php' . $q, true, 303); exit; }
                    unset($_SESSION['pw_reset']); $formError = 'That code was already used. Please ask for a new one.';
                }
            } else $go = true;   // the session ended in between: start again
        } catch (Throwable $e) { error_log('forgot password failed: ' . $e->getMessage()); $formError = 'Something went wrong. Please try again.'; }
    }
    if ($go) { header('Location: ' . $self, true, 303); exit; }
}

$step = reset_verified() ? 'password' : (!empty($_SESSION['pw_reset']) ? 'code' : 'email');
$sentTo = $_SESSION['pw_reset']['email'] ?? '';
$head = ['email' => ['Forgot your password?', 'Enter the email address you signed up with. We will send you a 6-digit code.'],
         'code' => ['Enter the code', ''], 'password' => ['Choose a new password', 'You will be logged out on your other devices.']][$step];
$btn = 'w-full px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90';
$pageTitle = 'Forgot password | Mann Traders';
include __DIR__ . '/../views/partials/header.php';
include __DIR__ . '/../views/partials/auth-field.php';
$csrf = '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
?>
<main class="flex-1 w-full max-w-md mx-auto px-gutter-md py-gutter-xl">
  <div class="bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-gutter-lg md:p-gutter-xl shadow-sm flex flex-col gap-gutter-md">
    <div class="flex flex-col gap-1">
      <h1 class="font-headline text-headline-md"><?= e($head[0]) ?></h1>
      <p class="font-body text-body-md text-light-on-surface-variant" style="overflow-wrap:anywhere"><?php if ($step === 'code'): ?>If there is an account for <strong class="text-light-on-surface"><?= e($sentTo) ?></strong>, we have sent it a 6-digit code. It works for <?= RESET_MINUTES ?> minutes. Check your spam folder too.<?php else: ?><?= e($head[1]) ?><?php endif; ?></p>
    </div>
    <?php if ($formError): ?><div role="alert" class="rounded-md border border-light-error bg-light-error-container text-light-on-error-container px-gutter-md py-3 font-body text-body-md"><?= e($formError) ?></div><?php endif; ?>

    <?php if (!$ready): ?>
      <div role="alert" class="rounded-md border border-light-outline-variant bg-light-primary-container/40 px-gutter-md py-3 font-body text-body-md">We can't send codes by email right now. Please call us on <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', store_phone())) ?>" class="font-semibold text-light-primary hover:underline whitespace-nowrap"><?= e(store_phone()) ?></a> and we will help you.</div>
    <?php elseif ($step === 'email'): ?>
      <form method="post" action="<?= e($self) ?>" novalidate class="flex flex-col gap-gutter-md"><?= $csrf ?><input type="hidden" name="action" value="send">
        <?php auth_field('email', 'Email address', $email, $errors, 'email', 'email'); ?>
        <button type="submit" class="<?= $btn ?>">Send code</button></form>
    <?php elseif ($step === 'code'): ?>
      <form method="post" action="<?= e($self) ?>" novalidate class="flex flex-col gap-gutter-md"><?= $csrf ?><input type="hidden" name="action" value="code">
        <div class="flex flex-col gap-1"><label for="f-code" class="font-label text-label-md text-light-on-surface-variant">6-digit code</label>
          <input type="text" name="code" id="f-code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required autofocus <?= isset($errors['code']) ? 'aria-invalid="true" aria-describedby="err-code"' : '' ?>
            class="w-full rounded border <?= isset($errors['code']) ? 'border-light-error' : 'border-light-outline-variant' ?> bg-light-surface-container-lowest px-3 py-2.5 text-headline-sm tabular-nums tracking-widest focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          <?php if (isset($errors['code'])): ?><span id="err-code" role="alert" class="font-body text-body-sm text-light-error"><?= e($errors['code']) ?></span><?php endif; ?></div>
        <button type="submit" class="<?= $btn ?>">Continue</button></form>
      <div class="flex flex-wrap justify-between gap-gutter-sm">
        <form method="post" action="<?= e($self) ?>"><?= $csrf ?><button name="action" value="resend" class="py-1 font-label text-label-lg text-light-primary hover:underline">Send a new code</button></form>
        <form method="post" action="<?= e($self) ?>"><?= $csrf ?><button name="action" value="restart" class="py-1 font-label text-label-lg text-light-primary hover:underline">Use another email</button></form></div>
    <?php else: ?>
      <form method="post" action="<?= e($self) ?>" novalidate class="flex flex-col gap-gutter-md"><?= $csrf ?><input type="hidden" name="action" value="password">
        <input type="email" name="username" value="<?= e($sentTo) ?>" autocomplete="username" readonly hidden>
        <?php auth_field('password', 'New password', '', $errors, 'password', 'new-password', 'At least 8 characters.');
              auth_field('confirm', 'Confirm new password', '', $errors, 'password', 'new-password'); ?>
        <button type="submit" class="<?= $btn ?>">Save new password</button></form>
    <?php endif; ?>
    <p class="font-body text-body-md text-center"><a href="/login.php<?= e($q) ?>" class="font-semibold text-light-primary hover:underline">Back to login</a></p>
  </div>
</main>
<script src="/assets/js/password-toggle.js" defer></script>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
