<?php
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/catalog.php';
require_once __DIR__ . '/../app/core/cart.php';
session_boot();

// Update or remove a line, then redirect so a refresh never repeats the action.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (csrf_check($_POST['csrf'] ?? null)) {
        $id = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $p  = $id ? find_product($id) : null;
        if ($p && isset($_SESSION['cart'][$id])) {
            $qty = (int)($_POST['qty'] ?? 0);
            if (($_POST['action'] ?? '') === 'remove' || $qty < 1) unset($_SESSION['cart'][$id]);
            else $_SESSION['cart'][$id] = min(max_qty($p), $qty);
            cart_save();   // keep the account's saved cart in step
        }
    }
    header('Location: /cart.php');
    exit;
}

$lines    = cart_lines();
$items    = array_sum(array_column($lines, 'qty'));
$mrpTotal = array_sum(array_map(fn($l) => $l['product']['mrp'] * $l['qty'], $lines));
$subtotal = array_sum(array_column($lines, 'total'));
$savings  = max(0, $mrpTotal - $subtotal);
$freeMin  = (int)cfg('FREE_DELIVERY_MIN', 10000);
$fee      = shipping_fee($subtotal, false);
$total    = $subtotal + $fee;

$pageTitle = 'Shopping Cart | Mann Traders';
include __DIR__ . '/../views/partials/header.php';
?>
<main class="flex-1 max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin py-gutter-lg">
  <h1 class="font-headline text-headline-md md:text-headline-lg mb-gutter-lg">Shopping Cart<?= $items ? ' <span class="text-light-on-surface-variant text-headline-sm">(' . $items . ($items === 1 ? ' item' : ' items') . ')</span>' : '' ?></h1>

<?php if (!$lines): ?>
  <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-xl text-center">
    <span class="material-symbols-outlined text-light-outline" style="font-size:56px">shopping_cart</span>
    <h2 class="font-headline text-headline-sm mt-2">Your cart is empty</h2>
    <p class="text-light-on-surface-variant mt-1">Browse our appliances and add what you like.</p>
    <a href="/products.php" class="inline-block mt-gutter-md px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90">Continue shopping</a>
  </div>
