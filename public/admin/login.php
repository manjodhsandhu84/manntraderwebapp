<?php
require_once __DIR__ . '/../../app/core/admin.php';
require_once __DIR__ . '/../../views/partials/password-toggle.php';
admin_session_boot();
if (admin_current()) { header('Location: /admin/index.php'); exit; }

$pdo = db(); $error = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    if (!$pdo)                                          $error = 'The database is not connected. Check DB_USER and DB_PASS in .env.';
    elseif (!csrf_check($_POST['csrf'] ?? null))        $error = 'Your session expired. Please try again.';
    else {
        $error = admin_login($pdo, $email, (string)($_POST['password'] ?? ''));
        if ($error === null) { header('Location: /admin/index.php'); exit; }
    }
}
?><!DOCTYPE html>
<html lang="en"><head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta name="robots" content="noindex, nofollow">
  <title>Admin sign in | Mann Traders</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script><script src="/assets/js/tailwind-config.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Commissioner:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased">
<main class="min-h-screen flex items-center justify-center p-gutter-md">
  <form method="post" action="/admin/login.php" class="w-full max-w-md bg-light-surface-container-lowest border border-light-outline-variant rounded-md shadow-sm p-gutter-xl flex flex-col gap-gutter-md">
    <div class="flex items-center gap-gutter-sm">
      <div class="w-11 h-11 rounded bg-light-primary text-light-on-primary flex items-center justify-center"><span class="material-symbols-outlined text-headline-md">bolt</span></div>
      <div class="leading-tight"><h1 class="font-headline text-headline-sm text-light-primary">Mann Traders</h1><p class="font-label text-label-md text-light-on-surface-variant">Admin sign in</p></div>
    </div>
    <?php if ($error): ?><p role="alert" class="rounded border border-light-error bg-light-error-container text-light-on-error-container px-3 py-2 font-body text-body-sm"><?= e($error) ?></p><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label class="flex flex-col gap-1"><span class="font-label text-label-md text-light-on-surface-variant">Email</span>
      <input type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username" class="rounded border border-light-outline-variant px-3 py-2.5 focus:border-light-primary focus:ring-1 focus:ring-light-primary"></label>
    <div class="flex flex-col gap-1"><label for="admin-password" class="font-label text-label-md text-light-on-surface-variant">Password</label>
      <div class="relative"><input type="password" id="admin-password" name="password" required autocomplete="current-password" class="w-full rounded border border-light-outline-variant pl-3 pr-12 py-2.5 focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        <?php password_toggle('admin-password'); ?></div></div>
    <button class="w-full px-gutter-lg py-3 rounded bg-light-primary text-light-on-primary font-headline text-label-lg hover:opacity-90">Sign in</button>
    <p class="font-body text-body-sm text-light-on-surface-variant text-center">Authorised staff only.</p>
  </form>
</main><script src="/assets/js/password-toggle.js" defer></script></body></html>
