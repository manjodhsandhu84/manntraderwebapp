<?php
// Places a Cash on Delivery order inside one transaction.
// Prices and stock are re-read from the database with row locks, so nothing the browser sent can change them.
// Returns ['ok'=>true,'order_number'=>..] or ['ok'=>false,'error'=>..].
function place_order(PDO $pdo, array $cust, array $cart, array $delivery, string $paymentMethod): array {
    if (!$cart) return ['ok' => false, 'error' => 'Your cart is empty.'];
    try {
        $pdo->beginTransaction();
        $ids = array_keys($cart);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT id, name, model_number, mrp, selling_price, stock_qty FROM products WHERE id IN ($in) AND is_active=1 FOR UPDATE");
        $st->execute($ids);
        $rows = [];
        foreach ($st->fetchAll() as $r) $rows[$r['id']] = $r;

        $subtotal = 0; $items = [];
        foreach ($cart as $id => $qty) {
            $r = $rows[$id] ?? null;
            if (!$r) throw new RuntimeException('One of the products in your cart is no longer available.');
            if ($r['stock_qty'] < $qty) throw new RuntimeException($r['name'] . ' has only ' . max(0, (int)$r['stock_qty']) . ' left in stock. Please reduce the quantity.');
            $line = $r['selling_price'] * $qty; $subtotal += $line;
            $items[] = [$r, $qty, $line];
        }
        $shipping = shipping_fee($subtotal, $delivery['method'] === 'pickup');
        $total = $subtotal + $shipping;

        $pdo->prepare("INSERT INTO orders (order_number, user_id, customer_name, customer_mobile, customer_email, ship_address, ship_city, ship_state, ship_pincode,
                        delivery_method, delivery_slot, subtotal, discount_amount, shipping_amount, total_amount, payment_method, payment_status, status)
                       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,0,?,?,?, 'pending', 'pending')")
            ->execute([bin2hex(random_bytes(8)), $_SESSION['user_id'] ?? null, $cust['name'], $cust['mobile'], $cust['email'], $cust['address'], $cust['city'], $cust['state'], $cust['pincode'],
                       $delivery['method'], $delivery['stored'], $subtotal, $shipping, $total, $paymentMethod]);
        $orderId = (int)$pdo->lastInsertId();
        $number = 'MT-' . date('Ymd') . '-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT);
        $pdo->prepare('UPDATE orders SET order_number=? WHERE id=?')->execute([$number, $orderId]);

        $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, model_number, unit_price, mrp, quantity, line_total) VALUES (?,?,?,?,?,?,?,?)');
        $dec = $pdo->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?');
        foreach ($items as [$r, $qty, $line]) {
            $ins->execute([$orderId, $r['id'], $r['name'], $r['model_number'], $r['selling_price'], $r['mrp'], $qty, $line]);
            $dec->execute([$qty, $r['id']]);
        }
        $pdo->prepare('INSERT INTO payments (order_id, method, amount, status) VALUES (?,?,?,?)')->execute([$orderId, $paymentMethod, $total, 'pending']);
        $pdo->prepare("INSERT INTO order_status_history (order_id, status, note) VALUES (?, 'pending', 'Order placed')")->execute([$orderId]);
        $pdo->commit();
        return ['ok' => true, 'order_number' => $number];
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['ok' => false, 'error' => $e->getMessage()];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('place_order failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'We could not place your order. Please try again.'];
    }
}

// ---- Reading a customer's own orders (My Orders) ----
// Every query is limited to the signed-in customer's user id, so nobody can open someone else's order.

const ORDERS_PER_PAGE = 10;

function orders_count(PDO $pdo, int $userId): int {
    $st = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}

// One page of orders, newest first, each with its 'items'.
function orders_for_user(PDO $pdo, int $userId, int $page = 1): array {
    $offset = (max(1, $page) - 1) * ORDERS_PER_PAGE;
    // UNIX_TIMESTAMP keeps the time right even when MySQL runs in another time zone.
    $st = $pdo->prepare('SELECT *, UNIX_TIMESTAMP(created_at) AS placed_ts FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT ' . ORDERS_PER_PAGE . ' OFFSET ' . $offset);
    $st->execute([$userId]);
    $orders = $st->fetchAll();
    $items = order_items($pdo, array_column($orders, 'id'));
    foreach ($orders as &$o) $o['items'] = $items[$o['id']] ?? [];
    unset($o);
    return $orders;
}

