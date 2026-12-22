<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/catalog.php';

// Cart lines built from the session cart (ids + quantities only). Prices always come from the catalog.
function cart_lines(): array {
    session_boot();
    $lines = [];
    foreach ($_SESSION['cart'] ?? [] as $id => $qty) {
        $p = find_product((int)$id);
        if (!$p) { unset($_SESSION['cart'][$id]); continue; }
        $qty = max(1, min(10, (int)$qty));
        $lines[] = ['product' => $p, 'qty' => $qty, 'total' => $p['price'] * $qty];
    }
    return $lines;
}

// Most of one product a customer can order: 10, or fewer when stock is low.
function max_qty(array $p): int { return max(1, min(10, (int)($p['stock'] ?? 10))); }

// ---- Saved carts for signed-in customers (carts / cart_items tables) ----
// The session cart stays the working copy; it is written to the account after every change
// and read back (merged) on login, so the cart survives logout and works across devices.

function cart_save(): void {
    session_boot();
    $uid = (int)($_SESSION['user_id'] ?? 0);
    if (!$uid || !($pdo = db())) return;
    try {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO carts (user_id) VALUES (?) ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP')->execute([$uid]);
        $st = $pdo->prepare('SELECT id FROM carts WHERE user_id = ?'); $st->execute([$uid]);
        $cartId = (int)$st->fetchColumn();
        $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([$cartId]);
        $ins = $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?,?,?)');
        foreach ($_SESSION['cart'] ?? [] as $pid => $qty) $ins->execute([$cartId, (int)$pid, max(1, min(10, (int)$qty))]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('cart_save failed: ' . $e->getMessage());
    }
}

function cart_merge_saved(int $userId): void {
    session_boot();
    if (!($pdo = db())) return;
    try {
        $st = $pdo->prepare('SELECT ci.product_id, ci.quantity FROM cart_items ci JOIN carts c ON c.id = ci.cart_id WHERE c.user_id = ?');
        $st->execute([$userId]);
        foreach ($st->fetchAll() as $r) {
            $pid = (int)$r['product_id'];
            $_SESSION['cart'][$pid] = min(10, max((int)($_SESSION['cart'][$pid] ?? 0), (int)$r['quantity']));
        }
    } catch (Throwable $e) { error_log('cart_merge_saved failed: ' . $e->getMessage()); }
    cart_save();
}

function shipping_fee(float $subtotal, bool $pickup): int {
    if ($pickup) return 0;
    return $subtotal >= (int)cfg('FREE_DELIVERY_MIN', 10000) ? 0 : (int)cfg('DELIVERY_FEE', 499);
}

// Whether home delivery reaches a pincode. DELIVERY_PINCODES in .env lists the pincodes, or the first digits of them,
// separated by commas (147,1410,140001). When it is empty every pincode is accepted.
function delivery_serves(string $pincode): bool {
    $list = array_filter(array_map('trim', explode(',', (string)cfg('DELIVERY_PINCODES', ''))), 'ctype_digit');
    foreach ($list as $start) if (str_starts_with($pincode, $start)) return true;
    return !$list;
}

// Delivery options. Keys are what the form posts; labels are stored on the order.
function delivery_options(): array {
    $tom = new DateTime('tomorrow'); $d = $tom->format('j M Y');
    $pickup = (int)date('G') < 14 ? 'Today after 4:00 PM' : 'Tomorrow after 11:00 AM';
    return [
        'home_am' => ['method' => 'home',   'title' => 'Tomorrow, ' . $tom->format('j M'), 'time' => '10:00 AM – 2:00 PM', 'tag' => 'Fast slot', 'stored' => "$d, 10:00 AM – 2:00 PM"],
        'home_pm' => ['method' => 'home',   'title' => 'Tomorrow, ' . $tom->format('j M'), 'time' => '3:00 PM – 7:00 PM',  'tag' => '',          'stored' => "$d, 3:00 PM – 7:00 PM"],
        'pickup'  => ['method' => 'pickup', 'title' => 'Store Pickup',                     'time' => $pickup,             'tag' => 'Mann Traders Showroom', 'stored' => 'Store pickup: ' . $pickup],
    ];
}
