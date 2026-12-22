(function () {
  var csrf = (document.querySelector('meta[name="csrf"]') || {}).content || '';
  function post(url, data) {
    var body = new URLSearchParams(data);
    return fetch(url, { method: 'POST', headers: { 'X-CSRF-Token': csrf }, body: body }).then(function (r) { return r.json(); });
  }
  function toast(msg) {
    var t = document.getElementById('toast'); if (!t) return;
    t.textContent = msg; t.hidden = false; clearTimeout(t._h); t._h = setTimeout(function () { t.hidden = true; }, 2200);
  }
  // Not signed in: go to login, come back to this page, then add the clicked product to the cart ('add') or wishlist ('wish').
  function goLogin(productId, key, next) {
    var q = new URLSearchParams({ next: next || location.pathname + location.search });
    if (productId) q.set(key || 'add', productId);
    location.href = '/login.php?' + q.toString();
  }
  // Message carried over from the previous page (login, sign-up, logout)
  var flash = document.querySelector('#toast[data-flash]');
  if (flash) setTimeout(function () { flash.hidden = true; }, 3500);
  // Close the account menu when clicking elsewhere
  document.addEventListener('click', function (ev) {
    document.querySelectorAll('[data-account-menu][open]').forEach(function (d) { if (!d.contains(ev.target)) d.open = false; });
  });
  // Mobile menu
  var menu = document.getElementById('mobile-menu');
  document.querySelectorAll('[data-menu-toggle]').forEach(function (b) {
    b.addEventListener('click', function () { menu.hidden = !menu.hidden; });
  });
  // Add to cart
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-add-to-cart]'); if (btn) {
      btn.disabled = true;
      var qtyBox = btn.dataset.qtyFrom && document.getElementById(btn.dataset.qtyFrom);   // product page quantity
      var buy = 'buyNow' in btn.dataset;     // Buy Now: put this quantity in the cart and go to checkout
      post('/api/cart.php', { action: buy ? 'set' : 'add', product_id: btn.dataset.addToCart, qty: qtyBox ? qtyBox.value : 1 }).then(function (r) {
        if (r.ok && buy) location.href = '/checkout.php';
        else if (r.ok) { document.querySelectorAll('[data-cart-count]').forEach(function (n) { n.textContent = r.count; n.hidden = false; }); toast('Added to cart'); }
        else if (r.login) { goLogin(btn.dataset.addToCart, 'add', buy && '/checkout.php'); }
        else toast(r.error || 'Could not add to cart');
      }).catch(function () { toast('Could not add to cart'); }).finally(function () { btn.disabled = false; });
    }
    var w = ev.target.closest('[data-wishlist]'); if (w) {
      var id = w.dataset.wishlist, on = w.getAttribute('aria-pressed') !== 'true';
      w.disabled = true;
      post('/api/wishlist.php', { action: on ? 'add' : 'remove', product_id: id }).then(function (r) {
        if (r.login) return goLogin(id, 'wish');
        if (!r.ok) return toast(r.error || 'Could not update your wishlist');
        // The same product can appear in more than one section
        document.querySelectorAll('[data-wishlist="' + id + '"]').forEach(function (b) { b.setAttribute('aria-pressed', r.saved ? 'true' : 'false'); });
        toast(r.saved ? 'Saved to wishlist' : 'Removed from wishlist');
        var list = w.closest('[data-wishlist-page]');
        if (list && !r.saved) { w.closest('article').remove(); if (!list.children.length) location.reload(); }
      }).catch(function () { toast('Could not update your wishlist'); }).finally(function () { w.disabled = false; });
    }
  });
  // Product page photos: small photos change the large one
  var mainPhoto = document.querySelector('[data-main-photo]'), thumbs = Array.prototype.slice.call(document.querySelectorAll('[data-photo]')), at = 0;
  function photo(n) {
    at = (n + thumbs.length) % thumbs.length; mainPhoto.src = thumbs[at].dataset.photo;
    thumbs.forEach(function (x, k) { x.setAttribute('aria-pressed', k === at ? 'true' : 'false'); });
  }
  thumbs.forEach(function (t, k) { t.addEventListener('click', function () { photo(k); }); });
  // Product page: check delivery to a pincode
  var pinForm = document.querySelector('[data-pincode-form]');
  if (pinForm) pinForm.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var msg = pinForm.querySelector('[data-pincode-msg]'), qty = document.getElementById('qty');
    function say(ok, text) {
      var icon = document.createElement('span'); icon.className = 'material-symbols-outlined text-body-lg'; icon.setAttribute('aria-hidden', 'true'); icon.textContent = ok ? 'check_circle' : 'error';
      msg.replaceChildren(icon, document.createTextNode(text));
      msg.classList.remove('text-light-on-surface-variant'); msg.classList.toggle('text-success', ok); msg.classList.toggle('text-light-error', !ok);
    }
    var q = new URLSearchParams({ pincode: pinForm.querySelector('input').value.trim(), qty: qty.value, product_id: document.querySelector('[data-buy-now]').dataset.addToCart });
    fetch('/api/delivery.php?' + q).then(function (r) { return r.json(); }).then(function (r) { say(r.ok, r.message); }).catch(function () { say(false, 'Could not check right now. Please try again.'); });
  });
  // Share: the phone's own share sheet, or copy the link
  document.querySelectorAll('[data-share]').forEach(function (b) {
    b.addEventListener('click', function () {
      var url = location.origin + location.pathname + '?slug=' + encodeURIComponent(new URLSearchParams(location.search).get('slug'));
      if (navigator.share) return navigator.share({ title: b.dataset.share, url: url }).catch(function () {});
      if (!navigator.clipboard) return toast('Copy the link from the address bar');
      navigator.clipboard.writeText(url).then(function () { toast('Link copied'); }, function () { toast('Copy the link from the address bar'); });
    });
  });
  // Reviews: the form stays closed until asked for
  var reviewForm = document.querySelector('[data-review-form]'), openReview = document.querySelector('[data-open-review]');
  if (reviewForm && location.hash !== '#write-review') { reviewForm.hidden = true; openReview.addEventListener('click', function () { reviewForm.hidden = false; }); }
  document.querySelectorAll('[data-submit-on-change]').forEach(function (x) { x.addEventListener('change', function () { x.form.submit(); }); });
  // Listing filters: apply on change, mobile drawer
  var ff = document.getElementById('filters'), panel = document.getElementById('filter-panel');
  if (ff) ff.addEventListener('change', function () { ff.submit(); });
  document.querySelectorAll('[data-filter-toggle]').forEach(function (b) {
    b.addEventListener('click', function () { var o = panel.classList.toggle('is-open'); document.body.style.overflow = o ? 'hidden' : ''; });
  });
  // Checkout: update delivery fee and total when the slot changes; stop double submits
  var co = document.querySelector('[data-checkout]');
  if (co) {
    var money = function (n) { var s = String(Math.round(n)); if (s.length > 3) { s = s.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + s.slice(-3); } return '₹' + s; };
    var sub = +co.dataset.subtotal, fee = +co.dataset.fee;
    var refresh = function () {
      var pick = co.querySelector('input[name="slot"]:checked').dataset.method === 'pickup', f = pick ? 0 : fee;
      var fl = document.getElementById('fee-label');
      fl.textContent = f ? money(f) : 'FREE'; fl.classList.toggle('text-success', !f); fl.classList.toggle('font-semibold', !f);
      document.getElementById('total-label').textContent = money(sub + f);
      document.getElementById('btn-total').textContent = money(sub + f);
    };
    co.addEventListener('change', function (ev) { if (ev.target.name === 'slot') refresh(); });
    co.addEventListener('submit', function () { var b = document.getElementById('place-order'); setTimeout(function () { b.disabled = true; }, 0); });
  }
  // Hero slider
  var slides = document.querySelectorAll('.hero-slide'), dots = document.querySelectorAll('[data-hero-dot]'), cur = 0, timer;
  function show(i) {
    cur = (i + slides.length) % slides.length;
    slides.forEach(function (s, n) { s.classList.toggle('is-active', n === cur); });
    dots.forEach(function (d, n) { d.setAttribute('aria-current', n === cur ? 'true' : 'false'); d.classList.toggle('bg-light-secondary', n === cur); d.classList.toggle('bg-light-outline-variant', n !== cur); });
  }
  function auto() { clearInterval(timer); if (!matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(function () { show(cur + 1); }, 6000); }
  if (slides.length) {
    dots.forEach(function (d, n) { d.addEventListener('click', function () { show(n); auto(); }); });
    show(0); auto();
  }
  // Deal countdown to midnight
  var cd = document.getElementById('deal-countdown');
  if (cd) {
    var tick = function () {
      var now = new Date(), end = new Date(now); end.setHours(24, 0, 0, 0);
      var s = Math.floor((end - now) / 1000), p = function (n) { return String(n).padStart(2, '0'); };
      cd.textContent = p(Math.floor(s / 3600)) + ':' + p(Math.floor(s % 3600 / 60)) + ':' + p(s % 60);
    };
    tick(); setInterval(tick, 1000);
  }
  // Newsletter
  var nf = document.getElementById('newsletter-form');
  if (nf) nf.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var msg = document.getElementById('newsletter-msg'), email = nf.email.value.trim();
    post('/api/newsletter.php', { email: email }).then(function (r) {
      msg.textContent = r.ok ? 'Thanks! You are subscribed.' : (r.error || 'Enter a valid email address.');
      if (r.ok) nf.reset();
    }).catch(function () { msg.textContent = 'Something went wrong. Please try again.'; });
  });
})();
