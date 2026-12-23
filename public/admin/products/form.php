<?php
require_once __DIR__ . '/../../../app/core/admin_products.php';
admin_session_boot();
$admin = require_admin(['super_admin', 'manager']);
$pdo = db(); if (!$pdo) exit('Database not connected.');

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
$product = null; $images = [];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?'); $st->execute([$id]); $product = $st->fetch();
    if (!$product) { flash('That product does not exist.', 'err'); header('Location: /admin/products/index.php'); exit; }
    $st = $pdo->prepare('SELECT id, image_path, is_primary FROM product_images WHERE product_id = ? ORDER BY sort_order, id'); $st->execute([$id]); $images = $st->fetchAll();
}

$errors = []; $topError = '';
// Starting values: the saved product, or blanks for a new one.
$v = $product ?: ['name' => '', 'model_number' => '', 'sku' => '', 'short_description' => '', 'description' => '', 'highlights' => '', 'purchase_price' => '', 'mrp' => '', 'selling_price' => '',
    'stock_qty' => '', 'low_stock_threshold' => 3, 'warranty_info' => '', 'delivery_info' => 'Free delivery on orders above ₹10,000', 'is_featured' => 0, 'is_active' => 1, 'category_id' => (int)($_GET['category'] ?? 0), 'brand_id' => 0];
$v['new_brand'] = ''; $specs = []; $selectedFilters = [];
if ($product) {
    $st = $pdo->prepare('SELECT spec_group, spec_key, spec_value FROM product_specifications WHERE product_id = ? ORDER BY sort_order'); $st->execute([$id]);
    foreach ($st->fetchAll() as $r) $specs[] = [$r['spec_group'], $r['spec_key'], $r['spec_value']];
    $st = $pdo->prepare('SELECT filter_value_id FROM product_filter_values WHERE product_id = ?'); $st->execute([$id]); $selectedFilters = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // When a form is bigger than post_max_size PHP drops everything, including the security token.
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { $topError = 'Those images are too large together, so nothing was saved. Use smaller images, up to ' . mb_label(upload_total_limit()) . ' in total.'; }
    elseif (!csrf_check($_POST['csrf'] ?? null)) { $topError = 'Your session expired. Please try again.'; }
    else {
        [$clean, $errors] = product_validate($pdo, $_POST, $id);
        $existingCount = count($images) - count(array_filter(array_map('intval', (array)($_POST['remove_image'] ?? [])), fn($x) => in_array($x, array_column($images, 'id'))));
        [$newPaths, $imgErrors] = save_uploaded_images($_FILES['images'] ?? [], $existingCount);
        if ($imgErrors) $errors['images'] = implode(' ', $imgErrors);
        if (!$errors) {
            $res = product_save($pdo, $id, $clean, $newPaths, array_map('intval', (array)($_POST['remove_image'] ?? [])), isset($_POST['primary_image']) ? (int)$_POST['primary_image'] : null);
            if ($res['ok']) { $msg = $id ? 'Product updated.' : 'Product added.';
                if ($clean['stock_qty'] === 0) flash($msg . ' Stock is 0, so customers cannot see it in the store. Edit it to add stock.', 'err');
                elseif (!$clean['is_active']) flash($msg . ' It is hidden from the store.');
                else flash($msg . ' It is visible in the store.'); header('Location: /admin/products/index.php'); exit; }
            $topError = $res['error'];
        } else { delete_image_files($newPaths); $topError = 'Please fix the highlighted fields.'; }
        // Keep what the admin typed.
        $v = array_merge($v, $clean); $specs = array_map(fn($s) => [$s[0], $s[1], $s[2]], $clean['specs']); $selectedFilters = $clean['filter_values'];
        $v['mrp'] = $_POST['mrp'] ?? ''; $v['selling_price'] = $_POST['selling_price'] ?? ''; $v['purchase_price'] = $_POST['purchase_price'] ?? ''; $v['stock_qty'] = $_POST['stock_qty'] ?? '';
    }
}

