<?php
require_once __DIR__ . '/../../app/core/helpers.php';
require_once __DIR__ . '/../../app/core/catalog.php';
require_once __DIR__ . '/../../app/core/auth.php';
require_once __DIR__ . '/../../app/core/orders.php';
session_boot();
$me = require_login();

$o = order_for_user(db(), (int)$me['id'], input_str($_GET, 'number'));
if (!$o) http_response_code(404);

$pageTitle = ($o ? 'Order ' . $o['order_number'] : 'Order not found') . ' | Mann Traders';
include __DIR__ . '/../../views/partials/header.php';
$card = 'bg-light-surface-container-lowest border border-light-outline-variant rounded-md shadow-sm p-gutter-md md:p-gutter-lg';
$dt = 'font-label text-label-md text-light-on-surface-variant';
?>
<main class="flex-1 max-w-4xl w-full mx-auto px-gutter-md lg:px-page-margin py-gutter-lg">
  <a href="/account/orders.php" class="inline-flex items-center gap-1 font-label text-label-lg text-light-primary hover:underline mb-gutter-md"><span class="material-symbols-outlined text-body-lg">arrow_back</span>My Orders</a>
<?php if (!$o): ?>
  <div class="<?= $card ?> text-center">
    <h1 class="font-headline text-headline-md">We couldn't find that order</h1>
    <p class="text-light-on-surface-variant mt-1">Check the order number, or pick the order from your list.</p>
  </div>
