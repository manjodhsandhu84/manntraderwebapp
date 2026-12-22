<?php
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/catalog.php';
require_once __DIR__ . '/../app/core/cart.php';
require_once __DIR__ . '/../app/core/orders.php';
require_once __DIR__ . '/../app/core/auth.php';
require_once __DIR__ . '/../app/core/settings.php';
session_boot();
$user = require_login();   // ordering needs an account; guests are sent to login and brought back here

$lines    = cart_lines();
$slots    = delivery_options();
$subtotal = array_sum(array_column($lines, 'total'));
$feeHome  = shipping_fee($subtotal, false);
$dbReady  = db() !== null;

// Payment methods shown as in the design. Only Cash on Delivery is live until Razorpay is connected.
$payments = [
    'upi'        => ['icon' => 'qr_code_2',      'title' => 'UPI (GPay, PhonePe, Paytm)',            'sub' => 'Instant payment via UPI ID or QR', 'live' => false],
    'card'       => ['icon' => 'credit_card',    'title' => 'Credit / Debit Card',                   'sub' => 'Visa, Mastercard, RuPay',          'live' => false],
    'emi'        => ['icon' => 'calendar_month', 'title' => 'No-Cost EMI (Bank Cards)',              'sub' => $subtotal ? 'Starting ' . money(round($subtotal / 12)) . '/month for 12 months' : 'Split into 12 monthly payments', 'live' => false],
    'netbanking' => ['icon' => 'account_balance','title' => 'Net Banking',                           'sub' => 'SBI, HDFC, ICICI, Axis and more',  'live' => false],
    'cod'        => ['icon' => 'payments',       'title' => 'Cash / Pay on Delivery (COD)',          'sub' => 'Pay by cash or UPI when our delivery team arrives', 'live' => true],
];

if (!shows('emi_badges')) unset($payments['emi']);

$v = ['name' => $user['name'], 'mobile' => $user['mobile'], 'email' => $user['email'], 'address' => '', 'city' => '', 'state' => '', 'pincode' => ''];
$slotKey = 'home_am'; $payKey = 'cod';
$errors = []; $formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { $formError = 'Your session expired. Please try again.'; }
    foreach ($v as $k => $_) $v[$k] = trim(input_str($_POST, $k));
    $slotKey = input_str($_POST, 'slot');    if (!isset($slots[$slotKey]))   $slotKey = 'home_am';
    $payKey  = input_str($_POST, 'payment_method'); if (!isset($payments[$payKey])) $payKey = 'cod';

    $mobile = preg_replace('/^(\+?91)/', '', preg_replace('/[\s-]/', '', $v['mobile']));
    if (strlen($v['name']) < 2 || strlen($v['name']) > 120)         $errors['name'] = 'Enter your full name.';
    if (!preg_match('/^[6-9]\d{9}$/', $mobile))                      $errors['mobile'] = 'Enter a 10-digit mobile number.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 190) $errors['email'] = 'Enter a valid email address.';
    if (strlen($v['address']) < 5 || strlen($v['address']) > 255)    $errors['address'] = 'Enter your house number, street and area.';
    if (strlen($v['city']) < 2 || strlen($v['city']) > 100)          $errors['city'] = 'Enter your city.';
    if (!in_array($v['state'], indian_states(), true))               $errors['state'] = 'Select your state.';
    if (!preg_match('/^[1-9]\d{5}$/', $v['pincode']))                $errors['pincode'] = 'Enter a 6-digit PIN code.';
    elseif ($slots[$slotKey]['method'] === 'home' && !delivery_serves($v['pincode'])) $errors['pincode'] = 'We do not deliver to this PIN code yet. Choose Store Pickup instead.';
    if (!$payments[$payKey]['live'])                                 $errors['payment'] = 'This payment method is not available yet. Choose Cash on Delivery.';
    if (!$lines)                                                     $formError = 'Your cart is empty.';
    if (!$dbReady)                                                   $formError = 'Orders need the database. Import database/schema.sql and seed.sql, then set DB_USER and DB_PASS in .env.';

    if (!$errors && !$formError) {
        $cart = [];
        foreach ($lines as $l) $cart[$l['product']['id']] = $l['qty'];
        $v['mobile'] = $mobile;
        $res = place_order(db(), $v, $cart, $slots[$slotKey], $payKey);
        if ($res['ok']) {
            $_SESSION['cart'] = [];
            cart_save();
            $_SESSION['last_order'] = $res['order_number'];
            session_regenerate_id(true);
            header('Location: /order-success.php');
            exit;
        }
        $formError = $res['error'];
    }
}

$totalNow = $subtotal + ($slots[$slotKey]['method'] === 'pickup' ? 0 : $feeHome);
$pageTitle = 'Checkout | Mann Traders';
$focusedHeader = true;
include __DIR__ . '/../views/partials/header.php';

