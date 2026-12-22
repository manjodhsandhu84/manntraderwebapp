<?php
require_once __DIR__ . '/../../app/core/helpers.php';
require_once __DIR__ . '/../../app/core/catalog.php';
require_once __DIR__ . '/../../app/core/auth.php';
require_once __DIR__ . '/../../app/core/cart.php';
session_boot();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);
if (!csrf_check($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_out(['ok' => false, 'error' => 'Session expired. Refresh the page.'], 403);

$id  = filter_var(input_str($_POST, 'product_id'), FILTER_VALIDATE_INT);
$qty = max(1, min(10, (int)input_str($_POST, 'qty', '1')));

// An account is needed to add to cart. The browser sends the shopper to /login.php and the item is added after login.
if (!is_logged_in()) {
    if ($id) $_SESSION['pending_qty'] = [$id => $qty];     // used by finish_login()
    json_out(['ok' => false, 'login' => true, 'error' => 'Please log in or create an account to add to cart.'], 401);
}

$action = input_str($_POST, 'action', 'add');
if ($action === 'remove' && $id) { unset($_SESSION['cart'][$id]); cart_save(); json_out(['ok' => true, 'count' => cart_count()]); }
$p = $id ? find_product($id) : null;
if (!$p) json_out(['ok' => false, 'error' => 'Product not available'], 404);
if ($action === 'set') { $_SESSION['cart'][$id] = min(max_qty($p), $qty); cart_save(); json_out(['ok' => true, 'count' => cart_count()]); }

// Only product id and quantity are stored. Prices are always re-read from the catalog at checkout.
$had = (int)($_SESSION['cart'][$id] ?? 0);
if ($had >= max_qty($p)) json_out(['ok' => false, 'error' => 'Your cart already has the most you can order (' . max_qty($p) . ').'], 409);
$_SESSION['cart'][$id] = min(max_qty($p), $had + $qty);
cart_save();
json_out(['ok' => true, 'count' => cart_count()]);
