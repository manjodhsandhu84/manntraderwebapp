<?php
require_once __DIR__ . '/../../../app/core/admin.php';
require_once __DIR__ . '/../../../app/core/banners.php';
require_once __DIR__ . '/../../../app/core/settings.php';
admin_session_boot();
$admin = require_admin(['super_admin', 'manager']);
$pdo = db(); if (!$pdo) exit('Database not connected.');
$isSuper = $admin['role'] === 'super_admin';

$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT) ?: null;
$topError = ''; $failed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = input_str($_POST, 'action');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
    try {
        // When a form is bigger than post_max_size PHP drops everything, including the security token.
        if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) throw new RuntimeException('Those images are too large together. The limit is ' . banner_limit_label() . ' per image.');
        if (!csrf_check($_POST['csrf'] ?? null)) throw new RuntimeException('Your session expired. Please try again.');
        if ($action === 'save') {
            $in = ['title' => input_str($_POST, 'title'), 'link_url' => input_str($_POST, 'link_url'), 'is_active' => !empty($_POST['is_active']), 'remove_mobile' => !empty($_POST['remove_mobile'])];
            banner_save($pdo, $id, $in, $_FILES); flash($id ? 'Banner updated.' : 'Banner added.');
        }
        elseif (!$id) throw new RuntimeException('That banner no longer exists.');
        elseif ($action === 'toggle') { banner_toggle($pdo, $id); flash('Banner visibility updated.'); }
        elseif ($action === 'up' || $action === 'down') { banner_move($pdo, $id, $action === 'up' ? -1 : 1); flash('Banner order updated.'); }
        elseif ($action === 'delete') {
            if (!$isSuper) flash('Only a Super Admin can delete banners. You can hide it instead.', 'err');
            else { banner_delete($pdo, $id); flash('Banner deleted.'); }
        }
        header('Location: /admin/banners/index.php', true, 303);
        exit;
    } catch (RuntimeException $ex) {
        if ($ex instanceof PDOException) { error_log('banner admin failed: ' . $ex->getMessage()); $topError = 'The banner could not be saved. Please try again.'; }
        else $topError = $ex->getMessage();
        if ($action === 'save') { $failed = true; $editId = $id; }
    }
}

$banners = banners_all($pdo);
$edit = $editId ? banner_find($pdo, $editId) : null;
$editMobile = $edit ? banner_mobile_image($edit['image']) : null;
$vTitle = $failed ? input_str($_POST, 'title') : ($edit['title'] ?? '');
$vLink  = $failed ? input_str($_POST, 'link_url') : ($edit['link_url'] ?? '');
$vOn    = $failed ? !empty($_POST['is_active']) : (bool)($edit['is_active'] ?? true);

$title = 'Banners'; $navActive = 'banners';
include __DIR__ . '/../../../views/admin/header.php';

$field = 'w-full rounded border border-light-outline-variant bg-light-surface-container-lowest px-3 py-2.5 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary';
$labelC = 'font-label text-label-md text-light-on-surface-variant'; $hint = 'font-body text-body-sm text-light-on-surface-variant';
$file = 'w-full font-body text-body-sm file:mr-3 file:px-3 file:py-2 file:rounded file:border file:border-solid file:border-light-outline-variant file:bg-light-surface-container-lowest';
function banner_btn(array $b, string $action, string $label, string $aria, string $cls = 'text-light-primary hover:underline', bool $off = false): void { ?>
  <form method="post" action="/admin/banners/index.php" <?= $action === 'delete' ? 'data-confirm="Delete this banner permanently? This cannot be undone."' : '' ?>><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="action" value="<?= $action ?>">
    <button aria-label="<?= e($aria . ': ' . $b['title']) ?>" <?= $off ? 'disabled' : '' ?> class="font-label text-label-md disabled:opacity-30 <?= $cls ?>"><?= $label ?></button></form>
<?php }
$sq = 'w-9 h-9 inline-flex items-center justify-center rounded border border-light-outline-variant enabled:hover:border-light-primary';
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md mb-gutter-lg">
  <div><h1 class="font-headline text-headline-md md:text-headline-lg">Homepage banners</h1>
    <p class="<?= $hint ?>">They slide in this order on the homepage. Customers don't see hidden ones.</p></div>
  <a href="/" target="_blank" rel="noopener" class="font-label text-label-lg text-light-primary hover:underline">View homepage</a>
</div>
<?php if (!shows('banners_area')): ?><div class="mb-gutter-md rounded-md border border-light-outline-variant bg-light-secondary-container text-light-on-secondary-container px-gutter-md py-3 font-body text-body-md">Banners are switched off, so customers see none of these. <a href="/admin/settings/index.php" class="font-semibold underline">Turn them on in Settings</a>.</div><?php endif; ?>
<?php if ($topError): ?><div role="alert" class="mb-gutter-md rounded-md border border-light-error bg-light-error-container text-light-on-error-container px-gutter-md py-3"><?= e($topError) ?><?= $failed && $_FILES ? ' Please choose any images again.' : '' ?></div><?php endif; ?>

