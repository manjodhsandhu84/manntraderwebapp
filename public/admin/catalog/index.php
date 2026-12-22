<?php
require_once __DIR__ . '/../../../app/core/admin_catalog.php';
admin_session_boot();
$admin = require_admin(['super_admin', 'manager']);
$pdo = db(); if (!$pdo) exit('Database not connected.');
$type = input_str($_GET, 'tab') === 'categories' ? 'categories' : 'brands';
$what = $type === 'brands' ? 'brand' : 'category';
$self = '/admin/catalog/index.php?tab=' . $type;
$editId = (int)input_str($_GET, 'edit') ?: null;
$error = ''; $vName = ''; $vParent = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = input_str($_POST, 'action'); $id = (int)input_str($_POST, 'id') ?: null;
    try {
        if (!csrf_check($_POST['csrf'] ?? null)) throw new RuntimeException('Your session expired. Please try again.');
        if ($action === 'ticks') { catalog_save_ticks($pdo, $type, explode(',', input_str($_POST, 'shown')), (array)($_POST['on'] ?? [])); flash('Saved. The Add Product page now shows the ticked ' . $type . '.'); }
        elseif ($action === 'save') { catalog_save_item($pdo, $type, $id, input_str($_POST, 'name'), (int)input_str($_POST, 'parent_id') ?: null); flash(ucfirst($what) . ($id ? ' updated.' : ' added and ticked.')); }
        elseif ($action === 'delete') { catalog_delete_item($pdo, $type, (int)$id); flash(ucfirst($what) . ' deleted.'); }
        header('Location: ' . $self, true, 303); exit;
    } catch (PDOException $e) { error_log('catalog admin failed: ' . $e->getMessage()); $error = 'That could not be saved. Please try again.'; }
    catch (RuntimeException $e) { $error = $e->getMessage(); }
    if ($action === 'save') { $editId = $id; $vName = input_str($_POST, 'name'); $vParent = (int)input_str($_POST, 'parent_id'); }
}

$rows = catalog_rows($pdo, $type); $byId = array_column($rows, null, 'id');
$edit = $editId && !empty($byId[$editId]['custom']) ? $byId[$editId] : null;
if ($edit && $vName === '') { $vName = $edit['name']; $vParent = (int)($edit['parent_id'] ?? 0); }
$kids = []; if ($type === 'categories') foreach ($rows as $r) $kids[(int)$r['parent_id']][] = $r;
$groups = array_filter($kids[0] ?? [], fn($r) => isset($kids[(int)$r['id']]));
$loose = array_filter($kids[0] ?? [], fn($r) => !isset($kids[(int)$r['id']]));
$tickable = $type === 'brands' ? $rows : array_filter($rows, fn($r) => $r['parent_id'] !== null || !isset($kids[(int)$r['id']]));

