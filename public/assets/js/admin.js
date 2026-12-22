(function () {
  // Confirm before destructive actions
  document.addEventListener('submit', function (ev) {
    var m = ev.target.dataset && ev.target.dataset.confirm;
    if (m && !window.confirm(m)) ev.preventDefault();
  });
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
      var on = t.dataset.specTemplate === cat.value; t.hidden = !on;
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

  // Add specification rows
  var rows = form.querySelector('[data-spec-rows]');
  form.querySelector('[data-add-spec]').addEventListener('click', function () {
    var last = rows.lastElementChild.cloneNode(true);
    last.querySelectorAll('input').forEach(function (i) { i.value = i.name === 'spec_group[]' ? 'General' : ''; });
    rows.appendChild(last);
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
    if (files.length > +d.maxCount) msg = 'Choose up to ' + d.maxCount + ' images. You chose ' + files.length + '.';
    else if (big.length) msg = 'Too large (the limit is ' + mb(+d.maxFile) + ' each): ' + big.map(function (f) { return f.name + ', ' + mb(f.size); }).join('; ') + '. Choose smaller images.';
    else if (total > +d.maxTotal) msg = 'These images add up to ' + mb(total) + '. This server accepts ' + mb(+d.maxTotal) + ' at a time. Choose fewer now and add the rest by editing the product.';
    problem.textContent = msg; problem.hidden = !msg; inp.setCustomValidity(msg);
  }
  inp.addEventListener('change', function () {
    checkImages();
    prev.innerHTML = '';
    Array.prototype.forEach.call(inp.files, function (f) {
      if (!/^image\//.test(f.type)) return;
      var img = document.createElement('img'); img.src = URL.createObjectURL(f); img.className = 'w-20 h-20 object-contain rounded border border-light-outline-variant bg-light-surface-container-low';
      prev.appendChild(img);
    });
  });
})();
