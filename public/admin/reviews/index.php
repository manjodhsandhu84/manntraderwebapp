<?php
require_once __DIR__ . '/../../../app/core/admin.php';
require_once __DIR__ . '/../../../app/core/reviews.php';
admin_session_boot();
$admin = require_admin(['super_admin', 'manager']);
$pdo = db(); if (!$pdo) exit('Database not connected.');
$isSuper = $admin['role'] === 'super_admin';
$show = input_str($_GET, 'show') === 'published' ? 'published' : 'waiting';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $st = $pdo->prepare('SELECT product_id FROM reviews WHERE id = ?'); $st->execute([$id ?: 0]); $pid = (int)$st->fetchColumn();
    $action = input_str($_POST, 'action');
    if (!csrf_check($_POST['csrf'] ?? null)) flash('Your session expired. Please try again.', 'err');
    elseif (!$pid) flash('That review no longer exists.', 'err');
    elseif ($action === 'publish' || $action === 'hide') {
        $pdo->prepare('UPDATE reviews SET is_approved = ? WHERE id = ?')->execute([$action === 'publish' ? 1 : 0, $id]);
        review_sync($pdo, $pid); flash($action === 'publish' ? 'Review published.' : 'Review hidden.');
    } elseif ($action === 'delete') {
        if (!$isSuper) flash('Only a Super Admin can delete reviews. You can leave it unpublished instead.', 'err');
        else { $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]); if ($show === 'published') review_sync($pdo, $pid); flash('Review deleted.'); }
    }
    header('Location: /admin/reviews/index.php?show=' . $show, true, 303); exit;
}

$count = $pdo->query('SELECT is_approved, COUNT(*) FROM reviews GROUP BY is_approved')->fetchAll(PDO::FETCH_KEY_PAIR);
$tabs = ['waiting' => ['Waiting', (int)($count[0] ?? 0)], 'published' => ['Published', (int)($count[1] ?? 0)]];
$per = 20; $total = $tabs[$show][1]; $pages = max(1, (int)ceil($total / $per)); $page = max(1, min($pages, (int)input_str($_GET, 'page', '1')));
$st = $pdo->prepare('SELECT r.*, UNIX_TIMESTAMP(r.created_at) AS ts, u.name AS customer, p.name AS product, p.slug FROM reviews r JOIN users u ON u.id = r.user_id JOIN products p ON p.id = r.product_id
                     WHERE r.is_approved = ? ORDER BY r.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per));
$st->execute([$show === 'published' ? 1 : 0]); $rows = $st->fetchAll();

$title = 'Reviews'; $navActive = 'reviews';
include __DIR__ . '/../../../views/admin/header.php';
$btn = function (array $r, string $action, string $label, string $cls) use ($show) { ?>
  <form method="post" action="/admin/reviews/index.php?show=<?= $show ?>" <?= $action === 'delete' ? 'data-confirm="Delete this review permanently?"' : '' ?>><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="<?= $action ?>"><button class="font-label text-label-md <?= $cls ?>"><?= $label ?></button></form>
<?php }; ?>
<h1 class="font-headline text-headline-md md:text-headline-lg">Reviews</h1>
<p class="font-body text-body-md text-light-on-surface-variant mb-gutter-lg">Only customers who received the product can write one. Customers see it after you publish it.</p>
<nav aria-label="Review status" class="flex gap-gutter-sm mb-gutter-md">
  <?php foreach ($tabs as $k => [$label, $n]): $on = $k === $show; ?><a href="/admin/reviews/index.php?show=<?= $k ?>" <?= $on ? 'aria-current="page"' : '' ?> class="px-3 py-1.5 rounded-full border font-label text-label-md <?= $on ? 'bg-light-primary text-light-on-primary border-light-primary' : 'bg-light-surface-container-lowest border-light-outline-variant hover:border-light-primary' ?>"><?= $label ?> (<?= $n ?>)</a><?php endforeach; ?>
</nav>
<div class="flex flex-col gap-gutter-md">
  <?php if (!$rows): ?><p class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-xl text-center text-light-on-surface-variant"><?= $show === 'waiting' ? 'No reviews are waiting.' : 'No published reviews yet.' ?></p><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md" style="overflow-wrap:anywhere">
      <?= stars_html((float)$r['rating']) ?>
      <?php if ($r['title']): ?><h2 class="font-label text-label-lg mt-1"><?= e($r['title']) ?></h2><?php endif; ?>
      <?php if ($r['comment']): ?><p class="font-body text-body-md mt-1" style="white-space:pre-line"><?= e($r['comment']) ?></p><?php endif; ?>
      <p class="font-body text-body-sm text-light-on-surface-variant mt-gutter-sm"><?= e($r['customer']) ?>, <?= date('j M Y', (int)$r['ts']) ?>, on <a href="/product.php?slug=<?= e(urlencode($r['slug'])) ?>" target="_blank" rel="noopener" class="text-light-primary hover:underline"><?= e($r['product']) ?></a></p>
      <div class="flex items-center gap-gutter-md mt-gutter-md">
        <?php $show === 'waiting' ? $btn($r, 'publish', 'Publish', 'px-3 py-1.5 rounded bg-success text-on-success hover:opacity-90') : $btn($r, 'hide', 'Hide', 'text-light-primary hover:underline');
              if ($isSuper) $btn($r, 'delete', 'Delete', 'text-light-error hover:underline'); ?></div>
    </article>
  <?php endforeach; ?>
</div>
<?php if ($pages > 1): ?><nav aria-label="Pagination" class="flex justify-center gap-gutter-md mt-gutter-md font-label text-label-md">
  <?php if ($page > 1): ?><a class="text-light-primary hover:underline" href="?show=<?= $show ?>&amp;page=<?= $page - 1 ?>">Newer</a><?php endif; ?><span>Page <?= $page ?> of <?= $pages ?></span><?php if ($page < $pages): ?><a class="text-light-primary hover:underline" href="?show=<?= $show ?>&amp;page=<?= $page + 1 ?>">Older</a><?php endif; ?></nav><?php endif; ?>
<?php include __DIR__ . '/../../../views/admin/footer.php'; ?>