// One order with its 'items' and 'history', or null when it does not exist or belongs to someone else.
function order_for_user(PDO $pdo, int $userId, string $number): ?array {
    $st = $pdo->prepare('SELECT *, UNIX_TIMESTAMP(created_at) AS placed_ts FROM orders WHERE order_number = ? AND user_id = ?');
    $st->execute([$number, $userId]);
    if (!$o = $st->fetch()) return null;
    $o['items'] = order_items($pdo, [$o['id']])[$o['id']] ?? [];
    $st = $pdo->prepare('SELECT status, note, UNIX_TIMESTAMP(created_at) AS ts FROM order_status_history WHERE order_id = ? ORDER BY id');
    $st->execute([$o['id']]);
    $o['history'] = $st->fetchAll();
    return $o;
}

// Items grouped by order id. Names and prices are the ones saved with the order; only the photo comes from the product today.
function order_items(PDO $pdo, array $orderIds): array {
    if (!$orderIds) return [];
    $st = $pdo->prepare('SELECT oi.*, c.slug AS category_slug,
                                (SELECT image_path FROM product_images i WHERE i.product_id = oi.product_id ORDER BY is_primary DESC, sort_order LIMIT 1) AS image
                         FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id LEFT JOIN categories c ON c.id = p.category_id
                         WHERE oi.order_id IN (' . implode(',', array_fill(0, count($orderIds), '?')) . ') ORDER BY oi.id');
    $st->execute(array_values($orderIds));
    $out = [];
    foreach ($st->fetchAll() as $r) $out[$r['order_id']][] = $r;
    return $out;
}

// Customer-facing name for each status. Pickup orders read differently at the end.
function order_status_label(string $status, string $method = 'home'): string {
    $pickup = $method === 'pickup';
    return ['pending' => 'Order placed', 'confirmed' => 'Confirmed', 'processing' => 'Being prepared', 'shipped' => $pickup ? 'Ready for pickup' : 'Out for delivery',
            'delivered' => $pickup ? 'Picked up' : 'Delivered', 'cancelled' => 'Cancelled'][$status] ?? ucfirst($status);
}

function order_status_class(string $status): string {
    return ['pending' => 'bg-light-secondary-container text-light-on-secondary-container', 'delivered' => 'bg-success text-on-success',
            'cancelled' => 'bg-light-error-container text-light-on-error-container'][$status] ?? 'bg-light-primary-container text-light-on-primary-container';
}

function order_payment_text(array $o): string {
    $how = $o['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Paid online';
    if ($o['payment_status'] === 'refunded') return $how . ', refunded';
    if ($o['payment_status'] === 'paid') return $o['payment_method'] === 'cod' ? $how . ', paid' : $how;
    if ($o['status'] === 'cancelled') return 'Nothing to pay';
    if ($o['payment_method'] === 'cod') return $how . ', ' . money($o['total_amount']) . ' to pay';
    return $o['payment_status'] === 'failed' ? 'Online payment failed' : 'Online payment pending';
}

// Tracking steps: [['label', 'ts' => time or null, 'state' => done|current|todo|cancelled, 'note' => reason, only when cancelled], ...]
function order_timeline(array $o): array {
    $when = []; $reason = null;
    foreach ($o['history'] as $h) {     // the latest entry for a status wins
        $when[$h['status']] = (int)$h['ts'];
        if ($h['status'] === 'cancelled') $reason = $h['note'];
    }
    $when['pending'] = (int)$o['placed_ts'];
    $flow = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
    $steps = [];
    if ($o['status'] === 'cancelled') {
        foreach ($flow as $s) if (isset($when[$s])) $steps[] = ['label' => order_status_label($s, $o['delivery_method']), 'ts' => $when[$s], 'state' => 'done'];
        $steps[] = ['label' => 'Cancelled', 'ts' => $when['cancelled'] ?? null, 'state' => 'cancelled', 'note' => $reason];
        return $steps;
    }
    $at = (int)array_search($o['status'], $flow, true);
    foreach ($flow as $n => $s) {
        $state = $n < $at || $o['status'] === 'delivered' ? 'done' : ($n === $at ? 'current' : 'todo');
        $steps[] = ['label' => order_status_label($s, $o['delivery_method']), 'ts' => $n <= $at ? ($when[$s] ?? null) : null, 'state' => $state];
    }
    return $steps;
}
