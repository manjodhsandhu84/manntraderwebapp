<?php
// Admin > Brands & Categories: which ones the product form offers (is_active), and custom ones added by the store.
// Ticks only affect the product form. The store shows any brand or category that has visible products.
require_once __DIR__ . '/admin_products.php';

// Slugs that come with the app. bin/update-db.php would add these again, so they can be unticked but not edited or deleted.
function builtin_slugs(string $type): array {
    static $cache = [];
    if (isset($cache[$type])) return $cache[$type];
    $out = [];
    if ($type === 'brands') {
        preg_match_all("/^\s*\('[^']*', '([a-z0-9-]+)'\)/m", (string)file_get_contents(__DIR__ . '/../../database/brands.sql'), $m);
        $out = $m[1];
    } else {
        $slug = function (string $entry): string { [$n, $s] = array_pad(explode('=', $entry, 2), 2, null); return $s ?? slugify($n); };
        foreach (require __DIR__ . '/../data/categories.php' as $group => [$icon, $items]) {
            $out[] = slugify($group);
            foreach ($items as $k => $v) { $out[] = $slug(is_array($v) ? $k : $v); if (is_array($v)) foreach ($v as $t) $out[] = $slug($t); }
        }
    }
    return $cache[$type] = array_flip($out);
}

// All brands or categories with their product count and whether they are custom.
function catalog_rows(PDO $pdo, string $type): array {
    [$cols, $fk, $order] = $type === 'brands' ? ['', 'brand_id', 't.name = "Other", t.name'] : ['t.parent_id, t.sort_order,', 'category_id', 't.sort_order, t.name'];
    $rows = $pdo->query("SELECT t.id, $cols t.name, t.slug, t.is_active, (SELECT COUNT(*) FROM products p WHERE p.$fk = t.id) AS products FROM $type t ORDER BY $order")->fetchAll();
    foreach ($rows as &$r) $r['custom'] = !isset(builtin_slugs($type)[$r['slug']]);
    unset($r);
    return $rows;
}

// Saves the ticks. Only the rows that were on the page ($shown) are touched, so one added meanwhile keeps its tick.
function catalog_save_ticks(PDO $pdo, string $type, array $shown, array $ticked): void {
    $shown = array_values(array_unique(array_filter(array_map('intval', $shown))));
    $ticked = array_values(array_intersect($shown, array_map('intval', $ticked)));
    $set = function (array $ids, int $on) use ($pdo, $type) {
        if ($ids) $pdo->prepare("UPDATE $type SET is_active = $on WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')')->execute($ids);
    };
    $pdo->beginTransaction();
    try { $set($ticked, 1); $set(array_values(array_diff($shown, $ticked)), 0); $pdo->commit(); }
    catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}

// Adds ($id = null) or edits a custom brand or category. Throws RuntimeException with a message for the admin.
function catalog_save_item(PDO $pdo, string $type, ?int $id, string $name, ?int $parentId): void {
    $what = $type === 'brands' ? 'brand' : 'category';
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    $max = $type === 'brands' ? 100 : 120;
    if ($name === '' || mb_strlen($name) > $max) throw new RuntimeException("Enter a $what name of up to $max characters.");
    if (slugify($name) === '') throw new RuntimeException('Use at least one English letter or number in the name.');
    $byId = array_column(catalog_rows($pdo, $type), null, 'id');
    if ($id && !isset($byId[$id])) throw new RuntimeException("That $what no longer exists.");
    if ($id && !$byId[$id]['custom']) throw new RuntimeException("This $what is part of the standard list, so it can't be edited. You can untick it instead.");
    foreach ($byId as $r) if ((int)$r['id'] !== $id && mb_strtolower($r['name']) === mb_strtolower($name)) throw new RuntimeException('"' . $r['name'] . '" already exists. ' . ($r['is_active'] ? 'It is already ticked.' : 'Tick it in the list to use it.'));

    if ($type === 'brands') {
        if ($id) $pdo->prepare('UPDATE brands SET name = ? WHERE id = ?')->execute([$name, $id]);
        else $pdo->prepare('INSERT INTO brands (name, slug) VALUES (?, ?)')->execute([$name, unique_slug($pdo, 'brands', $name)]);
        return;
    }
    if ($parentId) {
        $p = $byId[$parentId] ?? null;
        if (!$p) throw new RuntimeException('Choose where the category belongs.');
        if ($p['parent_id'] && ($byId[$p['parent_id']]['parent_id'] ?? null)) throw new RuntimeException('Choose a group or a main category.');
        if ($id && ($parentId === $id || array_filter($byId, fn($r) => (int)$r['parent_id'] === $id))) throw new RuntimeException('This category has others inside it, so it cannot be moved.');
    } elseif ($id && $byId[$id]['parent_id'] !== null) $parentId = null;
    if ($id) $pdo->prepare('UPDATE categories SET name = ?, parent_id = ? WHERE id = ?')->execute([$name, $parentId, $id]);
    else {
        $icon = null;
        if ($parentId) { $st = $pdo->prepare('SELECT icon FROM categories WHERE id = ?'); $st->execute([$parentId]); $icon = $st->fetchColumn() ?: null; }
        $order = max(100, (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM categories')->fetchColumn()) + 1;
        $pdo->prepare('INSERT INTO categories (parent_id, name, slug, icon, sort_order) VALUES (?,?,?,?,?)')->execute([$parentId, $name, unique_slug($pdo, 'categories', $name), $icon, $order]);
    }
}

function catalog_delete_item(PDO $pdo, string $type, int $id): void {
    $what = $type === 'brands' ? 'brand' : 'category';
    $rows = array_column(catalog_rows($pdo, $type), null, 'id');
    $r = $rows[$id] ?? null;
    if (!$r) throw new RuntimeException("That $what no longer exists.");
    if (!$r['custom']) throw new RuntimeException("This $what is part of the standard list, so it can't be deleted. You can untick it instead.");
    if ($r['products']) throw new RuntimeException('"' . $r['name'] . '" is used by ' . $r['products'] . ($r['products'] == 1 ? ' product' : ' products') . ". Change those products first, or untick the $what instead.");
    if ($type === 'categories' && array_filter($rows, fn($x) => (int)$x['parent_id'] === $id)) throw new RuntimeException('"' . $r['name'] . '" has other categories inside it. Move or delete those first.');
    $pdo->prepare("DELETE FROM $type WHERE id = ?")->execute([$id]);
}
