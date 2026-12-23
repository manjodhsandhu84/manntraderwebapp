<?php
// Sales figures for the admin dashboard. A sale is any order that is not cancelled, counted on the day it was placed (India time).
require_once __DIR__ . '/catalog.php';

const SALES_TZ = '+05:30';   // days and months follow the store's clock, whatever the database server is set to
const SALES_WHERE = "o.status <> 'cancelled' AND o.created_at >= CONVERT_TZ(?, '" . SALES_TZ . "', @@session.time_zone) AND o.created_at < CONVERT_TZ(?, '" . SALES_TZ . "', @@session.time_zone)";

function sales_range(DateTimeImmutable $from, DateTimeImmutable $to): array { return [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')]; }

// [amount, number of orders] from $from up to, but not including, $to.
function sales_total(PDO $pdo, DateTimeImmutable $from, DateTimeImmutable $to): array {
    $st = $pdo->prepare('SELECT COALESCE(SUM(o.total_amount), 0) AS amount, COUNT(*) AS orders FROM orders o WHERE ' . SALES_WHERE);
    $st->execute(sales_range($from, $to)); $r = $st->fetch();
    return [(float)$r['amount'], (int)$r['orders']];
}

// One bar per day of a month, or per month of a year: [['label' => '5', 'name' => '5 December 2026', 'amount' => 0.0, 'orders' => 0], ...]
function sales_bars(PDO $pdo, DateTimeImmutable $from, string $by): array {
    $to = $from->modify($by === 'day' ? '+1 month' : '+1 year');
    $st = $pdo->prepare("SELECT DATE_FORMAT(CONVERT_TZ(o.created_at, @@session.time_zone, '" . SALES_TZ . "'), ?) AS k, SUM(o.total_amount) AS amount, COUNT(*) AS orders FROM orders o WHERE " . SALES_WHERE . ' GROUP BY k');
    $st->execute(array_merge([$by === 'day' ? '%Y-%m-%d' : '%Y-%m'], sales_range($from, $to)));
    $got = array_column($st->fetchAll(), null, 'k'); $bars = [];
    for ($d = $from; $d < $to; $d = $d->modify("+1 $by")) {
        $r = $got[$d->format($by === 'day' ? 'Y-m-d' : 'Y-m')] ?? null;
        $bars[] = ['label' => $d->format($by === 'day' ? 'j' : 'M'), 'name' => $d->format($by === 'day' ? 'j F Y' : 'F Y'), 'amount' => (float)($r['amount'] ?? 0), 'orders' => (int)($r['orders'] ?? 0)];
    }
    return $bars;
}

function sales_top_products(PDO $pdo, DateTimeImmutable $from, DateTimeImmutable $to, int $limit = 5): array {
    $st = $pdo->prepare('SELECT MAX(i.product_name) AS name, SUM(i.quantity) AS qty, SUM(i.line_total) AS amount FROM order_items i JOIN orders o ON o.id = i.order_id WHERE ' . SALES_WHERE .
        ' GROUP BY COALESCE(i.product_id, CONCAT(i.product_name, i.model_number)) ORDER BY amount DESC, name LIMIT ' . $limit);
    $st->execute(sales_range($from, $to));
    return $st->fetchAll();
}

function sales_first_date(PDO $pdo): ?DateTimeImmutable {
    $d = $pdo->query("SELECT CONVERT_TZ(MIN(created_at), @@session.time_zone, '" . SALES_TZ . "') FROM orders")->fetchColumn();
    return $d ? new DateTimeImmutable($d) : null;
}

// Four equal steps up to a round number at or above $max.
function sales_axis(float $max): array {
    if ($max <= 0) return [];
    $raw = $max / 4; $p = 10 ** floor(log10($raw)); $step = $p * 10;
    foreach ([1, 2, 2.5, 5] as $m) if ($raw <= $m * $p) { $step = $m * $p; break; }
    $n = (int)ceil(round($max / $step, 6));
    return array_map(fn($i) => $i * $step, range(0, $n));
}
// ₹500, ₹25K, ₹2.5L, ₹1Cr
function money_short(float $n): string {
    foreach ([[10000000, 'Cr'], [100000, 'L'], [1000, 'K']] as [$u, $s]) if ($n >= $u) return '₹' . rtrim(rtrim(number_format($n / $u, 2, '.', ''), '0'), '.') . $s;
    return '₹' . rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
}
function orders_label(int $n): string { return $n . ($n === 1 ? ' order' : ' orders'); }
