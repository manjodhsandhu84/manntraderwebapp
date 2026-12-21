<?php
require_once __DIR__ . '/../../../app/core/admin_products.php';
admin_session_boot();
$admin = require_admin(['super_admin', 'manager']);
$pdo = db(); if (!$pdo) exit('Database not connected.');

// Actions: enable/disable and delete (POST + CSRF only).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!csrf_check($_POST['csrf'] ?? null) || !$pid) { flash('Session expired. Please try again.', 'err'); }
    elseif (($_POST['action'] ?? '') === 'toggle') {
        $pdo->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = ?')->execute([$pid]); flash('Product visibility updated.');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        if ($admin['role'] !== 'super_admin') flash('Only a Super Admin can delete products. You can disable it instead.', 'err');
        else {
            $st = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = ?'); $st->execute([$pid]); $files = $st->fetchAll(PDO::FETCH_COLUMN);
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$pid]); delete_image_files($files); flash('Product deleted.');
        }
    }
    $back = preg_match('/^\?[a-zA-Z0-9=&%_.+-]*$/', (string)($_POST['back'] ?? '')) ? $_POST['back'] : '';
    header('Location: /admin/products/index.php' . $back);
    exit;
}

$q = substr(trim((string)($_GET['q'] ?? '')), 0, 80); $cat = (int)($_GET['category'] ?? 0); $page = max(1, (int)($_GET['page'] ?? 1)); $per = 15;
$where = ['1=1']; $args = [];
if ($q !== '')  { $where[] = '(p.name LIKE ? OR p.model_number LIKE ? OR b.name LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
if ($cat)       { $where[] = 'p.category_id = ?'; $args[] = $cat; }
$w = implode(' AND ', $where);
$st = $pdo->prepare("SELECT COUNT(*) FROM products p JOIN brands b ON b.id = p.brand_id WHERE $w"); $st->execute($args); $total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$st = $pdo->prepare("SELECT p.id, p.name, p.model_number, p.mrp, p.selling_price, p.stock_qty, p.low_stock_threshold, p.is_active, b.name AS brand, c.name AS category,
    (SELECT image_path FROM product_images i WHERE i.product_id = p.id ORDER BY is_primary DESC, sort_order LIMIT 1) AS image
    FROM products p JOIN brands b ON b.id = p.brand_id JOIN categories c ON c.id = p.category_id WHERE $w ORDER BY p.id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($args); $rows = $st->fetchAll();
$cats = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$qs = fn(array $o = []) => '?' . http_build_query(array_filter(array_merge(['q' => $q, 'category' => $cat ?: '', 'page' => $page], $o)));

$title = 'Products'; $navActive = 'products';
include __DIR__ . '/../../../views/admin/header.php';
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md mb-gutter-lg">
  <h1 class="font-headline text-headline-md md:text-headline-lg">Products <span class="text-light-on-surface-variant text-headline-sm tabular-nums">(<?= $total ?>)</span></h1>
  <a href="/admin/products/form.php" class="inline-flex items-center gap-1 px-gutter-lg py-2.5 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90"><span class="material-symbols-outlined text-body-lg">add</span>Add product</a>
</div>
<form method="get" class="flex flex-wrap gap-gutter-sm mb-gutter-md">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, model or brand" class="flex-1 min-w-[200px] rounded border border-light-outline-variant px-3 py-2 focus:border-light-primary focus:ring-1 focus:ring-light-primary">
  <select name="category" class="rounded border border-light-outline-variant px-3 py-2"><option value="">All categories</option>
    <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <button class="px-gutter-md py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest font-label text-label-lg hover:border-light-primary">Filter</button>
</form>
<div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-x-auto">
  <table class="w-full text-left font-body text-body-sm">
    <thead class="bg-light-surface-container-low font-label text-label-md text-light-on-surface-variant"><tr>
      <th class="p-3">Product</th><th class="p-3">Category</th><th class="p-3 text-right">Price</th><th class="p-3 text-right">Stock</th><th class="p-3">Status</th><th class="p-3 text-right">Actions</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="6" class="p-gutter-xl text-center text-light-on-surface-variant">No products found. <a class="text-light-primary hover:underline" href="/admin/products/form.php">Add your first product</a>.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): $low = $r['stock_qty'] <= $r['low_stock_threshold']; ?>
      <tr class="border-t border-light-outline-variant">
        <td class="p-3"><div class="flex items-center gap-gutter-sm">
          <span class="w-12 h-12 shrink-0 rounded bg-light-surface-container-low flex items-center justify-center overflow-hidden">
            <?php if ($r['image']): ?><img src="<?= e(asset($r['image'])) ?>" alt="" class="w-full h-full object-contain"><?php else: ?><span class="material-symbols-outlined text-light-outline">image</span><?php endif; ?></span>
          <div><a href="/admin/products/form.php?id=<?= (int)$r['id'] ?>" class="font-semibold hover:text-light-primary"><?= e($r['name']) ?></a><p class="text-light-on-surface-variant"><?= e($r['brand']) ?> · <?= e($r['model_number']) ?></p></div></div></td>
        <td class="p-3"><?= e($r['category']) ?></td>
        <td class="p-3 text-right tabular-nums"><?= money($r['selling_price']) ?><?php if ($r['mrp'] > $r['selling_price']): ?><p class="text-light-on-surface-variant line-through"><?= money($r['mrp']) ?></p><?php endif; ?></td>
        <td class="p-3 text-right tabular-nums <?= $r['stock_qty'] == 0 ? 'text-light-error font-semibold' : ($low ? 'text-light-secondary font-semibold' : '') ?>"><?= (int)$r['stock_qty'] ?></td>
        <td class="p-3"><span class="px-2 py-0.5 rounded font-label text-label-sm <?= $r['is_active'] ? 'bg-success text-on-success' : 'bg-light-surface-container text-light-on-surface-variant' ?>"><?= $r['is_active'] ? 'Visible' : 'Hidden' ?></span></td>
        <td class="p-3"><div class="flex justify-end items-center gap-gutter-sm">
          <a href="/admin/products/form.php?id=<?= (int)$r['id'] ?>" class="font-label text-label-md text-light-primary hover:underline">Edit</a>
          <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="back" value="<?= e($qs()) ?>">
            <button class="font-label text-label-md text-light-primary hover:underline"><?= $r['is_active'] ? 'Hide' : 'Show' ?></button></form>
          <?php if ($admin['role'] === 'super_admin'): ?>
          <form method="post" data-confirm="Delete this product permanently? This cannot be undone."><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="back" value="<?= e($qs()) ?>">
            <button class="font-label text-label-md text-light-error hover:underline">Delete</button></form><?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php if ($pages > 1): ?>
<nav class="flex justify-center gap-gutter-xs mt-gutter-md" aria-label="Pagination">
  <?php for ($i = 1; $i <= $pages; $i++): ?><a href="<?= e($qs(['page' => $i])) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?> class="w-9 h-9 inline-flex items-center justify-center rounded font-label text-label-md tabular-nums <?= $i === $page ? 'bg-light-primary text-light-on-primary' : 'border border-light-outline-variant bg-light-surface-container-lowest' ?>"><?= $i ?></a><?php endfor; ?>
</nav>
<?php endif; ?>
<?php include __DIR__ . '/../../../views/admin/footer.php'; ?>
