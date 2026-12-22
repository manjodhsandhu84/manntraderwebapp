<?php
// Saved products for signed-in customers (wishlists table).
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/auth.php';

// Product ids the signed-in customer has saved, newest first. Read once per request.
function wishlist_ids(): array {
    static $cache = [];
    $u = current_user();
    if (!$u || !($pdo = db())) return [];
    if (isset($cache[$u['id']])) return $cache[$u['id']];
    try {
        $st = $pdo->prepare('SELECT product_id FROM wishlists WHERE user_id = ? ORDER BY created_at DESC, product_id DESC');
        $st->execute([$u['id']]);
        $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) { error_log('wishlist_ids failed: ' . $e->getMessage()); $ids = []; }
    return $cache[$u['id']] = $ids;
}

// Saves ($on = true) or removes a product. Repeating the same call is harmless. Returns false if it could not be stored.
function wishlist_set(int $userId, int $productId, bool $on): bool {
    if (!$pdo = db()) return false;
    try {
        $sql = $on ? 'INSERT INTO wishlists (user_id, product_id) VALUES (?,?) ON DUPLICATE KEY UPDATE product_id = product_id'
                   : 'DELETE FROM wishlists WHERE user_id = ? AND product_id = ?';
        $pdo->prepare($sql)->execute([$userId, $productId]);
        return true;
    } catch (Throwable $e) { error_log('wishlist_set failed: ' . $e->getMessage()); return false; }
}
