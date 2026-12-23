<?php
/** Expects: $admin (array), $title (string), $navActive (string). */
$newOrders = ($pdo = db()) ? (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn() : 0;
$newReviews = $pdo ? (int)$pdo->query('SELECT COUNT(*) FROM reviews WHERE is_approved = 0')->fetchColumn() : 0;
$badges = ['orders' => $newOrders, 'reviews' => $newReviews];
$nav = [
  'dashboard' => ['/admin/index.php', 'dashboard', 'Dashboard', true],
  'products'  => ['/admin/products/index.php', 'inventory_2', 'Products', true],
  'add'       => ['/admin/products/form.php', 'add_box', 'Add Product', true],
  'banners'   => ['/admin/banners/index.php', 'view_carousel', 'Banners', true],
  'catalog'   => ['/admin/catalog/index.php', 'category', 'Brands & Categories', true],
  'orders'    => ['/admin/orders/index.php', 'receipt_long', 'Orders', true],
  'reviews'   => ['/admin/reviews/index.php', 'reviews', 'Reviews', true],
  'settings'  => ['/admin/settings/index.php', 'settings', 'Settings', true],
  'customers' => ['#', 'group', 'Customers', false],
];
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> | Mann Traders Admin</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script src="/assets/js/tailwind-config.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Commissioner:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased">
<div class="min-h-screen lg:flex">
  <aside class="lg:w-64 lg:h-screen lg:sticky lg:top-0 lg:self-start bg-light-primary text-light-on-primary flex lg:flex-col shrink-0">
    <div class="px-gutter-md py-4 flex items-center gap-gutter-sm lg:border-b lg:border-white/15">
      <div class="w-9 h-9 rounded bg-light-surface-container-lowest text-light-primary flex items-center justify-center"><span class="material-symbols-outlined text-headline-sm">bolt</span></div>
      <div class="leading-tight"><p class="font-headline text-label-lg">Mann Traders</p><p class="font-label text-label-sm text-light-primary-container">Admin Panel</p></div>
    </div>
    <nav aria-label="Admin" class="relative flex lg:flex-col gap-1 p-2 lg:p-gutter-sm overflow-x-auto lg:overflow-x-hidden lg:overflow-y-auto lg:flex-1 lg:min-h-0 no-scrollbar">
      <?php foreach ($nav as $key => [$href, $icon, $label, $live]): $on = $key === $navActive; ?>
        <?php if ($live): ?>
          <a href="<?= $href ?>" <?= $on ? 'aria-current="page"' : '' ?> class="flex items-center gap-gutter-sm px-3 py-2.5 rounded whitespace-nowrap font-label text-label-lg <?= $on ? 'bg-white/20' : 'hover:bg-white/10' ?>"><span class="material-symbols-outlined text-headline-sm"><?= $icon ?></span><?= e($label) ?><?php if (!empty($badges[$key])): ?><span class="lg:ml-auto min-w-[20px] px-1.5 rounded-full bg-light-secondary text-light-on-secondary text-label-sm text-center leading-5 tabular-nums"><?= $badges[$key] ?><span class="sr-only"> new</span></span><?php endif; ?></a>
        <?php else: ?>
          <span class="flex items-center gap-gutter-sm px-3 py-2.5 rounded whitespace-nowrap font-label text-label-lg opacity-50 cursor-not-allowed" title="Coming soon"><span class="material-symbols-outlined text-headline-sm"><?= $icon ?></span><?= e($label) ?><span class="hidden lg:inline ml-auto text-label-sm">Soon</span></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="hidden lg:block mt-auto p-gutter-md border-t border-white/15">
      <p class="font-label text-label-md"><?= e($admin['name']) ?></p>
      <p class="font-body text-body-sm text-light-primary-container"><?= e(ucwords(str_replace('_', ' ', $admin['role']))) ?></p>
      <form method="post" action="/admin/logout.php" class="mt-gutter-sm"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button class="inline-flex items-center gap-1 font-label text-label-md hover:underline"><span class="material-symbols-outlined text-body-lg">logout</span>Sign out</button></form>
    </div>
  </aside>
  <div class="flex-1 min-w-0">
    <header class="lg:hidden flex justify-between items-center px-gutter-md py-2 bg-light-surface-container-lowest border-b border-light-outline-variant">
      <span class="font-label text-label-md"><?= e($admin['name']) ?></span>
      <form method="post" action="/admin/logout.php"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button class="font-label text-label-md text-light-primary">Sign out</button></form>
    </header>
    <main class="p-gutter-md lg:p-gutter-xl max-w-6xl">
      <?php if ($f = flash()): ?><div role="status" class="mb-gutter-md rounded-md border px-gutter-md py-3 font-body text-body-md <?= $f[1] === 'ok' ? 'border-success bg-light-surface-container-lowest text-success' : 'border-light-error bg-light-error-container text-light-on-error-container' ?>"><?= e($f[0]) ?></div><?php endif; ?>
