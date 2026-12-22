<?php
require_once __DIR__ . '/../../../app/core/admin_orders.php';
admin_session_boot();
$admin = require_admin(ORDER_ROLES);
$pdo = db(); if (!$pdo) exit('Database not connected.');

$id = (int)input_str($_GET, 'id');
if ($_SERVER['REQUEST_METHOD'] === 'POST') order_handle_post($pdo, $admin, '/admin/orders/view.php?id=' . (int)input_str($_POST, 'id'));

$st = $pdo->prepare('SELECT *, UNIX_TIMESTAMP(created_at) AS placed_ts FROM orders WHERE id = ?'); $st->execute([$id]);
if (!$o = $st->fetch()) { flash('That order was not found.', 'err'); header('Location: /admin/orders/index.php'); exit; }
$items = order_items($pdo, [$id])[$id] ?? [];
$st = $pdo->prepare('SELECT h.status, h.note, UNIX_TIMESTAMP(h.created_at) AS ts, a.name AS admin FROM order_status_history h LEFT JOIN admin_users a ON a.id = h.changed_by_admin_id WHERE h.order_id = ? ORDER BY h.id');
$st->execute([$id]); $history = $st->fetchAll();
$pickup = $o['delivery_method'] === 'pickup'; $new = $o['status'] === 'pending';
$next = order_next_action($o);

$title = 'Order ' . $o['order_number']; $navActive = 'orders';
include __DIR__ . '/../../../views/admin/header.php';
$card = 'bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md lg:p-gutter-lg';
$dt = 'font-label text-label-md text-light-on-surface-variant';
$hidden = fn(string $action) => '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="seen" value="' . e($o['status']) . '"><input type="hidden" name="action" value="' . $action . '">';
?>
<a href="/admin/orders/index.php" class="inline-flex items-center gap-1 font-label text-label-lg text-light-primary hover:underline mb-gutter-md"><span class="material-symbols-outlined text-body-lg">arrow_back</span>Orders</a>
<div class="flex flex-wrap items-start justify-between gap-gutter-sm mb-gutter-lg">
  <div><h1 class="font-headline text-headline-md md:text-headline-lg tabular-nums"><?= e($o['order_number']) ?></h1>
    <p class="font-body text-body-md text-light-on-surface-variant">Placed on <?= date('j M Y, g:i A', (int)$o['placed_ts']) ?></p></div>
  <span class="px-3 py-1.5 rounded-full font-label text-label-lg <?= order_status_class($o['status']) ?>"><?= e($new ? 'New order' : order_status_label($o['status'], $o['delivery_method'])) ?></span>
