<?php
require_once __DIR__ . '/../config/config.php';

// PDO connection, or null when MySQL is not set up (the site then uses sample data).
function db(): ?PDO {
    static $pdo = false;
    if ($pdo === false) {
        try {
            $pdo = new PDO('mysql:host=' . cfg('DB_HOST', '127.0.0.1') . ';dbname=' . cfg('DB_NAME', 'manntraders') . ';charset=utf8mb4',
                cfg('DB_USER', 'root'), cfg('DB_PASS', ''),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 2]);
        } catch (Throwable $e) { $pdo = null; }
    }
    return $pdo;
}

function sample(): array { static $d; return $d ??= json_decode(file_get_contents(__DIR__ . '/../data/sample_data.json'), true); }

// Every category by slug (is_active only decides what the product form offers), with 'own' (products placed directly in it), 'total' (including its types) and 'parent' (a slug or null).
function category_map(): array {
    static $map = null;
    if ($map !== null) return $map;
    $rows = [];
    if ($pdo = db()) {
        try {
            $rows = $pdo->query('SELECT c.id, c.parent_id, c.name, c.slug, c.icon, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.is_active=1 AND p.stock_qty>0) AS own
                                 FROM categories c ORDER BY c.sort_order, c.name')->fetchAll();
        } catch (Throwable $e) { error_log('category_map failed: ' . $e->getMessage()); }
    }
    if (!$rows) {      // sample data
        $n = array_count_values(array_column(sample()['products'], 'category_slug'));
        foreach (sample()['categories'] as $k => $c) $rows[] = ['id' => $k + 1, 'parent_id' => null, 'name' => $c['name'], 'slug' => $c['slug'], 'icon' => $c['icon'], 'own' => $n[$c['slug']] ?? 0];
    }
    $slug = array_column($rows, 'slug', 'id'); $map = [];
    foreach ($rows as $r) $map[$r['slug']] = ['name' => $r['name'], 'slug' => $r['slug'], 'icon' => $r['icon'], 'own' => (int)$r['own'], 'total' => 0, 'parent' => $slug[$r['parent_id'] ?? 0] ?? null];
    foreach ($map as $r) for ($s = $r['slug'], $guard = 0; $s !== null && $guard < 6; $s = $map[$s]['parent'], $guard++) $map[$s]['total'] += $r['own'];
    return $map;
}

// Groups hold other categories and sit at the top; they are not shown as ordinary categories.
function category_is_group(string $slug): bool {
    $map = category_map();
    return isset($map[$slug]) && $map[$slug]['parent'] === null && in_array($slug, array_column($map, 'parent'), true);
}

// Categories for the menu, homepage and footer: only those with products, so shoppers never open an empty one.
function catalog_categories(): array {
    return array_values(array_filter(category_map(), fn($c) => $c['total'] > 0 && !category_is_group($c['slug']) && ($c['parent'] === null || category_is_group($c['parent']))));
}

// For the All Categories page: [['name', 'slug', 'icon', 'items' => categories with products], ...]
function category_groups(): array {
    $map = category_map(); $out = []; $more = [];
    foreach (catalog_categories() as $c) {
        if ($c['parent'] === null) { $more[] = $c; continue; }
        $out[$c['parent']] ??= $map[$c['parent']] + ['items' => []];
        $out[$c['parent']]['items'][] = $c;
    }
    $sorted = array_values(array_filter(array_map(fn($s) => $out[$s] ?? null, array_keys($map))));
    if ($more) $sorted[] = ['name' => $out ? 'More' : 'Our products', 'slug' => '', 'icon' => 'devices', 'items' => $more];
    return $sorted;
}

// A category's direct types that have products, and the slugs of everything inside it (itself included).
function category_children(string $slug): array { return array_values(array_filter(category_map(), fn($c) => $c['parent'] === $slug && $c['total'] > 0)); }
function category_slugs_in(string $slug): array {
    $in = [$slug];
    foreach (category_map() as $c) for ($s = $c['parent'], $guard = 0; $s !== null && $guard < 6; $s = category_map()[$s]['parent'], $guard++) if ($s === $slug) { $in[] = $c['slug']; break; }
    return $in;
}

function catalog_products(): array {
    if ($pdo = db()) {
        try {
            $sql = "SELECT p.id, p.slug, p.name, b.name AS brand, p.model_number AS model, c.name AS category, c.slug AS category_slug,
                           p.mrp, p.selling_price AS price, p.rating_avg AS rating, p.rating_count AS reviews, p.sales_count AS sales,
                           p.is_featured AS featured, p.stock_qty AS stock, DATE(p.created_at) AS created_at,
                           (SELECT image_path FROM product_images i WHERE i.product_id=p.id ORDER BY is_primary DESC, sort_order LIMIT 1) AS image
                    FROM products p JOIN brands b ON b.id=p.brand_id JOIN categories c ON c.id=p.category_id
                    WHERE p.is_active=1 AND p.stock_qty > 0";
            $rows = $pdo->query($sql)->fetchAll();
            if ($rows) {
                $map = [];
                $a = $pdo->query("SELECT pfv.product_id, fa.name AS attr, fv.label FROM product_filter_values pfv
                                  JOIN filter_values fv ON fv.id=pfv.filter_value_id JOIN filter_attributes fa ON fa.id=fv.attribute_id")->fetchAll();
                foreach ($a as $r) $map[$r['product_id']][$r['attr']][] = $r['label'];
                foreach ($rows as &$r) { $r['attrs'] = $map[$r['id']] ?? []; $r['brand_slug'] = slugify($r['brand']); } unset($r);
                return $rows;
            }
        } catch (Throwable $e) {}
    }
    return array_map(function ($p) { $p['brand_slug'] = slugify($p['brand']); return $p; }, sample()['products']);
}

function catalog_testimonials(): array {
    if ($pdo = db()) {
        try {
            $rows = $pdo->query("SELECT customer_name AS name, city, message, rating FROM testimonials WHERE is_active=1 LIMIT 6")->fetchAll();
            if ($rows) return $rows;
        } catch (Throwable $e) {}
    }
    return sample()['testimonials'];
}

function find_product(int $id): ?array {
    foreach (catalog_products() as $p) if ((int)$p['id'] === $id) return $p;
    return null;
}

// Everything the product page shows, or null when there is no such product. Out-of-stock products are still found.
// Never select purchase_price here: it is for admins only.
function product_detail(string $slug): ?array {
    if ($slug === '') return null;
    $d = null;
    if ($pdo = db()) {
        try {
            $st = $pdo->prepare("SELECT p.id, p.slug, p.name, b.name AS brand, p.model_number AS model, c.name AS category, c.slug AS category_slug,
                                        p.mrp, p.selling_price AS price, p.rating_avg AS rating, p.rating_count AS reviews, p.stock_qty AS stock, p.low_stock_threshold AS low_stock,
                                        p.short_description, p.description, p.highlights, p.warranty_info, p.delivery_info
                                 FROM products p JOIN brands b ON b.id=p.brand_id JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.is_active=1");
            $st->execute([$slug]);
            if ($d = $st->fetch()) {
                $st = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id=? ORDER BY is_primary DESC, sort_order, id');
                $st->execute([$d['id']]); $d['images'] = $st->fetchAll(PDO::FETCH_COLUMN);
                $st = $pdo->prepare('SELECT spec_group, spec_key, spec_value FROM product_specifications WHERE product_id=? ORDER BY sort_order, id');
                $st->execute([$d['id']]); $d['spec_rows'] = $st->fetchAll(PDO::FETCH_NUM);
                $st = $pdo->prepare('SELECT fa.name, fv.label FROM product_filter_values pfv JOIN filter_values fv ON fv.id=pfv.filter_value_id
                                     JOIN filter_attributes fa ON fa.id=fv.attribute_id WHERE pfv.product_id=? ORDER BY fa.sort_order, fv.sort_order');
                $st->execute([$d['id']]); $d['attrs'] = [];
                foreach ($st->fetchAll(PDO::FETCH_NUM) as [$k, $label]) $d['attrs'][$k][] = $label;
            }
        } catch (Throwable $e) { error_log('product_detail failed: ' . $e->getMessage()); $d = null; }
    }
    if (!$d) {      // sample data
        foreach (catalog_products() as $p) if ($p['slug'] === $slug) $d = $p + ['images' => array_filter([$p['image'] ?? null]), 'spec_rows' => []];
        if (!$d) return null;
    }
    $d['highlights'] = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)($d['highlights'] ?? '')))));

    // Specification table: brand, model and the category's filter values come first, unless the admin typed the same name.
    // "Capacity / Size" and "Capacity (tonnage)" count as the same name.
    $plain = fn(string $k) => strtolower(trim(preg_split('#[/(]#', $k)[0]));
    $typed = array_map(fn($r) => $plain($r[1]), $d['spec_rows']);
    $d['specs'] = [];
    foreach (['Brand' => [$d['brand']], 'Model' => [$d['model']]] + $d['attrs'] as $k => $vals)
        if (!in_array($plain($k), $typed, true)) $d['specs']['General'][] = [$k, implode(', ', $vals)];
    foreach ($d['spec_rows'] as [$g, $k, $val]) $d['specs'][$g][] = [$k, $val];
    return $d;
}