function field(string $name, string $label, array $v, array $errors, string $type = 'text', string $extra = ''): void { ?>
  <label class="flex flex-col gap-1 <?= $extra ?>">
    <span class="font-label text-label-md text-light-on-surface-variant"><?= e($label) ?></span>
    <input type="<?= $type ?>" name="<?= $name ?>" value="<?= e($v[$name]) ?>" required <?= isset($errors[$name]) ? 'aria-invalid="true"' : '' ?>
      class="rounded border <?= isset($errors[$name]) ? 'border-light-error' : 'border-light-outline-variant' ?> bg-light-surface-container-lowest px-3 py-2.5 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary">
    <?php if (isset($errors[$name])): ?><span class="font-body text-body-sm text-light-error"><?= e($errors[$name]) ?></span><?php endif; ?>
  </label>
<?php } ?>
<main class="flex-1 max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin py-gutter-lg">
  <h1 class="font-headline text-headline-md md:text-headline-lg mb-gutter-lg">Checkout</h1>

<?php if (!$lines): ?>
  <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-xl text-center">
    <span class="material-symbols-outlined text-light-outline" style="font-size:56px">shopping_cart</span>
    <h2 class="font-headline text-headline-sm mt-2">Your cart is empty</h2>
    <p class="text-light-on-surface-variant mt-1">Add a product to your cart to check out.</p>
    <a href="/products.php" class="inline-block mt-gutter-md px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90">Browse products</a>
  </div>