<?php else: $pickup = $o['delivery_method'] === 'pickup'; ?>
  <div class="flex flex-wrap items-start justify-between gap-gutter-sm mb-gutter-lg">
    <div>
      <h1 class="font-headline text-headline-md md:text-headline-lg tabular-nums">Order <?= e($o['order_number']) ?></h1>
      <p class="font-body text-body-md text-light-on-surface-variant">Placed on <?= date('j M Y, g:i A', (int)$o['placed_ts']) ?></p>
    </div>
    <span class="px-3 py-1.5 rounded-full font-label text-label-lg <?= order_status_class($o['status']) ?>"><?= e(order_status_label($o['status'], $o['delivery_method'])) ?></span>
  </div>

  <div class="grid md:grid-cols-5 gap-gutter-md items-start">
    <section class="<?= $card ?> md:col-span-2">
      <h2 class="font-headline text-headline-sm mb-gutter-md">Order status</h2>
      <ol>
        <?php $steps = order_timeline($o); foreach ($steps as $n => $s):
          $icon = ['done' => 'check_circle', 'current' => 'radio_button_checked', 'todo' => 'radio_button_unchecked', 'cancelled' => 'cancel'][$s['state']];
          $tone = ['done' => 'text-success', 'current' => 'text-light-primary', 'todo' => 'text-light-outline-variant', 'cancelled' => 'text-light-error'][$s['state']]; ?>
          <li class="flex gap-gutter-md" <?= $s['state'] === 'current' ? 'aria-current="step"' : '' ?>>
            <div class="flex flex-col items-center"><span class="material-symbols-outlined text-headline-md <?= $tone ?>" aria-hidden="true"><?= $icon ?></span>
              <?php if ($n < count($steps) - 1): ?><span class="flex-1 w-0.5 my-1 <?= $s['state'] === 'done' ? 'bg-success' : 'bg-light-outline-variant' ?>"></span><?php endif; ?></div>
            <div class="<?= $n < count($steps) - 1 ? 'pb-gutter-lg' : '' ?>">
              <p class="font-label text-label-lg <?= $s['state'] === 'todo' ? 'text-light-on-surface-variant' : '' ?>"><?= e($s['label']) ?><?= $s['state'] === 'todo' ? '<span class="sr-only"> (not yet)</span>' : '' ?></p>
              <?php if (!empty($s['note'])): ?><p class="font-body text-body-md" style="overflow-wrap:anywhere">Reason: <?= e($s['note']) ?></p><?php endif; ?>
              <?php if ($s['ts']): ?><p class="font-body text-body-sm text-light-on-surface-variant"><?= date('j M Y, g:i A', $s['ts']) ?></p><?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>

    <div class="md:col-span-3 flex flex-col gap-gutter-md">
      <section class="<?= $card ?>">
        <h2 class="font-headline text-headline-sm mb-gutter-md">Products</h2>
        <div class="flex flex-col gap-gutter-md">
          <?php foreach ($o['items'] as $i): ?>
            <div class="flex gap-gutter-md"><?php include __DIR__ . '/../../views/partials/order-item-photo.php'; ?>
              <div class="flex-1 min-w-0"><p class="font-label text-label-lg"><?= e($i['product_name']) ?></p>
                <p class="font-body text-body-sm text-light-on-surface-variant">Model: <?= e($i['model_number']) ?></p>
                <p class="font-body text-body-sm text-light-on-surface-variant tabular-nums"><?= money($i['unit_price']) ?> × <?= (int)$i['quantity'] ?></p></div>
              <p class="font-label text-label-lg tabular-nums"><?= money($i['line_total']) ?></p></div>
          <?php endforeach; ?>
        </div>
        <div class="mt-gutter-md pt-gutter-md border-t border-light-outline-variant flex flex-col gap-gutter-xs text-body-md">
          <div class="flex justify-between"><span class="text-light-on-surface-variant">Subtotal</span><span class="tabular-nums"><?= money($o['subtotal']) ?></span></div>
          <?php if ($o['discount_amount'] > 0): ?><div class="flex justify-between"><span class="text-light-on-surface-variant">Discount</span><span class="text-success tabular-nums">− <?= money($o['discount_amount']) ?></span></div><?php endif; ?>
          <div class="flex justify-between"><span class="text-light-on-surface-variant">Delivery &amp; Installation</span><span class="tabular-nums"><?= $o['shipping_amount'] > 0 ? money($o['shipping_amount']) : 'FREE' ?></span></div>
          <div class="flex justify-between items-baseline pt-gutter-sm"><span class="font-headline text-headline-sm">Total</span><span class="font-headline text-headline-md tabular-nums"><?= money($o['total_amount']) ?></span></div>
        </div>
      </section>

      <section class="<?= $card ?>">
        <h2 class="font-headline text-headline-sm mb-gutter-md"><?= $pickup ? 'Pickup' : 'Delivery' ?> and payment</h2>
        <dl class="flex flex-col gap-gutter-md font-body text-body-md">
          <div><dt class="<?= $dt ?>"><?= $pickup ? 'Pickup from' : 'Delivering to' ?></dt>
            <dd style="overflow-wrap:anywhere"><?= $pickup ? e(store_address()) . '<br><a href="' . e(store_map_url()) . '" target="_blank" rel="noopener" class="text-light-primary hover:underline">Get directions</a>' : e($o['customer_name']) . '<br>' . e($o['ship_address'] . ', ' . $o['ship_city'] . ', ' . $o['ship_state'] . ' - ' . $o['ship_pincode']) ?></dd></div>
          <div><dt class="<?= $dt ?>">Contact number</dt><dd class="tabular-nums"><?= e($o['customer_mobile']) ?></dd></div>
          <?php if ($o['delivery_slot']): ?><div><dt class="<?= $dt ?>">Chosen slot</dt><dd><?= e(preg_replace('/^Store pickup: /', '', $o['delivery_slot'])) ?></dd></div><?php endif; ?>
          <div><dt class="<?= $dt ?>">Payment</dt><dd><?= e(order_payment_text($o)) ?></dd></div>
        </dl>
      </section>
      <p class="font-body text-body-md text-light-on-surface-variant"><?= in_array($o['status'], ['delivered', 'cancelled'], true) ? 'Need help with this order?' : 'Need to change or cancel this order?' ?> Call us on <a href="tel:<?= e(preg_replace('/[^+\d]/', '', $phone)) ?>" class="font-semibold text-light-primary hover:underline"><?= e($phone) ?></a>.</p>
    </div>
  </div>
<?php endif; ?>
</main>
<?php include __DIR__ . '/../../views/partials/footer.php'; ?>
