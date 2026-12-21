<?php
// Labelled input with inline error, shared by the login and register forms.
if (!function_exists('auth_field')) {
    function auth_field(string $name, string $label, string $value, array $errors, string $type = 'text', string $autocomplete = '', string $hint = ''): void { ?>
  <label class="flex flex-col gap-1">
    <span class="font-label text-label-md text-light-on-surface-variant"><?= e($label) ?></span>
    <input type="<?= e($type) ?>" name="<?= e($name) ?>" id="f-<?= e($name) ?>" value="<?= $type === 'password' ? '' : e($value) ?>" required
      <?= $autocomplete ? 'autocomplete="' . e($autocomplete) . '"' : '' ?> <?= isset($errors[$name]) ? 'aria-invalid="true" aria-describedby="err-' . e($name) . '"' : '' ?>
      class="rounded border <?= isset($errors[$name]) ? 'border-light-error' : 'border-light-outline-variant' ?> bg-light-surface-container-lowest px-3 py-2.5 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary">
    <?php if (isset($errors[$name])): ?><span id="err-<?= e($name) ?>" class="font-body text-body-sm text-light-error"><?= e($errors[$name]) ?></span>
    <?php elseif ($hint): ?><span class="font-body text-body-sm text-light-on-surface-variant"><?= e($hint) ?></span><?php endif; ?>
  </label>
<?php }
}
