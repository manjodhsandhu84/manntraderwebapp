<?php
// Tells the product page whether a pincode can be delivered to. Uses the same slots, charges and area as checkout.
require_once __DIR__ . '/../../app/core/helpers.php';
require_once __DIR__ . '/../../app/core/catalog.php';
require_once __DIR__ . '/../../app/core/cart.php';
$pin = input_str($_GET, 'pincode');
if (!preg_match('/^[1-9]\d{5}$/', $pin)) json_out(['ok' => false, 'message' => 'Enter a 6-digit pincode.']);
$p = find_product((int)input_str($_GET, 'product_id'));
if (!$p) json_out(['ok' => false, 'message' => 'This product is not available right now.']);
if (!delivery_serves($pin)) json_out(['ok' => false, 'message' => "We do not deliver to $pin yet. You can choose Store Pickup at checkout."]);
$fee = shipping_fee($p['price'] * max(1, min(10, (int)input_str($_GET, 'qty', '1'))), false);
$slot = delivery_options()['home_am'];
json_out(['ok' => true, 'message' => ($fee ? 'Delivery to ' . $pin . ' for ' . money($fee) : 'Free delivery to ' . $pin) . ' from ' . lcfirst($slot['title']) . '. Pick your slot at checkout.']);