<div class="grid xl:grid-cols-3 gap-gutter-lg items-start">
  <ol class="xl:col-span-2 flex flex-col gap-gutter-md min-w-0">
    <?php if (!$banners): ?><li class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-lg text-light-on-surface-variant">No banners yet. <?= shows('banners_builtin') ? 'The homepage shows the built-in Shaadi Season banner until you add your first one.' : 'Add your first one to show it on the homepage.' ?></li><?php endif; ?>
    <?php foreach ($banners as $i => $b): $on = (int)$b['is_active'] === 1; ?>
      <li class="bg-light-surface-container-lowest border rounded-md overflow-hidden <?= $edit && $edit['id'] === $b['id'] ? 'border-light-primary' : 'border-light-outline-variant' ?>">
        <img src="<?= e(asset($b['image'])) ?>" alt="" loading="lazy" class="block w-full object-cover <?= $on ? '' : 'opacity-40' ?>" style="aspect-ratio:2000/586">
        <div class="p-gutter-md flex flex-wrap items-center justify-between gap-gutter-md">
          <div class="flex-1 min-w-[200px] font-body text-body-sm" style="overflow-wrap:anywhere">
            <p class="font-semibold text-body-md"><?= e($b['title']) ?></p>
            <p class="text-light-on-surface-variant"><?= $b['link_url'] ? 'Opens ' . e($b['link_url']) : 'No link' ?> · <?= banner_mobile_image($b['image']) ? 'Has phone image' : 'No phone image' ?></p>
            <span class="inline-block mt-1 px-2 py-0.5 rounded font-label text-label-sm <?= $on ? 'bg-success text-on-success' : 'bg-light-surface-container text-light-on-surface-variant' ?>"><?= $on ? 'Visible' : 'Hidden' ?></span>
          </div>
          <div class="flex items-center gap-gutter-sm">
            <?php banner_btn($b, 'up', '<span class="material-symbols-outlined text-body-lg">arrow_upward</span>', 'Move earlier', $sq, $i === 0);
                  banner_btn($b, 'down', '<span class="material-symbols-outlined text-body-lg">arrow_downward</span>', 'Move later', $sq, $i === count($banners) - 1); ?>
            <a href="/admin/banners/index.php?edit=<?= (int)$b['id'] ?>#banner-form" aria-label="Edit: <?= e($b['title']) ?>" class="font-label text-label-md text-light-primary hover:underline">Edit</a>
            <?php banner_btn($b, 'toggle', $on ? 'Hide' : 'Show', $on ? 'Hide' : 'Show');
                  if ($isSuper) banner_btn($b, 'delete', 'Delete', 'Delete', 'text-light-error hover:underline'); ?>
          </div>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>

  <form id="banner-form" method="post" action="/admin/banners/index.php" enctype="multipart/form-data" class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-lg shadow-sm flex flex-col gap-gutter-md min-w-0">
    <h2 class="font-headline text-headline-sm"><?= $edit ? 'Edit banner' : 'Add banner' ?></h2>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <?php foreach ([['image', 'Desktop image', $edit['image'] ?? null, '2000/586', '2000 × 586 px. JPG, PNG or WebP up to ' . banner_limit_label() . '.' . ($edit ? ' Leave empty to keep the current image.' : '')],
                    ['image_mobile', 'Phone image (optional)', $editMobile, '4/3', '1200 × 900 px. Without it, text on a wide banner is very small on phones.']] as [$n, $l, $src, $ratio, $h]): ?>
      <div class="flex flex-col gap-1"><label for="<?= $n ?>" class="<?= $labelC ?>"><?= $l ?></label>
        <img data-banner-preview="<?= $n ?>" alt="" <?= $src ? 'src="' . e(asset($src)) . '"' : 'hidden' ?> class="block rounded object-cover <?= $n === 'image' ? 'w-full' : 'w-40' ?>" style="aspect-ratio:<?= $ratio ?>">
        <input type="file" id="<?= $n ?>" name="<?= $n ?>" accept="image/jpeg,image/png,image/webp" data-banner-file="<?= $ratio ?>" aria-describedby="<?= $n ?>-hint" <?= $n === 'image' && !$edit ? 'required' : '' ?> class="<?= $file ?>">
        <span id="<?= $n ?>-hint" class="<?= $hint ?>"><?= e($h) ?></span>
        <span data-banner-warn="<?= $n ?>" role="status" hidden class="font-body text-body-sm text-warning">This image is a different shape, so its edges will be cropped.</span></div>
    <?php endforeach; ?>
    <?php if ($editMobile): ?><label class="flex items-center gap-gutter-sm font-body text-body-md"><input type="checkbox" name="remove_mobile" value="1" class="rounded"> Remove the phone image</label><?php endif; ?>
    <label class="flex flex-col gap-1"><span class="<?= $labelC ?>">Description</span>
      <input type="text" name="title" value="<?= e($vTitle) ?>" required maxlength="150" class="<?= $field ?>">
      <span class="<?= $hint ?>">Say what the banner says. Screen readers read it aloud to blind customers.</span></label>
    <label class="flex flex-col gap-1"><span class="<?= $labelC ?>">Link when clicked (optional)</span>
      <input type="text" name="link_url" value="<?= e($vLink) ?>" maxlength="255" placeholder="/products.php?category=led-tvs" class="<?= $field ?>"></label>
    <label class="flex items-center gap-gutter-sm font-body text-body-md"><input type="checkbox" name="is_active" value="1" <?= $vOn ? 'checked' : '' ?> class="rounded"> Show on homepage</label>
    <div class="flex items-center gap-gutter-md"><button class="px-gutter-lg py-2.5 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90"><?= $edit ? 'Save changes' : 'Add banner' ?></button>
      <?php if ($edit): ?><a href="/admin/banners/index.php" class="font-label text-label-lg text-light-primary hover:underline">Cancel</a><?php endif; ?></div>
  </form>
</div>
<script src="/assets/js/admin-banners.js" defer></script>
<?php include __DIR__ . '/../../../views/admin/footer.php'; ?>
