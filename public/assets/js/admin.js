(function () {
  // Confirm before destructive actions
  document.addEventListener('submit', function (ev) {
    var m = ev.target.dataset && ev.target.dataset.confirm;
    if (m && !window.confirm(m)) ev.preventDefault();
  });
  // Brands & Categories: search, tick a whole group, and count
  var ticks = document.querySelector('[data-tick-form]');
  if (ticks) {
    var boxes = Array.prototype.slice.call(ticks.querySelectorAll('input[name="on[]"]')), search = ticks.querySelector('[data-tick-search]'), changed = false;
    var item = function (b) { return b.closest('[data-item]'); }, seen = function (b) { return !item(b).hidden; };
    var refresh = function () {
      ticks.querySelector('[data-tick-count]').textContent = boxes.filter(function (b) { return b.checked; }).length + ' of ' + boxes.length + ' ticked';
      ticks.querySelectorAll('[data-tick-master]').forEach(function (m) {
        var mine = boxes.filter(function (b) { return m.closest('[data-tick-group]').contains(b) && seen(b); }), on = mine.filter(function (b) { return b.checked; }).length;
        m.checked = mine.length > 0 && on === mine.length; m.indeterminate = on > 0 && on < mine.length;
      });
    };
    var set = function (list, on) { list.forEach(function (b) { b.checked = on; }); changed = true; refresh(); };
    ticks.addEventListener('change', function (ev) {
      if (ev.target.hasAttribute('data-tick-master')) set(boxes.filter(function (b) { return ev.target.closest('[data-tick-group]').contains(b) && seen(b); }), ev.target.checked);
      else if (ev.target.name === 'on[]') { changed = true; refresh(); }
    });
    ticks.querySelectorAll('[data-tick-all]').forEach(function (b) { b.addEventListener('click', function () { set(boxes.filter(seen), !!b.dataset.tickAll); }); });   // only what the search shows
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase(), any = false;
      boxes.forEach(function (b) { item(b).hidden = item(b).dataset.item.indexOf(q) < 0; });
      ticks.querySelectorAll('[data-tick-group]').forEach(function (g) { g.hidden = !boxes.some(function (b) { return g.contains(b) && seen(b); }); any = any || !g.hidden; });
      ticks.querySelector('[data-tick-none]').hidden = any; refresh();
    });
    search.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') ev.preventDefault(); });
    ticks.addEventListener('submit', function () { changed = false; });
    window.addEventListener('beforeunload', function (ev) { if (changed) ev.preventDefault(); });   // unsaved ticks
    refresh();
  }
  // Reject / cancel order: show the text box only when "Other" is chosen
  var reason = document.querySelector('[data-reason]');
  if (reason) {
    var other = document.querySelector('[data-reason-other]'), box = other.querySelector('textarea');
    var syncReason = function () { var on = reason.value === 'other'; other.hidden = !on; box.required = on; };
    reason.addEventListener('change', function () { syncReason(); if (!other.hidden) box.focus(); });
    syncReason();
  }
  var form = document.querySelector('[data-product-form]');
  if (!form) return;

  // Show only the filters of the chosen category
  var cat = form.querySelector('[data-category]'), groups = form.querySelectorAll('[data-filter-group]'), none = form.querySelector('[data-no-filters]');
  var templates = form.querySelectorAll('[data-spec-template]');
  function syncFilters() {
    // Ready-made specification fields of the chosen category; the others are not submitted
    templates.forEach(function (t) {
      var on = cat.value !== '' && t.dataset.specTemplate.split(' ').indexOf(cat.value) >= 0; t.hidden = !on;
      t.querySelectorAll('input, textarea').forEach(function (i) { i.disabled = !on; });
    });
    var any = false;
    groups.forEach(function (g) {
      var on = g.dataset.filterGroup === cat.value;
      g.hidden = !on; any = any || on;
      g.querySelectorAll('input').forEach(function (i) { i.disabled = !on; });   // hidden groups are not submitted
    });
    none.hidden = any;
    none.textContent = cat.value ? 'This category has no filters yet.' : 'Choose a category to see its filters.';
  }
  cat.addEventListener('change', syncFilters); syncFilters();

  // Add and remove specification rows; one row always stays
  var rows = form.querySelector('[data-spec-rows]');
  form.querySelector('[data-add-spec]').addEventListener('click', function () {
    var last = rows.lastElementChild.cloneNode(true);
    last.querySelectorAll('input').forEach(function (i) { i.value = i.name === 'spec_group[]' ? 'General' : ''; });
    rows.appendChild(last); syncRows();
  });
  function syncRows() {
    var all = rows.querySelectorAll('[data-spec-row]');
    all.forEach(function (r) { r.querySelector('[data-remove-spec]').hidden = all.length < 2; });
  }
  rows.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-remove-spec]'); if (!b || rows.querySelectorAll('[data-spec-row]').length < 2) return;
    var row = b.closest('[data-spec-row]'), next = row.nextElementSibling || row.previousElementSibling;
    row.remove(); syncRows(); next.querySelector('[name="spec_key[]"]').focus();
  });

  // Discount hint
  var mrp = form.elements.mrp, sell = form.elements.selling_price, hint = form.querySelector('[data-discount-hint]');
  function num(el) { return parseFloat(String(el.value).replace(/[^0-9.]/g, '')); }
  function discount() {
    var a = num(mrp), b = num(sell);
    hint.textContent = (a > 0 && b > 0 && b <= a) ? 'Discount: ' + Math.round((a - b) / a * 100) + '% off, customer saves ₹' + Math.round(a - b).toLocaleString('en-IN')
      : (b > a ? 'Selling price is higher than the MRP.' : 'Discount is calculated automatically.');
  }
  mrp.addEventListener('input', discount); sell.addEventListener('input', discount); discount();

  // Image previews (client side only)
  var inp = form.querySelector('[data-image-input]'), prev = form.querySelector('[data-image-preview]');
  // Stop images that are too large before sending, so nothing typed in the form is lost
  var problem = form.querySelector('[data-image-problem]');
  function mb(n) { return (Math.ceil(n / 104857.6) / 10) + ' MB'; }
  function checkImages() {
    var files = Array.prototype.slice.call(inp.files), d = inp.dataset, msg = '';
    var big = files.filter(function (f) { return f.size > +d.maxFile; }), total = files.reduce(function (n, f) { return n + f.size; }, 0);
    var kept = form.querySelectorAll('[name="remove_image[]"]:not(:checked)').length, left = +d.maxCount - kept - files.length;   // saved images count too
    form.querySelector('[data-image-count]').textContent = (kept + files.length) + ' of ' + d.maxCount + ' images added, ' + Math.max(0, left) + ' remaining';
    if (left < 0) msg = 'A product can have up to ' + d.maxCount + ' images. Remove ' + -left + (left === -1 ? ' image.' : ' images.');
    else if (big.length) msg = 'Too large (the limit is ' + mb(+d.maxFile) + ' each): ' + big.map(function (f) { return f.name + ', ' + mb(f.size); }).join('; ') + '. Choose smaller images.';
    else if (total > +d.maxTotal) msg = 'These images add up to ' + mb(total) + '. This server accepts ' + mb(+d.maxTotal) + ' at a time. Choose fewer now and add the rest by editing the product.';
    problem.textContent = msg; problem.hidden = !msg; inp.setCustomValidity(msg);
  }
  // Browsers replace the earlier choice each time, so keep our own list and put it back in the input
  var chosen = [];
  function sameFile(a, b) { return a.name === b.name && a.size === b.size && a.lastModified === b.lastModified; }
  function showImages() {
    var dt = new DataTransfer(); chosen.forEach(function (f) { dt.items.add(f); }); inp.files = dt.files;
    checkImages();
    prev.querySelectorAll('img').forEach(function (i) { URL.revokeObjectURL(i.src); });
    prev.innerHTML = '';
    chosen.forEach(function (f, n) {
      var box = document.createElement('div'), img = document.createElement('img'), x = document.createElement('button');
      box.className = 'flex flex-col items-center gap-1';
      img.src = URL.createObjectURL(f); img.alt = f.name; img.className = 'w-20 h-20 object-contain rounded border border-light-outline-variant bg-light-surface-container-low';
      x.type = 'button'; x.textContent = 'Remove'; x.setAttribute('aria-label', 'Remove ' + f.name); x.className = 'font-label text-label-md text-light-error hover:underline py-1';
      x.addEventListener('click', function () { chosen.splice(n, 1); showImages(); (prev.querySelectorAll('button')[Math.min(n, chosen.length - 1)] || inp).focus(); });
      box.appendChild(img); box.appendChild(x); prev.appendChild(box);
    });
  }
  form.querySelectorAll('[name="remove_image[]"]').forEach(function (c) { c.addEventListener('change', checkImages); });
  checkImages();
  inp.addEventListener('change', function () {
    Array.prototype.forEach.call(inp.files, function (f) { if (!chosen.some(function (c) { return sameFile(c, f); })) chosen.push(f); });
    showImages();
  });
})();