$title = 'Brands & Categories'; $navActive = 'catalog';
include __DIR__ . '/../../../views/admin/header.php';
$card = 'bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md lg:p-gutter-lg';
$item = function (array $r, bool $inner = false) use ($self): void { ?>
  <div data-item="<?= e(mb_strtolower($r['name'])) ?>" class="flex flex-wrap items-center gap-x-gutter-sm min-w-0 <?= $inner ? 'pl-gutter-lg' : '' ?>">
    <label class="flex items-center gap-gutter-sm py-1.5 min-w-0 cursor-pointer"><input type="checkbox" name="on[]" value="<?= (int)$r['id'] ?>" <?= $r['is_active'] ? 'checked' : '' ?> class="shrink-0 rounded-sm border-light-outline text-light-primary focus:ring-light-primary">
      <span class="font-body text-body-md min-w-0" style="overflow-wrap:anywhere"><?= e($r['name']) ?><?php if ($r['products']): ?> <span class="text-light-on-surface-variant tabular-nums">(<?= (int)$r['products'] ?>)</span><?php endif; ?></span></label>
    <?php if ($r['custom']): ?><span class="inline-flex items-center gap-gutter-sm font-label text-label-md"><span class="px-1.5 py-0.5 rounded bg-light-primary-container text-light-on-primary-container text-label-sm">Custom</span>
      <a href="<?= e($self) ?>&amp;edit=<?= (int)$r['id'] ?>#item-form" aria-label="Edit <?= e($r['name']) ?>" class="text-light-primary hover:underline">Edit</a>
      <button form="delete-form" name="id" value="<?= (int)$r['id'] ?>" aria-label="Delete <?= e($r['name']) ?>" class="text-light-error hover:underline">Delete</button></span><?php endif; ?>
  </div>
<?php };
$grid = 'grid grid-cols-1 sm:grid-cols-2 gap-x-gutter-lg'; ?>
<h1 class="font-headline text-headline-md md:text-headline-lg">Brands &amp; Categories</h1>
<p class="font-body text-body-md text-light-on-surface-variant mb-gutter-md">Ticked ones appear in the Add Product page. Unticking never changes products you already have.</p>
<nav aria-label="Brands or categories" class="flex gap-gutter-sm mb-gutter-md">
  <?php foreach (['brands' => 'Brands', 'categories' => 'Categories'] as $k => $l): $on = $k === $type; ?><a href="/admin/catalog/index.php?tab=<?= $k ?>" <?= $on ? 'aria-current="page"' : '' ?> class="px-gutter-md py-2 rounded-full border font-label text-label-lg <?= $on ? 'bg-light-primary text-light-on-primary border-light-primary' : 'bg-light-surface-container-lowest border-light-outline-variant hover:border-light-primary' ?>"><?= $l ?></a><?php endforeach; ?>
