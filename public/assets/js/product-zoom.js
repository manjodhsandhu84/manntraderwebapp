// Product photo zoom. Mouse: a magnified view opens beside the photo. Click or tap: full-screen viewer with zoom, drag, pinch and swipe.
(function () {
  var gallery = document.querySelector('[data-gallery]'), main = document.querySelector('[data-main-photo]'), open = document.querySelector('[data-zoom-open]');
  if (!main || !open) return;

  // ---- Hover magnifier (large screens with a mouse) ----
  var ZOOM = 2.5, lens = document.querySelector('[data-zoom-lens]'), pane = document.querySelector('[data-zoom-pane]');
  var canHover = matchMedia('(hover: hover) and (pointer: fine) and (min-width: 1024px)');
  function hideHover() { lens.hidden = pane.hidden = true; }
  open.addEventListener('pointermove', function (ev) {
    if (!canHover.matches || ev.pointerType !== 'mouse' || !main.naturalWidth) return hideHover();
    // The photo is fitted inside its box, so work out where it is really drawn
    var box = main.getBoundingClientRect(), k = Math.min(box.width / main.naturalWidth, box.height / main.naturalHeight);
    var w = main.naturalWidth * k, h = main.naturalHeight * k, left = box.left + (box.width - w) / 2, top = box.top + (box.height - h) / 2;
    var mx = ev.clientX - left, my = ev.clientY - top;
    if (mx < 0 || my < 0 || mx > w || my > h) return hideHover();
    lens.hidden = pane.hidden = false;
    var lw = Math.min(w, pane.clientWidth / ZOOM), lh = Math.min(h, pane.clientHeight / ZOOM);
    var x = Math.max(0, Math.min(w - lw, mx - lw / 2)), y = Math.max(0, Math.min(h - lh, my - lh / 2)), o = open.getBoundingClientRect();
    lens.style.cssText = 'width:' + lw + 'px;height:' + lh + 'px;left:' + (left - o.left + x) + 'px;top:' + (top - o.top + y) + 'px';
    pane.style.backgroundImage = 'url("' + main.src + '")';
    pane.style.backgroundSize = w * ZOOM + 'px ' + h * ZOOM + 'px';
    pane.style.backgroundPosition = (w * ZOOM < pane.clientWidth ? (pane.clientWidth - w * ZOOM) / 2 : -x * ZOOM) + 'px ' + (h * ZOOM < pane.clientHeight ? (pane.clientHeight - h * ZOOM) / 2 : -y * ZOOM) + 'px';
  });
  open.addEventListener('pointerleave', hideHover);
  addEventListener('scroll', hideHover, { passive: true });

  // ---- Full-screen viewer ----
  var box = document.querySelector('[data-viewer]'), stage = box.querySelector('[data-stage]'), img = stage.querySelector('img'), count = box.querySelector('[data-viewer-count]');
  var thumbs = Array.prototype.slice.call(gallery.querySelectorAll('[data-photo]')), MAX = 5, s = 1, x = 0, y = 0;
  var zin = box.querySelector('[data-viewer-zoom="1.5"]'), zout = box.querySelector('[data-viewer-zoom="0.667"]');
  function draw() {
    var mx = Math.max(0, (img.offsetWidth * s - stage.clientWidth) / 2), my = Math.max(0, (img.offsetHeight * s - stage.clientHeight) / 2);
    x = Math.max(-mx, Math.min(mx, x)); y = Math.max(-my, Math.min(my, y));
    img.style.transform = 'translate(' + x + 'px,' + y + 'px) scale(' + s + ')';
    stage.style.cursor = s > 1 ? 'grab' : 'zoom-in'; zin.disabled = s >= MAX; zout.disabled = s <= 1;
  }
  // Zoom to a level, keeping the point (px, py), measured from the middle of the screen, where it is
  function zoomTo(n, px, py) { n = Math.max(1, Math.min(MAX, n)); x = px - (px - x) * n / s; y = py - (py - y) * n / s; s = n; draw(); }
  function current() { return thumbs.findIndex(function (t) { return t.getAttribute('aria-pressed') === 'true'; }); }
  function load() {
    s = 1; x = y = 0; img.src = main.src; draw();
    if (count) count.textContent = (current() + 1) + ' / ' + thumbs.length;
  }
  function step(d) { if (thumbs.length < 2) return; thumbs[(current() + +d + thumbs.length) % thumbs.length].click(); load(); }
  img.addEventListener('load', draw); addEventListener('resize', function () { if (box.open) draw(); });
  open.addEventListener('click', function () { hideHover(); box.showModal(); document.documentElement.style.overflow = 'hidden'; load(); });
  box.addEventListener('close', function () { document.documentElement.style.overflow = ''; });
  box.querySelector('[data-viewer-close]').addEventListener('click', function () { box.close(); });
  box.querySelectorAll('[data-viewer-zoom]').forEach(function (b) { b.addEventListener('click', function () { zoomTo(s * +b.dataset.viewerZoom, 0, 0); }); });
  box.querySelectorAll('[data-viewer-step]').forEach(function (b) { b.addEventListener('click', function () { step(b.dataset.viewerStep); }); });
  box.addEventListener('keydown', function (ev) {
    if (ev.key === 'ArrowLeft') step(-1); else if (ev.key === 'ArrowRight') step(1);
    else if (ev.key === '+' || ev.key === '=') zoomTo(s * 1.5, 0, 0); else if (ev.key === '-') zoomTo(s / 1.5, 0, 0);
  });
  function at(ev) { var r = stage.getBoundingClientRect(); return { x: ev.clientX - r.left - r.width / 2, y: ev.clientY - r.top - r.height / 2 }; }
  stage.addEventListener('wheel', function (ev) { ev.preventDefault(); var p = at(ev); zoomTo(s * Math.exp(-ev.deltaY * 0.002), p.x, p.y); }, { passive: false });

  // One finger or the mouse drags (or swipes between photos when not zoomed); two fingers pinch; a tap switches zoom on and off
  var pts = {}, start = null, moved = false;
  function list() { return Object.keys(pts).map(function (k) { return pts[k]; }); }
  function pair(a) { return { d: Math.hypot(a[0].x - a[1].x, a[0].y - a[1].y) || 1, x: (a[0].x + a[1].x) / 2, y: (a[0].y + a[1].y) / 2 }; }
  stage.addEventListener('pointerdown', function (ev) {
    if (ev.button) return;
    try { stage.setPointerCapture(ev.pointerId); } catch (e) {}
    if (!list().length) { moved = false; start = at(ev); } else moved = true;
    pts[ev.pointerId] = at(ev);
  });
  stage.addEventListener('pointermove', function (ev) {
    var old = pts[ev.pointerId]; if (!old) return;
    var now = at(ev), a = list();
    if (a.length === 2) {
      var was = pair(a); pts[ev.pointerId] = now; var is = pair(list());
      x += is.x - was.x; y += is.y - was.y; zoomTo(s * is.d / was.d, is.x, is.y);
    } else {
      pts[ev.pointerId] = now;
      if (Math.hypot(now.x - start.x, now.y - start.y) > 6) moved = true;
      if (moved && s > 1) { x += now.x - old.x; y += now.y - old.y; draw(); }
    }
  });
  function up(ev) {
    if (!pts[ev.pointerId]) return;
    var single = list().length === 1, p = at(ev); delete pts[ev.pointerId];
    if (!single || ev.type === 'pointercancel') return;
    if (!moved) return s > 1 ? zoomTo(1, 0, 0) : zoomTo(ZOOM, p.x, p.y);
    if (s === 1 && Math.abs(p.x - start.x) > 50 && Math.abs(p.x - start.x) > Math.abs(p.y - start.y)) step(p.x < start.x ? 1 : -1);
  }
  stage.addEventListener('pointerup', up); stage.addEventListener('pointercancel', up);
})();