<?php else: ?>
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
    <section aria-label="Cart items" class="lg:col-span-8 flex flex-col gap-gutter-md">
      <?php foreach ($lines as $l): $p = $l['product']; $off = discount_pct($p['mrp'], $p['price']); $cap = max_qty($p); ?>
        <article class="bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-gutter-md shadow-sm flex flex-col sm:flex-row gap-gutter-md">
          <a href="/product.php?slug=<?= e($p['slug']) ?>" class="shrink-0 w-full sm:w-32 h-32 rounded bg-light-surface-container-low flex items-center justify-center overflow-hidden" aria-label="<?= e($p['name']) ?>">
            <?php if (!empty($p['image'])): ?><img src="<?= e(asset($p['image'])) ?>" alt="" class="w-full h-full object-contain p-2">
            <?php else: ?><span class="material-symbols-outlined text-light-outline-variant" style="font-size:56px"><?= e(category_icon($p['category_slug'])) ?></span><?php endif; ?>
          </a>
          <div class="flex-1 flex flex-col gap-gutter-sm">
            <div class="flex justify-between gap-gutter-md">
              <div class="flex flex-col gap-0.5">
                <span class="font-label text-label-sm text-light-primary uppercase"><?= e($p['brand']) ?></span>
                <a href="/product.php?slug=<?= e($p['slug']) ?>" class="font-headline text-label-lg hover:text-light-primary"><?= e($p['name']) ?></a>
                <span class="font-body text-body-sm text-light-on-surface-variant">Model: <?= e($p['model']) ?></span>
              </div>
              <div class="text-right shrink-0">
                <p class="font-headline text-headline-sm tabular-nums"><?= money($l['total']) ?></p>
                <?php if ($off): ?><p class="font-body text-body-sm text-light-on-surface-variant line-through tabular-nums"><?= money($p['mrp'] * $l['qty']) ?></p><?php endif; ?>
              </div>
            </div>
            <div class="flex items-center gap-gutter-sm font-body text-body-sm">
              <span class="tabular-nums"><?= money($p['price']) ?> each</span>
              <?php if ($off): ?><span class="px-2 py-0.5 rounded-full bg-light-secondary text-light-on-secondary font-label text-label-sm tabular-nums"><?= $off ?>% OFF</span><?php endif; ?>
            </div>
            <div class="mt-auto flex flex-wrap items-center justify-between gap-gutter-sm">
              <form method="post" action="/cart.php" class="inline-flex items-center rounded border border-light-outline-variant">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <button name="qty" value="<?= $l['qty'] - 1 ?>" <?= $l['qty'] <= 1 ? 'disabled' : '' ?> aria-label="Decrease quantity" class="w-9 h-9 flex items-center justify-center hover:bg-light-surface-container disabled:opacity-40 disabled:cursor-not-allowed"><span class="material-symbols-outlined text-body-lg">remove</span></button>
                <span class="w-10 text-center font-label text-label-lg tabular-nums" aria-live="polite"><?= $l['qty'] ?></span>
                <button name="qty" value="<?= $l['qty'] + 1 ?>" <?= $l['qty'] >= $cap ? 'disabled' : '' ?> aria-label="Increase quantity" class="w-9 h-9 flex items-center justify-center hover:bg-light-surface-container disabled:opacity-40 disabled:cursor-not-allowed"><span class="material-symbols-outlined text-body-lg">add</span></button>
              </form>
              <form method="post" action="/cart.php">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="remove">
                <button class="inline-flex items-center gap-1 font-label text-label-md text-light-error hover:underline"><span class="material-symbols-outlined text-body-lg">delete</span>Remove</button>
              </form>
            </div>
            <?php if ($l['qty'] >= $cap): ?><p class="font-body text-body-sm text-light-on-surface-variant"><?= $cap < 10 ? 'Only ' . $cap . ' in stock.' : 'Maximum 10 per order.' ?></p><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
      <a href="/products.php" class="inline-flex items-center gap-1 font-label text-label-lg text-light-primary hover:underline self-start"><span class="material-symbols-outlined text-body-lg">arrow_back</span>Continue shopping</a>
    </section>

    <aside class="lg:col-span-4 bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-gutter-lg shadow-sm flex flex-col gap-gutter-md lg:sticky lg:top-40">
      <h2 class="font-headline text-headline-md border-b border-light-outline-variant pb-gutter-sm">Price Details</h2>
      <?php if ($fee > 0): ?>
        <p class="rounded bg-light-secondary-container text-light-on-secondary-container px-3 py-2 font-body text-body-sm tabular-nums">Add <?= money($freeMin - $subtotal) ?> more to get free delivery &amp; installation.</p>
      <?php endif; ?>
      <div class="flex flex-col gap-gutter-xs text-body-md border-b border-light-outline-variant pb-gutter-md">
        <div class="flex justify-between"><span class="text-light-on-surface-variant">Price (<?= $items ?> <?= $items === 1 ? 'item' : 'items' ?>)</span><span class="tabular-nums"><?= money($mrpTotal) ?></span></div>
        <?php if ($savings): ?><div class="flex justify-between"><span class="text-light-on-surface-variant">Discount</span><span class="text-success font-semibold tabular-nums">− <?= money($savings) ?></span></div><?php endif; ?>
        <div class="flex justify-between"><span class="text-light-on-surface-variant">Subtotal</span><span class="tabular-nums"><?= money($subtotal) ?></span></div>
        <div class="flex justify-between"><span class="text-light-on-surface-variant">Delivery &amp; Installation</span>
          <span class="tabular-nums <?= $fee ? '' : 'text-success font-semibold' ?>"><?= $fee ? money($fee) : 'FREE' ?></span></div>
      </div>
      <div class="flex justify-between items-baseline"><span class="font-headline text-headline-sm">Total Amount</span><span class="font-headline text-headline-md tabular-nums"><?= money($total) ?></span></div>
      <?php if ($savings): ?><p class="font-label text-label-md text-success tabular-nums">You will save <?= money($savings) ?> on this order</p><?php endif; ?>
      <a href="/checkout.php" class="w-full inline-flex items-center justify-center gap-gutter-sm px-gutter-lg py-3.5 rounded bg-light-secondary text-light-on-secondary font-headline font-semibold hover:opacity-90">
        <span class="font-headline text-label-lg">Proceed to Checkout</span><span class="material-symbols-outlined text-body-lg">arrow_forward</span></a>
      <p class="font-body text-body-sm text-light-on-surface-variant text-center">Store pickup is always free. You can choose it at checkout.</p>
    </aside>
  </div>
<?php endif; ?>
</main>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