<?php else: ?>
  <?php if ($formError): ?><div role="alert" class="mb-gutter-lg rounded-md border border-light-error bg-light-error-container text-light-on-error-container px-gutter-md py-3 font-body text-body-md"><?= e($formError) ?></div><?php endif; ?>
  <?php if (!$dbReady && !$formError): ?><div class="mb-gutter-lg rounded-md border border-light-outline-variant bg-light-secondary-container text-light-on-secondary-container px-gutter-md py-3 font-body text-body-md">The database is not connected, so orders can't be placed yet. Import <code>database/schema.sql</code> and <code>seed.sql</code>, then set <code>DB_USER</code> and <code>DB_PASS</code> in <code>.env</code>.</div><?php endif; ?>

  <form method="post" action="/checkout.php" id="checkout-form" data-checkout data-subtotal="<?= (int)$subtotal ?>" data-fee="<?= $feeHome ?>" novalidate class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="lg:col-span-8 flex flex-col gap-gutter-lg">

      <section class="bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-gutter-lg shadow-sm flex flex-col gap-gutter-md">
        <div class="flex items-center gap-gutter-sm border-b border-light-outline-variant pb-gutter-sm">
          <span class="w-7 h-7 rounded-full bg-light-primary text-light-on-primary font-headline text-label-md flex items-center justify-center tabular-nums">1</span>
          <h2 class="font-headline text-headline-sm">Delivery &amp; Installation Address</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
          <?php field('name', 'Full name', $v, $errors); field('mobile', 'Mobile number', $v, $errors, 'tel'); field('email', 'Email address', $v, $errors, 'email', 'md:col-span-2'); field('address', 'House no., street, area', $v, $errors, 'text', 'md:col-span-2'); field('city', 'City', $v, $errors); ?>
          <label class="flex flex-col gap-1">
            <span class="font-label text-label-md text-light-on-surface-variant">State</span>
            <select name="state" required class="rounded border <?= isset($errors['state']) ? 'border-light-error' : 'border-light-outline-variant' ?> bg-light-surface-container-lowest px-3 py-2.5 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary">
              <option value="">Select state</option>
              <?php foreach (indian_states() as $s): ?><option <?= $v['state'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
            </select>
            <?php if (isset($errors['state'])): ?><span class="font-body text-body-sm text-light-error"><?= e($errors['state']) ?></span><?php endif; ?>
          </label>
          <?php field('pincode', 'PIN code', $v, $errors); ?>
        </div>
      </section>

      <section class="bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-gutter-lg shadow-sm flex flex-col gap-gutter-md">
        <div class="flex items-center gap-gutter-sm border-b border-light-outline-variant pb-gutter-sm">
          <span class="w-7 h-7 rounded-full bg-light-primary text-light-on-primary font-headline text-label-md flex items-center justify-center tabular-nums">2</span>
          <h2 class="font-headline text-headline-sm">Select Delivery &amp; Installation Slot</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-gutter-md">
          <?php foreach ($slots as $key => $s): $pick = $s['method'] === 'pickup'; $fee = shipping_fee($subtotal, $pick); ?>
            <label class="opt flex flex-col gap-1 p-gutter-md rounded-md bg-light-surface-container-lowest cursor-pointer">
              <div class="flex items-center justify-between"><span class="font-headline text-label-lg"><?= e($s['title']) ?></span>
                <input type="radio" name="slot" value="<?= $key ?>" data-method="<?= $s['method'] ?>" <?= $slotKey === $key ? 'checked' : '' ?> class="border-light-outline text-light-primary focus:ring-light-primary"></div>
              <span class="font-body text-body-sm text-light-on-surface-variant"><?= e($s['time']) ?></span>
              <span class="font-label text-label-sm <?= $fee ? 'text-light-on-surface-variant' : 'text-success' ?>"><?= $fee ? money($fee) . ' delivery' : 'Free' ?><?= $s['tag'] ? ' • ' . e($s['tag']) : '' ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-gutter-lg shadow-sm flex flex-col gap-gutter-md">
        <div class="flex items-center gap-gutter-sm border-b border-light-outline-variant pb-gutter-sm">
          <span class="w-7 h-7 rounded-full bg-light-primary text-light-on-primary font-headline text-label-md flex items-center justify-center tabular-nums">3</span>
          <h2 class="font-headline text-headline-sm">Payment Method</h2>
        </div>
        <?php if (isset($errors['payment'])): ?><p role="alert" class="font-body text-body-sm text-light-error"><?= e($errors['payment']) ?></p><?php endif; ?>
        <div class="flex flex-col gap-gutter-sm">
          <?php foreach ($payments as $key => $m): ?>
            <label class="opt flex items-center justify-between gap-gutter-sm p-gutter-md rounded-md bg-light-surface-container-lowest <?= $m['live'] ? 'cursor-pointer' : '' ?>">
              <div class="flex items-center gap-gutter-sm">
                <input type="radio" name="payment_method" value="<?= $key ?>" <?= $payKey === $key ? 'checked' : '' ?> <?= $m['live'] ? '' : 'disabled' ?> class="border-light-outline text-light-primary focus:ring-light-primary">
                <span class="material-symbols-outlined text-light-primary text-headline-sm"><?= $m['icon'] ?></span>
                <div><p class="font-headline text-label-lg"><?= e($m['title']) ?></p><p class="font-body text-body-sm text-light-on-surface-variant tabular-nums"><?= e($m['sub']) ?></p></div>
              </div>
              <?php if (!$m['live']): ?><span class="shrink-0 px-2 py-0.5 rounded bg-light-surface-container text-light-on-surface-variant font-label text-label-sm">Coming soon</span>
              <?php else: ?><span class="shrink-0 px-2 py-0.5 rounded bg-success text-on-success font-label text-label-sm">Available</span><?php endif; ?>
            </label>
          <?php endforeach; ?>
        </div>
      </section>
    </div>

    <aside class="lg:col-span-4 bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-gutter-lg shadow-sm flex flex-col gap-gutter-md lg:sticky lg:top-gutter-lg">
      <h2 class="font-headline text-headline-md border-b border-light-outline-variant pb-gutter-sm">Order Summary</h2>
      <div class="flex flex-col gap-gutter-sm border-b border-light-outline-variant pb-gutter-md">
        <?php foreach ($lines as $l): ?>
          <div class="flex items-center justify-between gap-gutter-sm">
            <span class="font-body text-body-sm"><?= e($l['product']['name']) ?> × <?= $l['qty'] ?></span>
            <span class="font-label text-label-md tabular-nums shrink-0"><?= money($l['total']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="flex flex-col gap-gutter-xs text-body-md border-b border-light-outline-variant pb-gutter-md">
        <div class="flex justify-between"><span class="text-light-on-surface-variant">Subtotal</span><span class="tabular-nums"><?= money($subtotal) ?></span></div>
        <div class="flex justify-between"><span class="text-light-on-surface-variant">Delivery &amp; Installation</span>
          <span id="fee-label" class="tabular-nums <?= ($slots[$slotKey]['method'] === 'pickup' || !$feeHome) ? 'text-success font-semibold' : '' ?>"><?= ($slots[$slotKey]['method'] === 'pickup' || !$feeHome) ? 'FREE' : money($feeHome) ?></span></div>
      </div>
      <div class="flex justify-between items-baseline"><span class="font-headline text-headline-sm">Total Amount</span><span id="total-label" class="font-headline text-headline-md tabular-nums"><?= money($totalNow) ?></span></div>
      <button type="submit" id="place-order" <?= $dbReady ? '' : 'disabled' ?> class="w-full inline-flex items-center justify-center gap-gutter-sm px-gutter-lg py-3.5 rounded bg-light-secondary text-light-on-secondary font-headline font-semibold hover:opacity-90 disabled:opacity-50 disabled:cursor-not-allowed">
        <span class="font-headline text-label-lg tabular-nums">Place Order • <span id="btn-total"><?= money($totalNow) ?></span></span></button>
      <p class="font-body text-body-sm text-light-on-surface-variant text-center">By placing your order, you agree to Mann Traders' warranty and return terms.</p>
    </aside>
  </form>
<?php endif; ?>
</main>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