</nav>
<?php if ($error): ?><div role="alert" class="mb-gutter-md rounded-md border border-light-error bg-light-error-container text-light-on-error-container px-gutter-md py-3 font-body text-body-md"><?= e($error) ?></div><?php endif; ?>
<form id="delete-form" method="post" action="<?= e($self) ?>" data-confirm="Delete this <?= $what ?>? This cannot be undone."><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"></form>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-gutter-lg items-start">
  <form id="item-form" method="post" action="<?= e($self) ?>" class="<?= $card ?> xl:order-2 flex flex-col gap-gutter-md scroll-mt-6">
    <h2 class="font-headline text-headline-sm"><?= $edit ? 'Edit' : 'Add' ?> <?= $what ?></h2>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <label class="flex flex-col gap-1"><span class="font-label text-label-md text-light-on-surface-variant">Name</span>
      <input type="text" name="name" value="<?= e($vName) ?>" required maxlength="<?= $type === 'brands' ? 100 : 120 ?>" autocomplete="off" class="w-full rounded border border-light-outline-variant px-3 py-2.5 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary"></label>
    <?php if ($type === 'categories'): $locked = $edit && isset($kids[(int)$edit['id']]); ?>
    <label class="flex flex-col gap-1"><span class="font-label text-label-md text-light-on-surface-variant">Belongs to</span>
      <select name="parent_id" <?= $locked ? 'disabled' : '' ?> class="w-full min-w-0 rounded border border-light-outline-variant px-3 py-2.5 text-body-md"><option value="0">No group</option>
        <?php foreach ($groups as $g): ?><option value="<?= (int)$g['id'] ?>" <?= $vParent === (int)$g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
          <?php foreach ($kids[(int)$g['id']] as $c): if ($edit && $c['id'] === $edit['id']) continue; ?><option value="<?= (int)$c['id'] ?>" <?= $vParent === (int)$c['id'] ? 'selected' : '' ?>>&nbsp;&nbsp;&nbsp;&nbsp;<?= e($c['name']) ?></option><?php endforeach; ?><?php endforeach; ?></select>
      <span class="font-body text-body-sm text-light-on-surface-variant"><?= $locked ? 'It has other categories inside it, so it stays here.' : 'Pick a group, or a category to make this a type of it.' ?></span></label>
    <?php if ($locked): ?><input type="hidden" name="parent_id" value="<?= (int)$edit['parent_id'] ?>"><?php endif; endif; ?>
    <div class="flex items-center gap-gutter-md"><button class="px-gutter-lg py-2.5 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90"><?= $edit ? 'Save changes' : 'Add ' . $what ?></button>
      <?php if ($edit): ?><a href="<?= e($self) ?>" class="font-label text-label-lg text-light-primary hover:underline">Cancel</a><?php endif; ?></div>
  </form>

  <form method="post" action="<?= e($self) ?>" data-tick-form class="xl:col-span-2 min-w-0 flex flex-col gap-gutter-md">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="ticks"><input type="hidden" name="shown" value="<?= implode(',', array_column($tickable, 'id')) ?>">
    <div class="flex flex-wrap items-center gap-gutter-md">
      <input type="search" data-tick-search aria-label="Search <?= $type ?>" placeholder="Search <?= $type ?>" class="flex-1 min-w-[180px] rounded border border-light-outline-variant px-3 py-2 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary">
      <span data-tick-count class="font-label text-label-md text-light-on-surface-variant tabular-nums" role="status"></span>
      <button type="button" data-tick-all="1" class="font-label text-label-md text-light-primary hover:underline">Tick all</button>
      <button type="button" data-tick-all="" class="font-label text-label-md text-light-primary hover:underline">Untick all</button>
    </div>
    <?php if ($type === 'brands'): ?>
      <section class="<?= $card ?>" data-tick-group><ul class="<?= $grid ?> lg:grid-cols-3"><?php foreach ($rows as $r): ?><li class="min-w-0"><?php $item($r); ?></li><?php endforeach; ?></ul></section>
    <?php else: foreach ($groups as $g): ?>
      <section class="<?= $card ?>" data-tick-group><div class="flex flex-wrap items-center gap-gutter-sm border-b border-light-outline-variant pb-gutter-sm mb-gutter-sm">
          <label class="flex items-center gap-gutter-sm cursor-pointer"><input type="checkbox" data-tick-master aria-label="All of <?= e($g['name']) ?>" class="rounded-sm border-light-outline text-light-primary focus:ring-light-primary"><span class="font-headline text-label-lg text-light-primary"><?= e($g['name']) ?></span></label>
          <?php if ($g['custom']): ?><a href="<?= e($self) ?>&amp;edit=<?= (int)$g['id'] ?>#item-form" aria-label="Edit <?= e($g['name']) ?>" class="font-label text-label-md text-light-primary hover:underline">Edit</a><?php endif; ?></div>
        <ul class="<?= $grid ?>"><?php foreach ($kids[(int)$g['id']] as $c): ?><li class="min-w-0"><?php $item($c); foreach ($kids[(int)$c['id']] ?? [] as $t) $item($t, true); ?></li><?php endforeach; ?></ul></section>
    <?php endforeach; if ($loose): ?>
      <section class="<?= $card ?>" data-tick-group><h2 class="font-headline text-label-lg text-light-primary border-b border-light-outline-variant pb-gutter-sm mb-gutter-sm">No group</h2><ul class="<?= $grid ?>"><?php foreach ($loose as $r): ?><li class="min-w-0"><?php $item($r); ?></li><?php endforeach; ?></ul></section>
    <?php endif; endif; ?>
    <p data-tick-none hidden class="<?= $card ?> text-center font-body text-body-md text-light-on-surface-variant">Nothing matches your search.</p>
    <div class="sticky bottom-0 bg-light-surface/95 py-gutter-md"><button class="px-gutter-xl py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90">Save selection</button></div>
  </form>
</div>
<?php include __DIR__ . '/../../../views/admin/footer.php'; ?>
