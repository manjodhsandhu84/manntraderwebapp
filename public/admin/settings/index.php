<?php
require_once __DIR__ . '/../../../app/core/admin.php';
require_once __DIR__ . '/../../../app/core/settings.php';
admin_session_boot();
$admin = require_admin(['super_admin', 'manager']);
$pdo = db(); if (!$pdo) exit('Database not connected.');
$ticks = [];
foreach (SETTING_SWITCHES as $rows) foreach ($rows as $k => $_) $ticks[$k] = shows($k);
$text = setting('announcement_text'); $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($ticks as $k => $_) $ticks[$k] = !empty($_POST[$k]);
    $text = trim(preg_replace('/\s+/u', ' ', input_str($_POST, 'announcement_text')) ?? '');
    if (!csrf_check($_POST['csrf'] ?? null)) $error = 'Your session expired. Please try again.';
    elseif ($text === '' || mb_strlen($text) > 150) $error = 'Enter a message of up to 150 characters. To remove the bar, untick the box instead.';
    else {
        try {
            settings_save($pdo, array_map(fn($t) => $t ? '1' : '0', $ticks) + ['announcement_text' => $text]);
            flash('Settings saved. The store is updated.');
            header('Location: /admin/settings/index.php', true, 303); exit;
        } catch (Throwable $e) { error_log('settings save failed: ' . $e->getMessage()); $error = 'The settings could not be saved. Please try again.'; }
    }
}
$title = 'Settings'; $navActive = 'settings';
include __DIR__ . '/../../../views/admin/header.php';
?>
<div class="flex flex-wrap items-center justify-between gap-gutter-md mb-gutter-lg"><h1 class="font-headline text-headline-md md:text-headline-lg">Settings</h1>
  <a href="/" target="_blank" rel="noopener" class="font-label text-label-lg text-light-primary hover:underline">View store</a></div>
<?php if ($error): ?><div role="alert" class="mb-gutter-md rounded-md border border-light-error bg-light-error-container text-light-on-error-container px-gutter-md py-3 font-body text-body-md"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="/admin/settings/index.php" class="max-w-3xl flex flex-col gap-gutter-md">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <p class="font-body text-body-md text-light-on-surface-variant">Tick what customers should see. Untick anything that is not true for your store.</p>
  <?php foreach (SETTING_SWITCHES as $section => $rows): ?>
  <fieldset class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-lg"><legend class="sr-only"><?= e($section) ?></legend>
    <h2 class="font-headline text-headline-sm mb-gutter-sm" aria-hidden="true"><?= e($section) ?></h2>
    <?php foreach ($rows as $k => [$label, $note]): ?>
    <label class="flex items-start gap-gutter-sm py-gutter-sm cursor-pointer"><input type="checkbox" name="<?= $k ?>" value="1" <?= $ticks[$k] ? 'checked' : '' ?> class="mt-0.5 shrink-0 rounded-sm border-light-outline text-light-primary focus:ring-light-primary">
      <span class="min-w-0"><span class="block font-label text-label-lg"><?= e($label) ?></span><?php if ($note): ?><span class="block font-body text-body-sm text-light-on-surface-variant"><?= e($note) ?></span><?php endif; ?></span></label>
    <?php endforeach; ?>
    <?php if ($section === 'Top bar'): ?><label class="flex flex-col gap-1 mt-gutter-sm"><span class="font-label text-label-md text-light-on-surface-variant">Message in the bar</span>
      <input type="text" name="announcement_text" value="<?= e($text) ?>" required maxlength="150" class="w-full rounded border border-light-outline-variant px-3 py-2.5 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary"></label><?php endif; ?>
  </fieldset>
  <?php endforeach; ?>
  <div class="sticky bottom-0 bg-light-surface/95 py-gutter-md"><button class="px-gutter-xl py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90">Save settings</button></div>
</form>
<?php include __DIR__ . '/../../../views/admin/footer.php'; ?>
