<?php
require_once __DIR__ . '/../../app/core/helpers.php';
require_once __DIR__ . '/../../app/core/catalog.php';
require_once __DIR__ . '/../../app/core/wishlist.php';
session_boot();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);
if (!csrf_check($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_out(['ok' => false, 'error' => 'Session expired. Refresh the page.'], 403);

// An account is needed. The browser sends the shopper to /login.php and the product is saved after login.
if (!$user = current_user()) json_out(['ok' => false, 'login' => true, 'error' => 'Please log in to use your wishlist.'], 401);

$on = input_str($_POST, 'action', 'add') !== 'remove';
$id = filter_var(input_str($_POST, 'product_id'), FILTER_VALIDATE_INT);
if (!$id || ($on && !find_product($id))) json_out(['ok' => false, 'error' => 'Product not available'], 404);
if (!wishlist_set((int)$user['id'], $id, $on)) json_out(['ok' => false, 'error' => 'Could not update your wishlist. Please try again.'], 500);
json_out(['ok' => true, 'saved' => $on]);
