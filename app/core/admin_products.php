<?php
require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/spec_templates.php';

function money_input($v): ?float {
    $v = str_replace([',', '₹', ' '], '', (string)$v);
    return is_numeric($v) && $v >= 0 && $v < 10000000 ? round((float)$v, 2) : null;
}

// <option>s for a category select, listed under their group, with types indented under their category.
// Unticked categories (is_active = 0) are left out, except the selected one. A type stays listed when only its category is unticked.
function category_options(array $cats, int $selected): string {
    $kids = [];
    foreach ($cats as $c) $kids[(int)$c['parent_id']][] = $c;
    $opt = function (array $c, string $pad = '') use ($selected, &$opt, $kids): string {
        $sel = (int)$c['id'] === $selected; $show = $sel || !empty($c['is_active']); $h = '';
        if ($show) $h = '<option value="' . (int)$c['id'] . '"' . ($sel ? ' selected' : '') . '>' . $pad . e($c['name']) . '</option>';
        foreach ($kids[(int)$c['id']] ?? [] as $k) $h .= $opt($k, $show ? $pad . '&nbsp;&nbsp;&nbsp;&nbsp;' : $pad);
        return $h;
    };
    $html = '';
    foreach ($kids[0] ?? [] as $top) {
        $in = $kids[(int)$top['id']] ?? [];
        if (!$in) { $html .= $opt($top); continue; }
        $own = (int)$top['id'] === $selected ? '<option value="' . (int)$top['id'] . '" selected>' . e($top['name']) . '</option>' : '';
        $inside = $own . implode('', array_map(fn($c) => $opt($c), $in));
        if ($inside !== '') $html .= '<optgroup label="' . e($top['name']) . '">' . $inside . '</optgroup>';
    }
    return $html;
}

// Validate the posted product form. Returns [clean values, errors by field].
function product_validate(PDO $pdo, array $in, ?int $id): array {
    $e = []; $t = fn($k, $max) => substr(trim((string)($in[$k] ?? '')), 0, $max);
    $c = [
        'name' => $t('name', 255), 'model_number' => $t('model_number', 100), 'sku' => $t('sku', 100),
        'short_description' => $t('short_description', 500), 'description' => substr(trim((string)($in['description'] ?? '')), 0, 20000),
        'highlights' => substr(trim((string)($in['highlights'] ?? '')), 0, 5000),
        'warranty_info' => $t('warranty_info', 255), 'delivery_info' => $t('delivery_info', 255),
        'category_id' => (int)($in['category_id'] ?? 0), 'brand_id' => (int)($in['brand_id'] ?? 0), 'new_brand' => $t('new_brand', 100),
        'is_featured' => !empty($in['is_featured']) ? 1 : 0, 'is_active' => !empty($in['is_active']) ? 1 : 0,
        'stock_qty' => filter_var($in['stock_qty'] ?? '', FILTER_VALIDATE_INT), 'low_stock_threshold' => filter_var($in['low_stock_threshold'] ?? 3, FILTER_VALIDATE_INT),
        'mrp' => money_input($in['mrp'] ?? ''), 'selling_price' => money_input($in['selling_price'] ?? ''),
        'purchase_price' => ($in['purchase_price'] ?? '') === '' ? 0.0 : money_input($in['purchase_price']),
    ];
    if (strlen($c['name']) < 3)            $e['name'] = 'Enter the product name (at least 3 characters).';
    if ($c['model_number'] === '')         $e['model_number'] = 'Enter the model number.';
    $st = $pdo->prepare('SELECT 1 FROM categories WHERE id = ?'); $st->execute([$c['category_id']]);
    if (!$st->fetchColumn())               $e['category_id'] = 'Choose a category.';
    if ($c['new_brand'] === '') {
        $st = $pdo->prepare('SELECT 1 FROM brands WHERE id = ?'); $st->execute([$c['brand_id']]);
        if (!$st->fetchColumn())           $e['brand_id'] = 'Choose a brand or type a new one.';
    }
    if ($c['mrp'] === null || $c['mrp'] <= 0)                  $e['mrp'] = 'Enter the MRP (original price).';
    if ($c['selling_price'] === null || $c['selling_price'] <= 0) $e['selling_price'] = 'Enter the selling price.';
    elseif ($c['mrp'] !== null && $c['selling_price'] > $c['mrp']) $e['selling_price'] = 'Selling price cannot be higher than the MRP.';
    if ($c['purchase_price'] === null)     $e['purchase_price'] = 'Enter a valid purchase price or leave it empty.';
    if ($c['stock_qty'] === false || $c['stock_qty'] < 0 || $c['stock_qty'] > 100000) $e['stock_qty'] = 'Enter the stock quantity (0 or more).';
    if ($c['low_stock_threshold'] === false || $c['low_stock_threshold'] < 0) $c['low_stock_threshold'] = 3;
    if ($c['sku'] !== '') {
        $st = $pdo->prepare('SELECT id FROM products WHERE sku = ? AND id <> ?'); $st->execute([$c['sku'], $id ?? 0]);
        if ($st->fetchColumn())            $e['sku'] = 'This SKU is already used by another product.';
    }
    // Specifications: parallel arrays, blank rows ignored.
    $c['specs'] = []; $maxValue = spec_value_max($pdo);
    foreach ((array)($in['spec_key'] ?? []) as $i => $k) {
        $k = substr(trim((string)$k), 0, 120); $v = mb_substr(trim(str_replace("\r\n", "\n", (string)($in['spec_value'][$i] ?? ''))), 0, $maxValue);
        $g = substr(trim((string)($in['spec_group'][$i] ?? '')), 0, 100) ?: 'General';
        if ($k !== '' && $v !== '') $c['specs'][] = [$g, $k, $v];
        if (count($c['specs']) >= 100) break;
    }
    // Filter values must belong to the chosen category.
    $c['filter_values'] = [];
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)($in['filter_values'] ?? [])))));
    if ($ids && !isset($e['category_id'])) {
        $q = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT fv.id FROM filter_values fv JOIN filter_attributes fa ON fa.id = fv.attribute_id WHERE fa.category_id = ? AND fv.id IN ($q)");
        $st->execute(array_merge([$c['category_id']], $ids));
        $c['filter_values'] = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
    return [$c, $e];
}