// Choices such as capacity or energy rating: [attribute => [label => slug of that model, or null for this product]].
// Each other label links to the same brand's model that differs least from this one.
function product_options(array $d): array {
    $flat = fn(array $attrs) => array_map(fn($v) => (string)($v[0] ?? ''), $attrs);
    $own = $flat($d['attrs'] ?? []); $out = []; $best = [];
    foreach ($own as $a => $label) $out[$a][$label] = null;
    foreach (catalog_products() as $p) {
        if ((int)$p['id'] === (int)$d['id'] || $p['brand'] !== $d['brand'] || $p['category_slug'] !== $d['category_slug']) continue;
        $their = $flat($p['attrs']);
        foreach ($own as $a => $label) {
            $v = $their[$a] ?? '';
            if ($v === '' || $v === $label) continue;
            $score = 0;
            foreach ($own as $b => $x) if ($b !== $a && ($their[$b] ?? null) === $x) $score++;
            if ($score > ($best[$a][$v] ?? -1)) { $best[$a][$v] = $score; $out[$a][$v] = $p['slug']; }
        }
    }
    foreach ($out as &$o) uksort($o, 'strnatcasecmp');
    unset($o);
    return $out;
}

// Placeholder icon for a product without a photo.
function category_icon(string $slug): string {
    return category_map()[$slug]['icon'] ?? null ?: 'devices';
}

