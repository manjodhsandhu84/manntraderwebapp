<?php
// Eye button for a password input. Place it after the input, inside a `relative` box. Needs /assets/js/password-toggle.js.
if (!function_exists('password_toggle')) {
    function password_toggle(string $inputId, string $label = 'password'): void { ?>
  <button type="button" hidden data-password-toggle="<?= e($label) ?>" aria-controls="<?= e($inputId) ?>" aria-label="Show <?= e($label) ?>"
    class="absolute inset-y-0 right-0 w-11 flex items-center justify-center rounded text-light-on-surface-variant hover:text-light-primary"><span class="material-symbols-outlined text-headline-sm" aria-hidden="true">visibility</span></button>
<?php }
}