$cats   = $pdo->query('SELECT id, parent_id, name, slug, is_active FROM categories ORDER BY sort_order, name')->fetchAll();
$brands = $pdo->query('SELECT id, name, is_active FROM brands ORDER BY name = "Other", name')->fetchAll();
$brands = array_filter($brands, fn($b) => $b['is_active'] || (int)$b['id'] === (int)$v['brand_id']);   // ticked in Brands & Categories, or already on this product
$filterGroups = [];   // category id => attribute => [value id => label]
foreach ($pdo->query('SELECT fa.category_id, fa.name AS attr, fv.id, fv.label FROM filter_attributes fa JOIN filter_values fv ON fv.attribute_id = fa.id ORDER BY fa.sort_order, fv.sort_order')->fetchAll() as $r)
    $filterGroups[$r['category_id']][$r['attr']][$r['id']] = $r['label'];
// Rows that belong to the category's ready-made fields go there; the rest stay as free rows.
$sets = spec_sets($cats);
[$tplValues, $specs] = spec_split($specs, $sets[(int)$v['category_id']] ?? null);
$maxValue = spec_value_max($pdo);
if (!$specs) $specs[] = ['General', '', ''];

$title = $id ? 'Edit product' : 'Add product'; $navActive = $id ? 'products' : 'add';
include __DIR__ . '/../../../views/admin/header.php';

function ferr(array $errors, string $k): string { return isset($errors[$k]) ? '<span class="font-body text-body-sm text-light-error">' . e($errors[$k]) . '</span>' : ''; }
function inp(string $name, string $label, $val, array $errors, string $type = 'text', string $attrs = '', string $cls = ''): void { ?>
  <label class="flex flex-col gap-1 <?= $cls ?>"><span class="font-label text-label-md text-light-on-surface-variant"><?= e($label) ?></span>
    <input type="<?= $type ?>" name="<?= $name ?>" value="<?= e($val) ?>" <?= $attrs ?> class="rounded border <?= isset($errors[$name]) ? 'border-light-error' : 'border-light-outline-variant' ?> bg-light-surface-container-lowest px-3 py-2.5 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary">
    <?= ferr($errors, $name) ?></label>
<?php }
$card = 'bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-lg shadow-sm flex flex-col gap-gutter-md';
?>
<div class="flex items-center justify-between mb-gutter-lg">
  <h1 class="font-headline text-headline-md md:text-headline-lg"><?= e($title) ?></h1>
  <a href="/admin/products/index.php" class="font-label text-label-lg text-light-primary hover:underline">Back to products</a>
