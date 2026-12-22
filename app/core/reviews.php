<?php
// Product reviews. Only customers who received the product can write one, and it appears after an admin publishes it.
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/catalog.php';

const REVIEWS_STEP = 5;     // how many reviews to show at first, and how many more each time
const REVIEW_SORTS = ['newest' => 'Newest', 'highest' => 'Highest rating', 'lowest' => 'Lowest rating'];

// Star row that can show part of a star, e.g. 4.4.
function stars_html(float $rating, string $size = 'text-body-lg'): string {
    $pct = max(0, min(100, $rating / 5 * 100));
    return '<span class="stars ' . $size . '" role="img" aria-label="' . e(rtrim(rtrim(number_format($rating, 1), '0'), '.')) . ' out of 5 stars"><span style="width:' . round($pct, 1) . '%"></span></span>';
}

// Published ratings: ['count' => n, 'avg' => x, 'by' => [5 => n, ... 1 => n]]
function reviews_summary(int $productId): array {
    $by = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    if ($pdo = db()) {
        try {
            $st = $pdo->prepare('SELECT rating, COUNT(*) FROM reviews WHERE product_id = ? AND is_approved = 1 GROUP BY rating');
            $st->execute([$productId]);
            foreach ($st->fetchAll(PDO::FETCH_KEY_PAIR) as $r => $n) $by[(int)$r] = (int)$n;
        } catch (Throwable $e) { error_log('reviews_summary failed: ' . $e->getMessage()); }
    }
    $count = array_sum($by); $sum = 0;
    foreach ($by as $r => $n) $sum += $r * $n;
    return ['count' => $count, 'avg' => $count ? $sum / $count : 0.0, 'by' => $by];
}

function reviews_published(int $productId, string $sort, int $limit): array {
    if (!$pdo = db()) return [];
    $order = ['newest' => 'r.id DESC', 'highest' => 'r.rating DESC, r.id DESC', 'lowest' => 'r.rating, r.id DESC'][$sort] ?? 'r.id DESC';
    $st = $pdo->prepare("SELECT r.rating, r.title, r.comment, UNIX_TIMESTAMP(r.created_at) AS ts, u.name FROM reviews r JOIN users u ON u.id = r.user_id
                         WHERE r.product_id = ? AND r.is_approved = 1 ORDER BY $order LIMIT " . max(1, $limit));
    $st->execute([$productId]);
    return $st->fetchAll();
}

// Shown publicly as "First L." so a customer's full name is never exposed.
function reviewer_name(string $name): string {
    $w = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    if (!$w) return 'Customer';
    return $w[0] . (count($w) > 1 && preg_match('/^./us', end($w), $m) ? ' ' . $m[0] . '.' : '');
}

function review_can_write(int $userId, int $productId): bool {
    if (!$pdo = db()) return false;
    $st = $pdo->prepare("SELECT 1 FROM orders o JOIN order_items i ON i.order_id = o.id WHERE o.user_id = ? AND o.status = 'delivered' AND i.product_id = ? LIMIT 1");
    $st->execute([$userId, $productId]);
    return (bool)$st->fetchColumn();
}

function review_mine(int $userId, int $productId): ?array {
    if (!$pdo = db()) return null;
    $st = $pdo->prepare('SELECT * FROM reviews WHERE user_id = ? AND product_id = ?');
    $st->execute([$userId, $productId]);
    return $st->fetch() ?: null;
}

// Adds or replaces the customer's review. It waits for an admin again after every change. Returns an error message or null.
function review_save(int $userId, int $productId, int $rating, string $title, string $comment): ?string {
    $len = fn(string $s) => preg_match_all('/./us', $s);
    if ($rating < 1 || $rating > 5) return 'Choose a star rating.';
    if ($len($title) > 150) return 'Keep the title under 150 characters.';
    if ($len($comment) > 2000) return 'Keep the review under 2,000 characters.';
    if (!review_can_write($userId, $productId)) return 'You can review a product once it has been delivered to you.';
    db()->prepare('INSERT INTO reviews (product_id, user_id, rating, title, comment, is_approved) VALUES (?,?,?,?,?,0)
                   ON DUPLICATE KEY UPDATE rating = VALUES(rating), title = VALUES(title), comment = VALUES(comment), is_approved = 0, created_at = CURRENT_TIMESTAMP')
        ->execute([$productId, $userId, $rating, $title ?: null, $comment ?: null]);
    return null;
}

// Copies the published average and count to the product, which cards and sorting use. This replaces any sample numbers.
function review_sync(PDO $pdo, int $productId): void {
    $pdo->prepare('UPDATE products SET rating_avg = (SELECT COALESCE(ROUND(AVG(rating), 1), 0) FROM reviews WHERE product_id = ? AND is_approved = 1),
                                       rating_count = (SELECT COUNT(*) FROM reviews WHERE product_id = ? AND is_approved = 1) WHERE id = ?')
        ->execute([$productId, $productId, $productId]);
}
