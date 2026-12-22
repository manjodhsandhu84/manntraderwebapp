<?php
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/catalog.php';
session_boot();

// Only the order just placed in this browser session can be shown here.
$number = $_SESSION['last_order'] ?? '';
$order = null; $items = [];
if ($number && ($pdo = db())) {
    $st = $pdo->prepare('SELECT * FROM orders WHERE order_number = ?'); $st->execute([$number]); $order = $st->fetch() ?: null;
    if ($order) { $st = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?'); $st->execute([$order['id']]); $items = $st->fetchAll(); }
}
if (!$order) { header('Location: /'); exit; }

$pageTitle = 'Order placed | Mann Traders';
$focusedHeader = true;
include __DIR__ . '/../views/partials/header.php';
?>
<main class="flex-1 max-w-3xl w-full mx-auto px-gutter-md py-gutter-xl">
  <div class="bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-gutter-xl shadow-sm flex flex-col gap-gutter-md">
    <div class="flex items-center gap-gutter-sm text-success"><span class="material-symbols-outlined text-display-lg-mobile">check_circle</span>
      <h1 class="font-headline text-headline-md md:text-headline-lg text-light-on-surface">Order placed</h1></div>
    <p class="font-body text-body-lg">Thank you, <?= e($order['customer_name']) ?>. Your order number is <strong class="tabular-nums"><?= e($order['order_number']) ?></strong>. Save it to track your order. We will call you on <?= e($order['customer_mobile']) ?> to confirm.</p>

    <dl class="grid sm:grid-cols-2 gap-gutter-md border-y border-light-outline-variant py-gutter-md">
      <div><dt class="font-label text-label-md text-light-on-surface-variant">Delivery</dt><dd class="font-body text-body-md"><?= e($order['delivery_slot']) ?></dd></div>
      <div><dt class="font-label text-label-md text-light-on-surface-variant">Payment</dt><dd class="font-body text-body-md">Cash on Delivery, <?= money($order['total_amount']) ?> to pay</dd></div>
      <div class="sm:col-span-2"><dt class="font-label text-label-md text-light-on-surface-variant"><?= $order['delivery_method'] === 'pickup' ? 'Pickup from' : 'Delivering to' ?></dt>
        <dd class="font-body text-body-md"><?= $order['delivery_method'] === 'pickup' ? 'Mann Traders Showroom' : e($order['ship_address'] . ', ' . $order['ship_city'] . ', ' . $order['ship_state'] . ' - ' . $order['ship_pincode']) ?></dd></div>
    </dl>

    <div class="flex flex-col gap-gutter-sm">
      <?php foreach ($items as $i): ?>
        <div class="flex justify-between gap-gutter-sm"><span class="font-body text-body-md"><?= e($i['product_name']) ?> × <?= (int)$i['quantity'] ?></span><span class="font-label text-label-md tabular-nums"><?= money($i['line_total']) ?></span></div>
      <?php endforeach; ?>
      <div class="flex justify-between border-t border-light-outline-variant pt-gutter-sm"><span class="text-light-on-surface-variant">Delivery &amp; Installation</span><span class="tabular-nums"><?= $order['shipping_amount'] > 0 ? money($order['shipping_amount']) : 'FREE' ?></span></div>
      <div class="flex justify-between items-baseline"><span class="font-headline text-headline-sm">Total</span><span class="font-headline text-headline-md tabular-nums"><?= money($order['total_amount']) ?></span></div>
    </div>
    <div class="flex flex-wrap gap-gutter-sm">
    <a href="/account/order-detail.php?number=<?= e(urlencode($order['order_number'])) ?>" class="px-gutter-lg py-3 rounded border border-light-primary text-light-primary font-headline text-label-lg hover:bg-light-primary-container/40">Track this order</a>
    <a href="/products.php" class="self-start px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90">Continue shopping</a>
    </div>
  </div>
</main>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
