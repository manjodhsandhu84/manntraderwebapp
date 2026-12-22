<?php
require_once __DIR__ . '/../../../app/core/admin_orders.php';
admin_session_boot();
$admin = require_admin(ORDER_ROLES);
$pdo = db(); if (!$pdo) exit('Database not connected.');

$tabs = ['' => 'All', 'pending' => 'New', 'confirmed' => 'Accepted', 'processing' => 'Being prepared', 'shipped' => 'Out / ready', 'delivered' => 'Completed', 'cancelled' => 'Rejected / cancelled'];
$status = input_str($_GET, 'status'); if (!isset($tabs[$status])) $status = '';
$q = substr(trim(input_str($_GET, 'q')), 0, 80);
$page = max(1, (int)input_str($_GET, 'page', '1')); $per = 20;
$qs = fn(array $o = []) => '/admin/orders/index.php?' . http_build_query(array_filter(array_merge(['status' => $status, 'q' => $q, 'page' => $page], $o)));

if ($_SERVER['REQUEST_METHOD'] === 'POST') order_handle_post($pdo, $admin, $qs());

$search = '1=1'; $args = [];
if ($q !== '') { $search = '(order_number LIKE ? OR customer_name LIKE ? OR customer_mobile LIKE ?)'; $args = ["%$q%", "%$q%", "%$q%"]; }
$st = $pdo->prepare("SELECT status, COUNT(*) FROM orders WHERE $search GROUP BY status"); $st->execute($args);
$counts = $st->fetchAll(PDO::FETCH_KEY_PAIR); $counts[''] = array_sum($counts);
$total = (int)($counts[$status] ?? 0); $pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$where = $search; if ($status !== '') { $where .= ' AND status = ?'; $args[] = $status; }
$st = $pdo->prepare("SELECT *, UNIX_TIMESTAMP(created_at) AS placed_ts, (SELECT SUM(quantity) FROM order_items i WHERE i.order_id = orders.id) AS units
                     FROM orders WHERE $where ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($args); $rows = $st->fetchAll();

$title = 'Orders'; $navActive = 'orders';
include __DIR__ . '/../../../views/admin/header.php';
?>
<h1 class="font-headline text-headline-md md:text-headline-lg mb-gutter-lg">Orders</h1>
<nav aria-label="Order status" class="flex flex-wrap gap-gutter-sm mb-gutter-md">
  <?php foreach ($tabs as $k => $label): $on = $k === $status; ?>
    <a href="<?= e($qs(['status' => $k, 'page' => null])) ?>" <?= $on ? 'aria-current="page"' : '' ?> class="px-3 py-1.5 rounded-full border font-label text-label-md <?= $on ? 'bg-light-primary text-light-on-primary border-light-primary' : 'bg-light-surface-container-lowest border-light-outline-variant hover:border-light-primary' ?>"><?= e($label) ?> <span class="tabular-nums">(<?= (int)($counts[$k] ?? 0) ?>)</span></a>
  <?php endforeach; ?>
</nav>
<form method="get" class="flex flex-wrap gap-gutter-sm mb-gutter-md">
  <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
  <input type="search" name="q" value="<?= e($q) ?>" aria-label="Search orders" placeholder="Search order number, name or mobile" class="flex-1 min-w-[200px] rounded border border-light-outline-variant px-3 py-2 focus:border-light-primary focus:ring-1 focus:ring-light-primary">
  <button class="px-gutter-md py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest font-label text-label-lg hover:border-light-primary">Search</button>
</form>
<div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-x-auto">
  <table class="w-full text-left font-body text-body-sm">
    <thead class="bg-light-surface-container-low font-label text-label-md text-light-on-surface-variant"><tr>
      <th class="p-3">Order</th><th class="p-3">Customer</th><th class="p-3 text-right">Total</th><th class="p-3">Status</th><th class="p-3 text-right">Actions</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="5" class="p-gutter-xl text-center text-light-on-surface-variant"><?= $q !== '' || $status !== '' ? 'No orders match.' : 'No orders yet.' ?></td></tr><?php endif; ?>
    <?php foreach ($rows as $o): $url = '/admin/orders/view.php?id=' . (int)$o['id']; ?>
      <tr class="border-t border-light-outline-variant">
        <td class="p-3 whitespace-nowrap"><a href="<?= $url ?>" class="font-semibold tabular-nums hover:text-light-primary"><?= e($o['order_number']) ?></a><p class="text-light-on-surface-variant"><?= date('j M Y, g:i A', (int)$o['placed_ts']) ?></p></td>
        <td class="p-3"><?= e($o['customer_name']) ?><p class="text-light-on-surface-variant tabular-nums"><?= e($o['customer_mobile']) ?></p></td>
        <td class="p-3 text-right tabular-nums"><?= money($o['total_amount']) ?><p class="text-light-on-surface-variant"><?= (int)$o['units'] ?> <?= (int)$o['units'] === 1 ? 'item' : 'items' ?></p></td>
        <td class="p-3"><span class="inline-block whitespace-nowrap px-2 py-0.5 rounded font-label text-label-sm <?= order_status_class($o['status']) ?>"><?= e($o['status'] === 'pending' ? 'New' : order_status_label($o['status'], $o['delivery_method'])) ?></span></td>
        <td class="p-3"><div class="flex justify-end items-center gap-gutter-md">
          <?php if ($o['status'] === 'pending'): ?>
            <form method="post" action="<?= e($qs()) ?>"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="seen" value="pending"><input type="hidden" name="action" value="advance">
              <button aria-label="Accept <?= e($o['order_number']) ?>" class="px-3 py-1.5 rounded bg-success text-on-success font-label text-label-md hover:opacity-90">Accept</button></form>
            <a href="<?= $url ?>#reject" aria-label="Reject <?= e($o['order_number']) ?>" class="font-label text-label-md text-light-error hover:underline">Reject</a>
          <?php endif; ?>
          <a href="<?= $url ?>" aria-label="View <?= e($o['order_number']) ?>" class="font-label text-label-md text-light-primary hover:underline">View</a></div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php if ($pages > 1): ?>
<nav class="flex justify-center items-center gap-gutter-md mt-gutter-md font-label text-label-md" aria-label="Pagination">
  <?php if ($page > 1): ?><a href="<?= e($qs(['page' => $page - 1])) ?>" class="text-light-primary hover:underline">Newer</a><?php endif; ?>
  <span class="tabular-nums">Page <?= $page ?> of <?= $pages ?></span>
  <?php if ($page < $pages): ?><a href="<?= e($qs(['page' => $page + 1])) ?>" class="text-light-primary hover:underline">Older</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php include __DIR__ . '/../../../views/admin/footer.php'; ?>
