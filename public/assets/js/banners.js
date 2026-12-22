// Homepage banner slider: arrows, dots, swipe (native scrolling) and autoplay.
document.querySelectorAll('[data-banners]').forEach(function (root) {
  var track = root.querySelector('.bn-track'), slides = root.querySelectorAll('[data-slide]'), dots = root.querySelectorAll('[data-dot]');
  var still = matchMedia('(prefers-reduced-motion: reduce)'), cur = 0, timer, held = false;
  function go(i) {
    i = (i + slides.length) % slides.length;
    track.scrollTo({ left: i * track.clientWidth, behavior: still.matches ? 'auto' : 'smooth' });
  }
  function mark() {
    cur = Math.round(track.scrollLeft / track.clientWidth);
    dots.forEach(function (d, n) { d.setAttribute('aria-current', n === cur ? 'true' : 'false'); });
    slides.forEach(function (s, n) { s.inert = n !== cur; });   // hidden banners are skipped by the keyboard
  }
  function auto() {
    clearInterval(timer);
    if (!held && !still.matches) timer = setInterval(function () { if (!document.hidden) go(cur + 1); }, 6000);
  }
  function hold(v) { return function () { held = v; auto(); }; }
  root.querySelector('[data-prev]').addEventListener('click', function () { go(cur - 1); auto(); });
  root.querySelector('[data-next]').addEventListener('click', function () { go(cur + 1); auto(); });
  dots.forEach(function (d, n) { d.addEventListener('click', function () { go(n); auto(); }); });
  track.addEventListener('scroll', function () { mark(); auto(); }, { passive: true });
  root.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') hold(true)(); });
  root.addEventListener('pointerleave', hold(false));
  root.addEventListener('focusin', function (e) { if (e.target.matches(':focus-visible')) hold(true)(); });
  root.addEventListener('focusout', hold(false));
  addEventListener('resize', function () { track.scrollTo({ left: cur * track.clientWidth, behavior: 'auto' }); });
  mark(); auto();
});