</div>
<div class="grid lg:grid-cols-3 gap-gutter-md items-start">
  <div class="lg:col-span-2 lg:order-1 order-2 flex flex-col gap-gutter-md min-w-0">
    <section class="<?= $card ?>">
      <h2 class="font-headline text-headline-sm mb-gutter-md">Products</h2>
      <div class="flex flex-col gap-gutter-md">
        <?php foreach ($items as $i): ?>
          <div class="flex gap-gutter-md"><?php include __DIR__ . '/../../../views/partials/order-item-photo.php'; ?>
            <div class="flex-1 min-w-0"><p class="font-label text-label-lg"><?= e($i['product_name']) ?></p>
              <p class="font-body text-body-sm text-light-on-surface-variant">Model: <?= e($i['model_number']) ?></p>
              <p class="font-body text-body-sm text-light-on-surface-variant tabular-nums"><?= money($i['unit_price']) ?> × <?= (int)$i['quantity'] ?></p></div>
            <p class="font-label text-label-lg tabular-nums"><?= money($i['line_total']) ?></p></div>
        <?php endforeach; ?>
      </div>
      <div class="mt-gutter-md pt-gutter-md border-t border-light-outline-variant flex flex-col gap-gutter-xs text-body-md">
        <div class="flex justify-between"><span class="text-light-on-surface-variant">Subtotal</span><span class="tabular-nums"><?= money($o['subtotal']) ?></span></div>
        <?php if ($o['discount_amount'] > 0): ?><div class="flex justify-between"><span class="text-light-on-surface-variant">Discount</span><span class="tabular-nums">− <?= money($o['discount_amount']) ?></span></div><?php endif; ?>
        <div class="flex justify-between"><span class="text-light-on-surface-variant">Delivery &amp; Installation</span><span class="tabular-nums"><?= $o['shipping_amount'] > 0 ? money($o['shipping_amount']) : 'FREE' ?></span></div>
        <div class="flex justify-between items-baseline pt-gutter-sm"><span class="font-headline text-headline-sm">Total</span><span class="font-headline text-headline-md tabular-nums"><?= money($o['total_amount']) ?></span></div>
      </div>
    </section>
    <section class="<?= $card ?>">
      <h2 class="font-headline text-headline-sm mb-gutter-md">Customer and <?= $pickup ? 'pickup' : 'delivery' ?></h2>
      <dl class="grid sm:grid-cols-2 gap-gutter-md font-body text-body-md" style="overflow-wrap:anywhere">
        <div><dt class="<?= $dt ?>">Name</dt><dd><?= e($o['customer_name']) ?></dd></div>
        <div><dt class="<?= $dt ?>">Mobile</dt><dd><a href="tel:<?= e($o['customer_mobile']) ?>" class="text-light-primary hover:underline tabular-nums"><?= e($o['customer_mobile']) ?></a></dd></div>
        <div><dt class="<?= $dt ?>">Email</dt><dd><?= e($o['customer_email']) ?></dd></div>
        <div><dt class="<?= $dt ?>"><?= $pickup ? 'Store pickup' : 'Delivery slot' ?></dt><dd><?= e(preg_replace('/^Store pickup: /', '', (string)$o['delivery_slot'])) ?></dd></div>
        <div class="sm:col-span-2"><dt class="<?= $dt ?>"><?= $pickup ? 'Customer address' : 'Deliver to' ?></dt><dd><?= e($o['ship_address'] . ', ' . $o['ship_city'] . ', ' . $o['ship_state'] . ' - ' . $o['ship_pincode']) ?></dd></div>
      </dl>
    </section>
  </div>

  <div class="lg:order-2 order-1 flex flex-col gap-gutter-md min-w-0">
    <?php if ($next || order_can_take_cash($o)): ?>
    <section class="<?= $card ?> flex flex-col gap-gutter-md">
      <h2 class="font-headline text-headline-sm"><?= $new ? 'Accept this order?' : 'Update order' ?></h2>
      <?php if ($next): ?><form method="post" action="/admin/orders/view.php"><?= $hidden('advance') ?>
        <button class="w-full px-gutter-md py-3 rounded font-headline text-label-lg hover:opacity-90 <?= $new ? 'bg-success text-on-success' : 'bg-light-primary text-light-on-primary' ?>"><?= e($next) ?></button></form><?php endif; ?>
      <?php if (order_can_take_cash($o)): ?><form method="post" action="/admin/orders/view.php" data-confirm="Record <?= e(money($o['total_amount'])) ?> cash as received?"><?= $hidden('cash') ?>
        <button class="w-full px-gutter-md py-3 rounded border border-light-primary text-light-primary font-headline text-label-lg hover:bg-light-primary-container/40">Cash received (<?= money($o['total_amount']) ?>)</button></form><?php endif; ?>
      <?php if (order_can_cancel($o)): $verb = $new ? 'Reject order' : 'Cancel order'; ?>
      <form id="reject" method="post" action="/admin/orders/view.php" data-confirm="<?= $verb ?>? This cannot be undone." class="flex flex-col gap-gutter-sm border-t border-light-outline-variant pt-gutter-md"><?= $hidden('cancel') ?>
        <label for="reason" class="<?= $dt ?>">Reason to <?= $new ? 'reject' : 'cancel' ?> (the customer will see this)</label>
        <select id="reason" name="reason" required data-reason class="w-full rounded border border-light-outline-variant px-3 py-2.5 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          <option value="">Choose a reason</option>
          <?php foreach (ORDER_CANCEL_REASONS as $r): ?><option value="<?= e($r) ?>"><?= e($r) ?></option><?php endforeach; ?>
          <option value="other">Other</option></select>
        <div data-reason-other class="flex flex-col gap-gutter-sm"><label for="reason-other" class="<?= $dt ?>">Type the reason</label>
          <textarea id="reason-other" name="reason_other" rows="3" maxlength="200" class="w-full rounded border border-light-outline-variant px-3 py-2.5 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary"></textarea></div>
        <button class="w-full px-gutter-md py-3 rounded border border-light-error text-light-error font-headline text-label-lg hover:bg-light-error-container"><?= $verb ?></button>
      </form><?php endif; ?>
    </section>
    <?php endif; ?>
    <section class="<?= $card ?>"><h2 class="font-headline text-headline-sm mb-gutter-sm">Payment</h2><p class="font-body text-body-md"><?= e(order_payment_text($o)) ?></p></section>
    <section class="<?= $card ?>">
      <h2 class="font-headline text-headline-sm mb-gutter-sm">History</h2>
      <ol class="flex flex-col gap-gutter-md font-body text-body-sm">
        <?php foreach (array_reverse($history) as $h): ?>
          <li style="overflow-wrap:anywhere"><p class="font-label text-label-lg"><?= e(order_status_label($h['status'], $o['delivery_method'])) ?></p>
            <?php if ($h['note'] && $h['status'] === 'cancelled'): ?><p>Reason: <?= e($h['note']) ?></p><?php endif; ?>
            <p class="text-light-on-surface-variant"><?= date('j M Y, g:i A', (int)$h['ts']) ?><?= $h['admin'] ? ' by ' . e($h['admin']) : '' ?></p></li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>
</div>
<?php include __DIR__ . '/../../../views/admin/footer.php'; ?>
