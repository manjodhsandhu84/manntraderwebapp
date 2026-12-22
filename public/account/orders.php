<?php
require_once __DIR__ . '/../../app/core/helpers.php';
require_once __DIR__ . '/../../app/core/catalog.php';
require_once __DIR__ . '/../../app/core/auth.php';
require_once __DIR__ . '/../../app/core/orders.php';
session_boot();
$me = require_login();

$total  = orders_count(db(), (int)$me['id']);
$pages  = max(1, (int)ceil($total / ORDERS_PER_PAGE));
$page   = max(1, min($pages, (int)input_str($_GET, 'page', '1')));
$orders = orders_for_user(db(), (int)$me['id'], $page);

$pageTitle = 'My Orders | Mann Traders';
include __DIR__ . '/../../views/partials/header.php';
$link = 'px-3 py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest font-label text-label-md hover:border-light-primary';
?>
<main class="flex-1 max-w-4xl w-full mx-auto px-gutter-md lg:px-page-margin py-gutter-lg">
  <h1 class="font-headline text-headline-md md:text-headline-lg mb-gutter-lg">My Orders</h1>
<?php if (!$orders): ?>
  <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-xl text-center">
    <span class="material-symbols-outlined text-light-outline" style="font-size:56px">package_2</span>
    <h2 class="font-headline text-headline-sm mt-2">You haven't placed any orders yet</h2>
    <p class="text-light-on-surface-variant mt-1">Your orders and their delivery status will show here.</p>
    <a href="/products.php" class="inline-block mt-gutter-md px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90">Start shopping</a>
  </div>
<?php else: ?>
  <ul class="flex flex-col gap-gutter-md">
    <?php foreach ($orders as $o): $url = '/account/order-detail.php?number=' . urlencode($o['order_number']); $more = count($o['items']) - 2; $act = in_array($o['status'], ['delivered', 'cancelled'], true) ? 'View details' : 'Track order'; ?>
      <li class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md shadow-sm p-gutter-md md:p-gutter-lg flex flex-col gap-gutter-md">
        <div class="flex flex-wrap items-start justify-between gap-gutter-sm">
          <div>
            <h2 class="font-headline text-label-lg tabular-nums"><?= e($o['order_number']) ?></h2>
            <p class="font-body text-body-sm text-light-on-surface-variant">Placed on <?= date('j M Y, g:i A', (int)$o['placed_ts']) ?></p>
          </div>
          <span class="px-2.5 py-1 rounded-full font-label text-label-md <?= order_status_class($o['status']) ?>"><?= e(order_status_label($o['status'], $o['delivery_method'])) ?></span>
        </div>
        <div class="flex flex-col gap-gutter-sm">
          <?php foreach (array_slice($o['items'], 0, 2) as $i): ?>
            <div class="flex items-center gap-gutter-md"><?php include __DIR__ . '/../../views/partials/order-item-photo.php'; ?>
              <div class="min-w-0"><p class="font-body text-body-md"><?= e($i['product_name']) ?></p><p class="font-body text-body-sm text-light-on-surface-variant">Qty <?= (int)$i['quantity'] ?></p></div></div>
          <?php endforeach; ?>
          <?php if ($more > 0): ?><p class="font-body text-body-sm text-light-on-surface-variant">and <?= $more ?> more <?= $more === 1 ? 'product' : 'products' ?></p><?php endif; ?>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-gutter-sm border-t border-light-outline-variant pt-gutter-md">
          <p class="font-body text-body-md">Total <strong class="font-headline text-headline-sm tabular-nums ml-1"><?= money($o['total_amount']) ?></strong></p>
          <a href="<?= e($url) ?>" aria-label="<?= $act ?>: <?= e($o['order_number']) ?>" class="px-gutter-md py-2.5 rounded border border-light-primary text-light-primary font-headline text-label-lg hover:bg-light-primary-container/40"><?= $act ?></a>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($pages > 1): ?>
    <nav aria-label="Pagination" class="mt-gutter-lg flex items-center justify-center gap-gutter-md">
      <?php if ($page > 1): ?><a href="/account/orders.php?page=<?= $page - 1 ?>" class="<?= $link ?>">Newer</a><?php endif; ?>
      <span class="font-body text-body-md text-light-on-surface-variant tabular-nums">Page <?= $page ?> of <?= $pages ?></span>
      <?php if ($page < $pages): ?><a href="/account/orders.php?page=<?= $page + 1 ?>" class="<?= $link ?>">Older</a><?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
</main>
<?php include __DIR__ . '/../../views/partials/footer.php'; ?>
