<?php
// Admin side of orders: list, accept / reject, move along, record cash.
require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/orders.php';

const ORDER_ROLES = ['super_admin', 'manager'];
// The next step for each status. Any order that is not finished can also be cancelled.
const ORDER_NEXT = ['pending' => 'confirmed', 'confirmed' => 'processing', 'processing' => 'shipped', 'shipped' => 'delivered'];
// Reasons offered when rejecting or cancelling. The customer sees the text, so keep it polite. "Other" is added by the form.
const ORDER_CANCEL_REASONS = ['Product is out of stock', 'We do not deliver to this address', 'We could not reach you by phone', 'Cancelled at your request'];

// Button text for moving an order to its next step.
function order_next_action(array $o): ?string {
    $pickup = $o['delivery_method'] === 'pickup';
    return ['pending' => 'Accept order', 'confirmed' => 'Start preparing', 'processing' => $pickup ? 'Mark ready for pickup' : 'Mark out for delivery',
            'shipped' => $pickup ? 'Mark picked up' : 'Mark delivered'][$o['status']] ?? null;
}
function order_can_cancel(array $o): bool { return isset(ORDER_NEXT[$o['status']]) && $o['payment_status'] !== 'paid'; }
function order_can_take_cash(array $o): bool { return $o['payment_method'] === 'cod' && $o['payment_status'] === 'pending' && in_array($o['status'], ['shipped', 'delivered'], true); }

// Runs $fn with the order row locked. $seen is the status the admin was looking at: if someone else has changed
// the order since, nothing happens. This also makes a double click harmless.
function order_locked(PDO $pdo, int $id, string $seen, callable $fn): void {
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $o = $st->fetch();
        if (!$o) throw new RuntimeException('That order no longer exists.');
        if ($o['status'] !== $seen) throw new RuntimeException('This order was already updated. It is now: ' . order_status_label($o['status'], $o['delivery_method']) . '.');
        $fn($o);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}

function order_set_status(PDO $pdo, int $id, string $status, ?string $note, int $adminId): void {
    $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
    $pdo->prepare('INSERT INTO order_status_history (order_id, status, note, changed_by_admin_id) VALUES (?,?,?,?)')->execute([$id, $status, $note, $adminId]);
}

function order_advance(PDO $pdo, int $id, string $seen, int $adminId): void {
    order_locked($pdo, $id, $seen, function ($o) use ($pdo, $id, $adminId) {
        $next = ORDER_NEXT[$o['status']] ?? null;
        if (!$next) throw new RuntimeException('This order is already finished.');
        order_set_status($pdo, $id, $next, null, $adminId);
    });
}

// The reason picked in the form, or the typed one when "Other" is chosen.
function order_posted_reason(): string {
    $r = input_str($_POST, 'reason');
    if ($r === 'other') {
        $r = trim(input_str($_POST, 'reason_other'));
        if ($r === '') throw new RuntimeException('Type the reason in the box when you choose Other.');
        return $r;
    }
    if (!in_array($r, ORDER_CANCEL_REASONS, true)) throw new RuntimeException('Choose a reason. The customer will see it.');
    return $r;
}

// Rejects a new order or cancels an accepted one, and puts the products back in stock.
function order_cancel(PDO $pdo, int $id, string $seen, string $reason, int $adminId): void {
    $reason = trim($reason);
    if ($reason === '' || preg_match_all('/./us', $reason) > 200) throw new RuntimeException('Enter a reason of up to 200 characters. The customer will see it.');
    order_locked($pdo, $id, $seen, function ($o) use ($pdo, $id, $reason, $adminId) {
        if (!order_can_cancel($o)) throw new RuntimeException($o['payment_status'] === 'paid' ? 'This order is already paid, so it cannot be cancelled here.' : 'This order is already finished.');
        order_set_status($pdo, $id, 'cancelled', $reason, $adminId);
        $pdo->prepare('UPDATE products p JOIN (SELECT product_id, SUM(quantity) AS q FROM order_items WHERE order_id = ? AND product_id IS NOT NULL GROUP BY product_id) i
                       ON i.product_id = p.id SET p.stock_qty = p.stock_qty + i.q')->execute([$id]);
    });
}

function order_take_cash(PDO $pdo, int $id, string $seen): void {
    order_locked($pdo, $id, $seen, function ($o) use ($pdo, $id) {
        if (!order_can_take_cash($o)) throw new RuntimeException('Cash is already recorded for this order.');
        $pdo->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?")->execute([$id]);
        $pdo->prepare("UPDATE payments SET status = 'paid', paid_at = NOW() WHERE order_id = ? AND method = 'cod'")->execute([$id]);
    });
}

// Handles the POST from both order pages, then redirects to $back.
function order_handle_post(PDO $pdo, array $admin, string $back): void {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $seen = input_str($_POST, 'seen');
    try {
        if (!csrf_check($_POST['csrf'] ?? null) || !$id) throw new RuntimeException('Your session expired. Please try again.');
        switch (input_str($_POST, 'action')) {
            case 'advance': order_advance($pdo, $id, $seen, (int)$admin['id']); flash($seen === 'pending' ? 'Order accepted.' : 'Order updated.'); break;
            case 'cancel':  order_cancel($pdo, $id, $seen, order_posted_reason(), (int)$admin['id']); flash(($seen === 'pending' ? 'Order rejected.' : 'Order cancelled.') . ' The products are back in stock.'); break;
            case 'cash':    order_take_cash($pdo, $id, $seen); flash('Cash payment recorded.'); break;
        }
    } catch (PDOException $e) { error_log('order admin failed: ' . $e->getMessage()); flash('The order could not be updated. Please try again.', 'err'); }
    catch (RuntimeException $e) { flash($e->getMessage(), 'err'); }
    header('Location: ' . $back, true, 303);
    exit;
}
