<?php
require_once __DIR__ . '/../../app/core/helpers.php';
require_once __DIR__ . '/../../app/core/catalog.php';
require_once __DIR__ . '/../../app/core/wishlist.php';
session_boot();
require_login();

$byId = array_column(catalog_products(), null, 'id');
$ids  = wishlist_ids();
$saved = array_values(array_filter(array_map(fn($id) => $byId[$id] ?? null, $ids)));
$hidden = count($ids) - count($saved);   // saved, but out of stock or no longer sold

$pageTitle = 'My Wishlist | Mann Traders';
include __DIR__ . '/../../views/partials/header.php';
?>
<main class="flex-1 max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin py-gutter-lg">
  <h1 class="font-headline text-headline-md md:text-headline-lg mb-gutter-lg">My Wishlist</h1>
  <?php if ($hidden): ?><p class="mb-gutter-md font-body text-body-md text-light-on-surface-variant"><?= $hidden === 1 ? '1 saved product is' : $hidden . ' saved products are' ?> currently unavailable and not shown.</p><?php endif; ?>
<?php if (!$saved): ?>
  <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-xl text-center">
    <span class="material-symbols-outlined text-light-outline" style="font-size:56px">favorite</span>
    <h2 class="font-headline text-headline-sm mt-2"><?= $hidden ? 'Nothing available right now' : 'Your wishlist is empty' ?></h2>
    <p class="text-light-on-surface-variant mt-1">Tap the heart on any product to save it here.</p>
    <a href="/products.php" class="inline-block mt-gutter-md px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90">Browse products</a>
  </div>
<?php else: ?>
  <div data-wishlist-page class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-gutter-md items-stretch"><?php foreach ($saved as $p) include __DIR__ . '/../../views/partials/product-card.php'; ?></div>
<?php endif; ?>
</main>
<?php include __DIR__ . '/../../views/partials/footer.php'; ?>
