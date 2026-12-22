<?php
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/catalog.php';
session_boot();
$groups = category_groups();
$pageTitle = 'All Categories | Mann Traders';
include __DIR__ . '/../views/partials/header.php';
?>
<main class="flex-1 max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin py-gutter-lg">
  <h1 class="font-headline text-headline-md md:text-headline-lg mb-gutter-lg">All Categories</h1>
  <?php if (!$groups): ?><p class="font-body text-body-lg text-light-on-surface-variant">Products are being added. Please check back soon.</p><?php endif; ?>
  <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-gutter-md items-start">
    <?php foreach ($groups as $g): ?>
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md shadow-sm p-gutter-lg">
      <h2 class="flex items-center gap-gutter-sm font-headline text-headline-sm mb-gutter-sm"><span class="shrink-0 w-11 h-11 rounded-full bg-light-primary-container text-light-on-primary-container flex items-center justify-center"><span class="material-symbols-outlined" aria-hidden="true"><?= e($g['icon'] ?: 'devices') ?></span></span>
        <?php if ($g['slug']): ?><a href="/products.php?category=<?= e($g['slug']) ?>" class="hover:text-light-primary"><?= e($g['name']) ?></a><?php else: ?><?= e($g['name']) ?><?php endif; ?></h2>
      <ul class="font-body text-body-md"><?php foreach ($g['items'] as $c): ?><li><a href="/products.php?category=<?= e($c['slug']) ?>" class="flex justify-between gap-gutter-md py-2 hover:text-light-primary"><span><?= e($c['name']) ?></span><span class="text-light-on-surface-variant tabular-nums"><?= (int)$c['total'] ?><span class="sr-only"> <?= (int)$c['total'] === 1 ? 'product' : 'products' ?></span></span></a></li><?php endforeach; ?></ul>
    </section>
    <?php endforeach; ?>
  </div>
</main>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
