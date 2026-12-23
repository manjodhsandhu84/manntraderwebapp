<?php
require_once __DIR__ . '/../../app/core/admin_orders.php';
admin_session_boot();
$admin = require_admin();
$pdo = db();
if (!$pdo) { exit('Database not connected.'); }

$one = fn($sql) => $pdo->query($sql)->fetchColumn();
$stats = [
  ['inventory_2', 'Products',        (int)$one('SELECT COUNT(*) FROM products')],
  ['category',    'Categories',      (int)$one('SELECT COUNT(*) FROM categories')],
  ['group',       'Customers',       (int)$one('SELECT COUNT(*) FROM users')],
  ['receipt_long','Orders',          (int)$one('SELECT COUNT(*) FROM orders')],
  ['payments',    'Total sales',     money((float)$one("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status <> 'cancelled'"))],
  ['pending_actions','Pending orders',(int)$one("SELECT COUNT(*) FROM orders WHERE status = 'pending'")],
];
$recent = $pdo->query('SELECT id, order_number, customer_name, total_amount, status, delivery_method FROM orders ORDER BY id DESC LIMIT 5')->fetchAll();
$low = $pdo->query('SELECT id, name, stock_qty FROM products WHERE stock_qty <= low_stock_threshold ORDER BY stock_qty LIMIT 5')->fetchAll();

$title = 'Dashboard'; $navActive = 'dashboard';
include __DIR__ . '/../../views/admin/header.php';
?>
<h1 class="font-headline text-headline-md md:text-headline-lg mb-gutter-lg">Dashboard</h1>
<div class="grid grid-cols-2 lg:grid-cols-3 gap-gutter-md mb-gutter-lg">
  <?php foreach ($stats as [$ic, $label, $val]): ?>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md flex items-center gap-gutter-md">
      <span class="w-11 h-11 rounded-full bg-light-primary-container text-light-on-primary-container flex items-center justify-center"><span class="material-symbols-outlined"><?= $ic ?></span></span>
      <div><p class="font-label text-label-md text-light-on-surface-variant"><?= e($label) ?></p><p class="font-headline text-headline-sm tabular-nums"><?= e($val) ?></p></div>
    </div>
  <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../../views/admin/sales.php'; ?>
<div class="grid lg:grid-cols-2 gap-gutter-lg">
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md">
    <h2 class="font-headline text-label-lg mb-gutter-sm">Recent orders</h2>
    <?php if (!$recent): ?><p class="font-body text-body-sm text-light-on-surface-variant">No orders yet.</p><?php endif; ?>
    <?php foreach ($recent as $o): ?>
      <div class="flex justify-between gap-gutter-sm py-2 border-t border-light-outline-variant first:border-0 font-body text-body-sm">
        <span><?php if (in_array($admin['role'], ORDER_ROLES, true)): ?><a href="/admin/orders/view.php?id=<?= (int)$o['id'] ?>" class="tabular-nums font-semibold hover:text-light-primary"><?= e($o['order_number']) ?></a><?php else: ?><span class="tabular-nums font-semibold"><?= e($o['order_number']) ?></span><?php endif; ?> · <?= e($o['customer_name']) ?></span>
        <span class="tabular-nums"><?= money($o['total_amount']) ?> · <?= e($o['status'] === 'pending' ? 'New' : order_status_label($o['status'], $o['delivery_method'])) ?></span></div>
    <?php endforeach; ?>
  </section>
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md">
    <h2 class="font-headline text-label-lg mb-gutter-sm">Low stock</h2>
    <?php if (!$low): ?><p class="font-body text-body-sm text-light-on-surface-variant">All products are well stocked.</p><?php endif; ?>
    <?php foreach ($low as $p): ?>
      <div class="flex justify-between gap-gutter-sm py-2 border-t border-light-outline-variant first:border-0 font-body text-body-sm">
        <a href="/admin/products/form.php?id=<?= (int)$p['id'] ?>" class="hover:text-light-primary"><?= e($p['name']) ?></a>
        <span class="tabular-nums <?= $p['stock_qty'] == 0 ? 'text-light-error font-semibold' : '' ?>"><?= (int)$p['stock_qty'] ?> left</span></div>
    <?php endforeach; ?>
  </section>
</div>
<?php include __DIR__ . '/../../views/admin/footer.php'; ?>