</div>
<?php if ($topError): ?><div role="alert" class="mb-gutter-md rounded-md border border-light-error bg-light-error-container text-light-on-error-container px-gutter-md py-3"><?= e($topError) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="flex flex-col gap-gutter-lg" data-product-form>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <section class="<?= $card ?>"><div class="flex flex-wrap items-center justify-between gap-gutter-sm"><h2 class="font-headline text-headline-sm">Basic details</h2><a href="/admin/catalog/index.php" target="_blank" rel="noopener" class="font-label text-label-md text-light-primary hover:underline">Choose which brands and categories appear</a></div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
      <?php inp('name', 'Product name', $v['name'], $errors, 'text', 'required maxlength="255"', 'md:col-span-2'); ?>
      <div class="flex flex-col gap-1 min-w-0"><span class="font-label text-label-md text-light-on-surface-variant">Category</span>
        <select name="category_id" required data-category data-search-select="Search categories" data-search-none="No category found." aria-label="Category" class="w-full min-w-0 rounded border <?= isset($errors['category_id']) ? 'border-light-error' : 'border-light-outline-variant' ?> px-3 py-2.5">
          <option value="">Select category</option><?= category_options($cats, (int)$v['category_id']) ?></select><?= ferr($errors, 'category_id') ?></div>
      <div class="flex flex-col gap-1"><span class="font-label text-label-md text-light-on-surface-variant">Brand</span>
        <div class="flex gap-gutter-sm">
          <select name="brand_id" data-search-select="Search brands" data-search-none="No brand found. Type it in the new brand box." aria-label="Brand" class="flex-1 min-w-0 rounded border <?= isset($errors['brand_id']) ? 'border-light-error' : 'border-light-outline-variant' ?> px-3 py-2.5"><option value="">Select brand</option>
            <?php foreach ($brands as $b): ?><option value="<?= $b['id'] ?>" <?= (int)$v['brand_id'] === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select>
          <input type="text" name="new_brand" value="<?= e($v['new_brand']) ?>" placeholder="or new brand" maxlength="100" class="w-36 rounded border border-light-outline-variant px-3 py-2.5"></div><?= ferr($errors, 'brand_id') ?></div>
      <?php inp('model_number', 'Model number', $v['model_number'], $errors, 'text', 'required maxlength="100"'); inp('sku', 'SKU (optional)', $v['sku'] ?? '', $errors, 'text', 'maxlength="100"'); ?>
      <?php inp('short_description', 'Short description (shown on cards)', $v['short_description'] ?? '', $errors, 'text', 'maxlength="500"', 'md:col-span-2'); ?>
      <label class="flex flex-col gap-1 md:col-span-2"><span class="font-label text-label-md text-light-on-surface-variant">Full description</span>
        <textarea name="description" rows="5" maxlength="20000" class="rounded border border-light-outline-variant px-3 py-2.5"><?= e($v['description'] ?? '') ?></textarea></label>
      <label class="flex flex-col gap-1 md:col-span-2"><span class="font-label text-label-md text-light-on-surface-variant">Features &amp; highlights (one per line, for example "Copper coil: Lasts longer")</span>
        <textarea name="highlights" rows="4" maxlength="5000" class="rounded border border-light-outline-variant px-3 py-2.5"><?= e($v['highlights'] ?? '') ?></textarea></label>
    </div></section>

  <section class="<?= $card ?>"><h2 class="font-headline text-headline-sm">Pricing &amp; stock</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-gutter-md">
      <?php inp('mrp', 'MRP (original price) ₹', $v['mrp'], $errors, 'text', 'required inputmode="decimal"'); inp('selling_price', 'Selling price ₹', $v['selling_price'], $errors, 'text', 'required inputmode="decimal"');
            inp('purchase_price', 'Purchase price ₹ (private)', $v['purchase_price'], $errors, 'text', 'inputmode="decimal"'); inp('stock_qty', 'Stock quantity', $v['stock_qty'], $errors, 'text', 'required inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="off" title="Whole number, digits only"');
            inp('low_stock_threshold', 'Low-stock alert at', $v['low_stock_threshold'], $errors, 'text', 'inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="off" title="Whole number, digits only"'); ?>
      <div class="flex flex-col justify-end"><p class="font-body text-body-sm text-light-on-surface-variant" data-discount-hint>Discount is calculated automatically.</p></div>
    </div></section>

  <section class="<?= $card ?>"><h2 class="font-headline text-headline-sm">Filters</h2>
    <p class="font-body text-body-sm text-light-on-surface-variant">These drive the filters on the category page (capacity, energy rating, and so on). They depend on the category you choose.</p>
    <p class="font-body text-body-sm text-light-on-surface-variant" data-no-filters>Choose a category to see its filters.</p>
    <?php foreach ($filterGroups as $catId => $attrs): ?>
      <div data-filter-group="<?= (int)$catId ?>" hidden class="flex flex-col gap-gutter-md">
        <?php foreach ($attrs as $attr => $values): ?>
          <fieldset><legend class="font-label text-label-lg mb-1"><?= e($attr) ?></legend>
            <div class="flex flex-wrap gap-x-gutter-lg gap-y-gutter-xs">
              <?php foreach ($values as $fid => $label): ?>
                <label class="inline-flex items-center gap-gutter-xs"><input type="checkbox" name="filter_values[]" value="<?= $fid ?>" <?= in_array($fid, $selectedFilters, true) ? 'checked' : '' ?> class="rounded border-light-outline text-light-primary"><span class="font-body text-body-md"><?= e($label) ?></span></label>
              <?php endforeach; ?></div></fieldset>
        <?php endforeach; ?></div>
    <?php endforeach; ?></section>

  <section class="<?= $card ?>"><h2 class="font-headline text-headline-sm">Technical specifications</h2>
    <?php foreach (array_keys(SPEC_TEMPLATES) as $set): $ids = array_keys($sets, $set, true); if (!$ids) continue; $n = 0; ?>
    <div data-spec-template="<?= implode(' ', $ids) ?>" hidden class="flex flex-col gap-gutter-lg">
      <p class="font-body text-body-md text-light-on-surface-variant">Fill in what you know. Empty fields are not shown to customers. Brand and model are added for you.</p>
      <?php foreach (spec_template($set) as $group => $fields): ?>
      <fieldset class="border-t border-light-outline-variant pt-gutter-md"><legend class="font-headline text-label-lg text-light-primary pr-gutter-sm"><?= e($group) ?></legend>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-gutter-md">
        <?php foreach ($fields as $name => [$eg, $opt]): $fid = 'spec-' . $set . '-' . ++$n; $val = $tplValues[strtolower($name)] ?? ''; $long = !empty($opt['long']); ?>
          <div class="flex flex-col gap-1 <?= $long ? 'sm:col-span-2 lg:col-span-3' : '' ?>"><label for="<?= $fid ?>" class="font-label text-label-md text-light-on-surface-variant"><?= e($name) ?></label>
            <input type="hidden" name="spec_group[]" value="<?= e($group) ?>"><input type="hidden" name="spec_key[]" value="<?= e($name) ?>">
            <?php if ($long): ?><textarea id="<?= $fid ?>" name="spec_value[]" rows="3" maxlength="<?= $maxValue ?>" placeholder="e.g. <?= e($eg) ?>" class="rounded border border-light-outline-variant px-3 py-2 text-body-md"><?= e($val) ?></textarea>
            <?php else: ?><input type="text" id="<?= $fid ?>" name="spec_value[]" value="<?= e($val) ?>" maxlength="<?= $maxValue ?>" placeholder="e.g. <?= e($eg) ?>" <?= isset($opt['list']) ? 'list="' . $fid . '-l"' : '' ?> autocomplete="off" class="rounded border border-light-outline-variant px-3 py-2 text-body-md">
            <?php if (isset($opt['list'])): ?><datalist id="<?= $fid ?>-l"><?php foreach ($opt['list'] as $o): ?><option value="<?= e($o) ?>"><?php endforeach; ?></datalist><?php endif; endif; ?></div>
        <?php endforeach; ?></div></fieldset>
      <?php endforeach; ?>
      <?php if ($maxValue < 3000): ?><p class="font-body text-body-sm text-warning">Each field can hold up to <?= $maxValue ?> characters. For longer warranty text, run <code>php bin/update-db.php</code> once.</p><?php endif; ?>
      <h3 class="font-headline text-label-lg border-t border-light-outline-variant pt-gutter-md">Other specifications (optional)</h3>
    </div>
    <?php endforeach; ?>
    <p class="font-body text-body-sm text-light-on-surface-variant">Rows with the same group are shown together. Use the group "Additional information" for longer notes such as What's in the box, Warranty or Installation. Rows in the group "Offers" appear under Available Offers.</p>
    <datalist id="spec-groups"><?php foreach (['General', 'Power', 'AC features', 'Performance', 'Build', 'Measurements', 'Item details', 'Offers', 'Additional information'] as $g): ?><option value="<?= $g ?>"><?php endforeach; ?></datalist>
    <div class="flex flex-col gap-gutter-sm" data-spec-rows>
      <div class="hidden sm:grid grid-cols-12 gap-gutter-sm font-label text-label-sm text-light-on-surface-variant"><span class="col-span-3">Group</span><span class="col-span-4">Name</span><span class="col-span-5">Value</span></div>
      <?php foreach ($specs as $s): ?>
        <div data-spec-row class="grid grid-cols-12 gap-gutter-sm">
          <input name="spec_group[]" value="<?= e($s[0]) ?>" placeholder="General" list="spec-groups" maxlength="100" class="col-span-12 sm:col-span-3 rounded border border-light-outline-variant px-3 py-2">
          <input name="spec_key[]" value="<?= e($s[1]) ?>" placeholder="e.g. Capacity" maxlength="120" class="col-span-12 sm:col-span-4 rounded border border-light-outline-variant px-3 py-2">
          <div class="col-span-12 sm:col-span-5 flex gap-gutter-sm">
            <input name="spec_value[]" value="<?= e($s[2]) ?>" placeholder="e.g. 1.5 Ton" maxlength="<?= $maxValue ?>" class="flex-1 min-w-0 rounded border border-light-outline-variant px-3 py-2">
            <button type="button" data-remove-spec <?= count($specs) < 2 ? 'hidden' : '' ?> aria-label="Remove this row" title="Remove this row" class="shrink-0 w-11 rounded border border-light-outline-variant text-light-error hover:border-light-error"><span class="material-symbols-outlined text-body-lg align-middle" aria-hidden="true">delete</span></button></div></div>
      <?php endforeach; ?></div>
    <button type="button" data-add-spec class="self-start inline-flex items-center gap-1 font-label text-label-lg text-light-primary hover:underline"><span class="material-symbols-outlined text-body-lg">add</span>Add another row</button></section>

  <section class="<?= $card ?>"><h2 class="font-headline text-headline-sm">Images</h2>
    <?php if ($images): ?>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-gutter-md">
        <?php foreach ($images as $im): ?>
          <div class="border border-light-outline-variant rounded p-2 flex flex-col gap-1">
            <div class="h-28 bg-light-surface-container-low rounded flex items-center justify-center overflow-hidden"><img src="<?= e(asset($im['image_path'])) ?>" alt="" class="max-h-full object-contain"></div>
            <label class="flex items-center gap-1 font-body text-body-sm"><input type="radio" name="primary_image" value="<?= (int)$im['id'] ?>" <?= $im['is_primary'] ? 'checked' : '' ?> class="text-light-primary">Main image</label>
            <label class="flex items-center gap-1 font-body text-body-sm text-light-error"><input type="checkbox" name="remove_image[]" value="<?= (int)$im['id'] ?>" class="rounded-sm">Remove</label></div>
        <?php endforeach; ?></div>
    <?php endif; ?>
    <label class="flex flex-col gap-1"><span class="font-label text-label-md text-light-on-surface-variant"><?= $images ? 'Add more images' : 'Upload images' ?> (JPG, PNG or WebP, up to <?= mb_label(upload_file_limit()) ?> each, <?= UPLOAD_MAX_IMAGES ?> per product). <?= $images ? '' : 'The first image becomes the main image. ' ?>You can choose them together or one at a time.</span>
      <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-image-input data-max-file="<?= upload_file_limit() ?>" data-max-total="<?= upload_total_limit() ?>" data-max-count="<?= UPLOAD_MAX_IMAGES ?>" aria-describedby="image-count image-problem" class="rounded border <?= isset($errors['images']) ? 'border-light-error' : 'border-light-outline-variant' ?> p-2"><?= ferr($errors, 'images') ?></label>
    <p id="image-count" aria-live="polite" data-image-count class="font-label text-label-lg text-light-primary"><?= count($images) ?> of <?= UPLOAD_MAX_IMAGES ?> images added, <?= max(0, UPLOAD_MAX_IMAGES - count($images)) ?> remaining</p>
    <p id="image-problem" role="alert" hidden data-image-problem class="font-body text-body-md text-light-error" style="overflow-wrap:anywhere"></p>
    <div class="flex flex-wrap gap-gutter-sm" data-image-preview></div></section>

  <section class="<?= $card ?>"><h2 class="font-headline text-headline-sm">Warranty, delivery &amp; visibility</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
      <?php inp('warranty_info', 'Warranty information', $v['warranty_info'] ?? '', $errors, 'text', 'maxlength="255" placeholder="e.g. 1 year product, 5 years compressor"'); inp('delivery_info', 'Delivery information', $v['delivery_info'] ?? '', $errors, 'text', 'maxlength="255"'); ?>
    </div>
    <div class="flex flex-wrap gap-gutter-lg">
      <label class="inline-flex items-center gap-gutter-sm"><input type="checkbox" name="is_active" value="1" <?= !empty($v['is_active']) ? 'checked' : '' ?> class="rounded border-light-outline text-light-primary"><span class="font-body text-body-md">Visible in the store</span></label>
      <label class="inline-flex items-center gap-gutter-sm"><input type="checkbox" name="is_featured" value="1" <?= !empty($v['is_featured']) ? 'checked' : '' ?> class="rounded border-light-outline text-light-primary"><span class="font-body text-body-md">Featured (shown in Recommended)</span></label>
    </div></section>

  <div class="flex gap-gutter-md sticky bottom-0 bg-light-surface/95 py-gutter-md">
    <button class="px-gutter-xl py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90"><?= $id ? 'Save changes' : 'Add product' ?></button>
    <a href="/admin/products/index.php" class="px-gutter-lg py-3 rounded border border-light-outline-variant font-headline text-label-lg hover:border-light-primary">Cancel</a>
  </div>
</form>
<?php include __DIR__ . '/../../../views/admin/footer.php'; ?>