// Pick $n products sorted by $cmp, skipping ids already shown in an earlier section.
function pick(array $products, callable $cmp, int $n, array &$used): array {
    usort($products, $cmp);
    $out = [];
    foreach ($products as $p) {
        if (in_array($p['id'], $used, true)) continue;
        $out[] = $p; $used[] = $p['id'];
        if (count($out) === $n) break;
    }
    return $out;
}

function slugify(string $s): string { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-'); }

// Filter groups for a category: [['name'=>..., 'slug'=>..., 'values'=>[labels]], ...]
function catalog_filter_defs(string $catSlug): array {
    if ($pdo = db()) {
        try {
            $st = $pdo->prepare("SELECT fa.id, fa.name, fa.slug, fv.label FROM filter_attributes fa
                                 JOIN categories c ON c.id=fa.category_id
                                 LEFT JOIN filter_values fv ON fv.attribute_id=fa.id
                                 WHERE c.slug=? ORDER BY fa.sort_order, fv.sort_order");
            $st->execute([$catSlug]);
            $out = [];
            foreach ($st->fetchAll() as $r) {
                $out[$r['id']] ??= ['name' => $r['name'], 'slug' => $r['slug'], 'values' => []];
                if ($r['label'] !== null) $out[$r['id']]['values'][] = $r['label'];
            }
            return array_values($out);
        } catch (Throwable $e) {}
    }
    return sample()['filters'][$catSlug] ?? [];
}