function unique_slug(PDO $pdo, string $table, string $base, ?int $selfId = null): string {
    $base = slugify($base) ?: 'item'; $slug = $base; $n = 2;
    $st = $pdo->prepare("SELECT id FROM $table WHERE slug = ?");
    while (true) {
        $st->execute([$slug]); $found = $st->fetchColumn();
        if (!$found || (int)$found === $selfId) return $slug;
        $slug = $base . '-' . $n++;
    }
}

// Inserts or updates a product with its specs, filters and images in ONE transaction.
// $newImages: paths already saved to disk. $removeImageIds / $primaryImageId only apply when editing.
function product_save(PDO $pdo, ?int $id, array $c, array $newImages, array $removeImageIds = [], ?int $primaryImageId = null): array {
    $filesToDelete = [];
    try {
        $pdo->beginTransaction();
        $brandId = $c['brand_id'];
        if ($c['new_brand'] !== '') {
            $st = $pdo->prepare('SELECT id FROM brands WHERE name = ?'); $st->execute([$c['new_brand']]);
            $brandId = (int)$st->fetchColumn();
            if (!$brandId) {
                $pdo->prepare('INSERT INTO brands (name, slug) VALUES (?, ?)')->execute([$c['new_brand'], unique_slug($pdo, 'brands', $c['new_brand'])]);
                $brandId = (int)$pdo->lastInsertId();
            }
        }
        $emi = round($c['selling_price'] / 12);
        $vals = [$c['category_id'], $brandId, $c['name'], $c['model_number'], $c['sku'] ?: null, $c['short_description'] ?: null, $c['description'] ?: null,
                 $c['highlights'] ?: null, $c['purchase_price'], $c['mrp'], $c['selling_price'], $c['stock_qty'], $c['low_stock_threshold'],
                 $c['warranty_info'] ?: null, $c['delivery_info'] ?: null, $emi, $c['is_featured'], $c['is_active']];
        if ($id === null) {
            $pdo->prepare('INSERT INTO products (category_id, brand_id, name, model_number, sku, short_description, description, highlights, purchase_price, mrp, selling_price,
                           stock_qty, low_stock_threshold, warranty_info, delivery_info, emi_from, is_featured, is_active, slug) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute(array_merge($vals, [unique_slug($pdo, 'products', $c['name'] . '-' . $c['model_number'])]));
            $id = (int)$pdo->lastInsertId();
        } else {
            $pdo->prepare('UPDATE products SET category_id=?, brand_id=?, name=?, model_number=?, sku=?, short_description=?, description=?, highlights=?, purchase_price=?, mrp=?,
                           selling_price=?, stock_qty=?, low_stock_threshold=?, warranty_info=?, delivery_info=?, emi_from=?, is_featured=?, is_active=? WHERE id=?')
                ->execute(array_merge($vals, [$id]));
        }
        $pdo->prepare('DELETE FROM product_specifications WHERE product_id = ?')->execute([$id]);
        $ins = $pdo->prepare('INSERT INTO product_specifications (product_id, spec_group, spec_key, spec_value, sort_order) VALUES (?,?,?,?,?)');
        foreach ($c['specs'] as $i => [$g, $k, $v]) $ins->execute([$id, $g, $k, $v, $i]);

        $pdo->prepare('DELETE FROM product_filter_values WHERE product_id = ?')->execute([$id]);
        $ins = $pdo->prepare('INSERT INTO product_filter_values (product_id, filter_value_id) VALUES (?,?)');
        foreach ($c['filter_values'] as $fv) $ins->execute([$id, $fv]);

        if ($removeImageIds) {
            $q = implode(',', array_fill(0, count($removeImageIds), '?'));
            $st = $pdo->prepare("SELECT id, image_path FROM product_images WHERE product_id = ? AND id IN ($q)");
            $st->execute(array_merge([$id], $removeImageIds));
            foreach ($st->fetchAll() as $r) { $filesToDelete[] = $r['image_path']; $pdo->prepare('DELETE FROM product_images WHERE id = ?')->execute([$r['id']]); }
        }
        $st = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM product_images WHERE product_id = ?'); $st->execute([$id]); $order = (int)$st->fetchColumn();
        $ins = $pdo->prepare('INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (?,?,?,0,?)');
        foreach ($newImages as $p) $ins->execute([$id, $p, $c['name'], $order++]);

        // Exactly one main image: the chosen one if it still exists, otherwise the first.
        $st = $pdo->prepare('SELECT id FROM product_images WHERE product_id = ? ORDER BY sort_order, id'); $st->execute([$id]);
        $all = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        if ($all) {
            $main = in_array($primaryImageId, $all, true) ? $primaryImageId : $all[0];
            $pdo->prepare('UPDATE product_images SET is_primary = (id = ?) WHERE product_id = ?')->execute([$main, $id]);
        }
        $pdo->commit();
        delete_image_files($filesToDelete);
        return ['ok' => true, 'id' => $id];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        delete_image_files($newImages);            // do not leave orphan files behind
        error_log('product_save failed: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'The product could not be saved. Please try again.'];
    }
}
