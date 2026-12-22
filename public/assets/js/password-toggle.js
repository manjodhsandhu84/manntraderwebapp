// Eye button on password fields (customer login, sign-up, admin login). Stays hidden if JavaScript is off.
document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
  var input = document.getElementById(btn.getAttribute('aria-controls')), icon = btn.querySelector('.material-symbols-outlined');
  function set(show) {
    input.type = show ? 'text' : 'password';
    icon.textContent = show ? 'visibility_off' : 'visibility';
    btn.setAttribute('aria-label', (show ? 'Hide ' : 'Show ') + btn.dataset.passwordToggle);
  }
  btn.addEventListener('click', function () { set(input.type === 'password'); });
  // Mask again before sending, so the browser never remembers it as ordinary text.
  input.form.addEventListener('submit', function () { set(false); });
  btn.hidden = false;
});
