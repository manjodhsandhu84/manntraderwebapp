<?php
require_once __DIR__ . '/../../../app/core/admin.php';
require_once __DIR__ . '/../../../app/core/settings.php';
admin_session_boot();
$admin = require_admin(['super_admin', 'manager']);
$pdo = db(); if (!$pdo) exit('Database not connected.');
$on = setting('announcement_on') === '1'; $text = setting('announcement_text'); $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $on = !empty($_POST['announcement_on']);
    $text = trim(preg_replace('/\s+/u', ' ', input_str($_POST, 'announcement_text')) ?? '');
    if (!csrf_check($_POST['csrf'] ?? null)) $error = 'Your session expired. Please try again.';
    elseif ($text === '' || mb_strlen($text) > 150) $error = 'Enter a message of up to 150 characters. To remove the bar, untick the box instead.';
    else {
        try {
            settings_save($pdo, ['announcement_on' => $on ? '1' : '0', 'announcement_text' => $text]);
            flash($on ? 'Saved. The bar is showing at the top of the store.' : 'Saved. The bar is hidden from the store.');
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
<form method="post" action="/admin/settings/index.php" class="max-w-2xl bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-md">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <h2 class="font-headline text-headline-sm">Top bar</h2>
  <label class="flex items-start gap-gutter-sm cursor-pointer"><input type="checkbox" name="announcement_on" value="1" <?= $on ? 'checked' : '' ?> class="mt-0.5 rounded-sm border-light-outline text-light-primary focus:ring-light-primary">
    <span><span class="font-label text-label-lg">Show the blue bar at the top of the store</span><br><span class="font-body text-body-sm text-light-on-surface-variant">The bar also holds the Track Order and Store Locator links. Customers can still open their orders from My Orders.</span></span></label>
  <label class="flex flex-col gap-1"><span class="font-label text-label-md text-light-on-surface-variant">Message</span>
    <input type="text" name="announcement_text" value="<?= e($text) ?>" required maxlength="150" class="w-full rounded border border-light-outline-variant px-3 py-2.5 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary"></label>
  <button class="self-start px-gutter-lg py-2.5 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90">Save settings</button>
</form>
<?php include __DIR__ . '/../../../views/admin/footer.php'; ?>
