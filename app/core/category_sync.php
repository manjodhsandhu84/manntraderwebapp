<?php
// Adds the categories in app/data/categories.php to the database. Returns how many were added.
require_once __DIR__ . '/catalog.php';

function sync_categories(PDO $pdo): int {
    $added = 0; $order = 100;     // the first categories use 1 to 99, so they stay first in the menu
    $find = $pdo->prepare('SELECT id, parent_id FROM categories WHERE slug = ?');
    $insert = $pdo->prepare('INSERT INTO categories (parent_id, name, slug, icon, sort_order) VALUES (?,?,?,?,?)');
    $place = $pdo->prepare('UPDATE categories SET parent_id = ? WHERE id = ?');
    $put = function (string $entry, ?int $parent, string $icon) use ($pdo, $find, $insert, $place, &$added, &$order): int {
        [$name, $slug] = array_pad(explode('=', $entry, 2), 2, null);
        $find->execute([$slug ?? slugify($name)]);
        if ($row = $find->fetch()) {
            if ($row['parent_id'] === null && $parent && (int)$row['id'] !== $parent) $place->execute([$parent, $row['id']]);
            return (int)$row['id'];
        }
        $insert->execute([$parent, $name, $slug ?? slugify($name), $icon, ++$order]); $added++;
        return (int)$pdo->lastInsertId();
    };
    $order = max($order, (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM categories')->fetchColumn());
    $pdo->beginTransaction();
    try {
        foreach (require __DIR__ . '/../data/categories.php' as $group => [$icon, $items]) {
            $gid = $put($group, null, $icon);
            foreach ($items as $k => $v) {
                $cid = $put(is_array($v) ? $k : $v, $gid, $icon);
                if (is_array($v)) foreach ($v as $type) $put($type, $cid, $icon);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    return $added;
}
