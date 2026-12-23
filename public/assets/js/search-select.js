// Adds a search box on top of a long dropdown: <select data-search-select="Search brands">.
// The real <select> stays in the page and keeps the value, so saving works as usual, with or without this script.
(function () {
  function plain(t) { return t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/&/g, ' and ').replace(/[^a-z0-9]+/g, ' ').trim(); }
  function el(tag, cls, attrs) { var n = document.createElement(tag); n.className = cls; for (var k in attrs || {}) n.setAttribute(k, attrs[k]); return n; }

  document.querySelectorAll('select[data-search-select]').forEach(function (sel, no) {
    var id = 'search-select-' + no, name = sel.getAttribute('aria-label') || '';
    var wrap = el('div', 'relative flex-1 min-w-0'), panel = el('div', 'absolute left-0 top-full z-30 mt-1 w-full rounded border border-light-outline-variant bg-light-surface-container-lowest shadow-lg');
    var button = el('button', 'relative w-full min-w-0 flex items-center justify-between gap-gutter-sm rounded border px-3 py-2.5 text-left text-body-md bg-light-surface-container-lowest focus:border-light-primary focus:outline-none focus:ring-1 focus:ring-light-primary ' +
      (sel.classList.contains('border-light-error') ? 'border-light-error' : 'border-light-outline-variant'), { type: 'button', 'aria-haspopup': 'listbox', 'aria-expanded': 'false' });
    var text = el('span', 'truncate'), icon = el('span', 'material-symbols-outlined text-body-lg text-light-on-surface-variant shrink-0', { 'aria-hidden': 'true' }); icon.textContent = 'expand_more';
    var top = el('div', 'p-2 border-b border-light-outline-variant');
    var search = el('input', 'w-full rounded border border-light-outline-variant px-3 py-2 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary',
      { type: 'text', role: 'combobox', placeholder: sel.dataset.searchSelect, 'aria-label': sel.dataset.searchSelect, 'aria-autocomplete': 'list', 'aria-expanded': 'true', 'aria-controls': id, autocomplete: 'off', spellcheck: 'false' });
    var list = el('div', 'overflow-y-auto py-1', { id: id, role: 'listbox', 'aria-label': name }); list.style.maxHeight = '17rem';
    var none = el('p', 'px-3 py-2 text-body-md text-light-on-surface-variant', { role: 'status' }); none.textContent = sel.dataset.searchNone || 'Nothing found.'; none.hidden = true;
    panel.style.minWidth = '16rem'; panel.hidden = true;
    button.append(text, icon); top.append(search); panel.append(top, list, none);
    sel.parentNode.insertBefore(wrap, sel); wrap.append(sel, button, panel);
    // Kept behind the button, so the browser's "please select" message still points here
    sel.tabIndex = -1; sel.setAttribute('aria-hidden', 'true'); sel.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;opacity:0;pointer-events:none';

    var shown = [], active = -1;
    function sync() {
      var o = sel.options[sel.selectedIndex]; text.textContent = o ? o.text.trim() : '';
      text.classList.toggle('text-light-on-surface-variant', !sel.value); button.setAttribute('aria-label', name + ': ' + text.textContent);
    }
    function mark(i) {
      if (shown[active]) shown[active].classList.remove('bg-light-surface-container');
      active = i; var n = shown[i];
      if (n) { n.classList.add('bg-light-surface-container'); n.scrollIntoView({ block: 'nearest' }); search.setAttribute('aria-activedescendant', n.id); } else search.removeAttribute('aria-activedescendant');
    }
    function draw() {
      var q = plain(search.value), words = q ? q.split(' ') : [], group = null, current = -1;
      var hits = Array.prototype.filter.call(sel.options, function (o) {
        if (!o.value) return !q;
        var t = plain(o.text + ' ' + (o.parentNode.label || '')); return words.every(function (w) { return t.indexOf(w) >= 0; });
      });
      // In a list without groups, names that start with the typed text come first
      if (q && !sel.querySelector('optgroup')) hits = hits.filter(function (o) { return plain(o.text).indexOf(q) === 0; }).concat(hits.filter(function (o) { return plain(o.text).indexOf(q) !== 0; }));
      list.textContent = ''; shown = []; active = -1;
      hits.forEach(function (o) {
        var g = o.parentNode.label || '';
        if (g && g !== group) { var h = el('div', 'px-3 pt-2 pb-1 font-label text-label-md text-light-on-surface-variant', { role: 'presentation' }); h.textContent = g; list.append(h); }
        group = g;
        var on = o.selected && o.value, deep = o.textContent.match(/^[\u00a0 ]*/)[0].length;   // sub-types are indented with spaces
        var n = el('div', 'px-3 py-2 text-body-md cursor-pointer ' + (on ? 'text-light-primary font-semibold' : ''), { id: id + '-' + shown.length, role: 'option', 'aria-selected': on ? 'true' : 'false' });
        n.style.paddingLeft = (g ? 1.25 : 0.75) + Math.min(deep, 8) * 0.25 + 'rem'; n.textContent = o.text.trim(); n._value = o.value;
        if (on) current = shown.length; shown.push(n); list.append(n);
      });
      none.hidden = shown.length > 0; list.hidden = !shown.length; mark(q ? 0 : Math.max(current, 0));
    }
    function open() { if (!panel.hidden) return; panel.hidden = false; button.setAttribute('aria-expanded', 'true'); search.value = ''; draw(); search.focus({ preventScroll: true }); panel.scrollIntoView({ block: 'nearest' }); }
    function close(back) { if (panel.hidden) return; panel.hidden = true; button.setAttribute('aria-expanded', 'false'); if (back) button.focus(); }
    function choose(n) { if (!n) return; var changed = sel.value !== n._value; sel.value = n._value; close(true); if (changed) sel.dispatchEvent(new Event('change', { bubbles: true })); }

    button.addEventListener('click', function () { if (panel.hidden) open(); else close(true); });
    button.addEventListener('keydown', function (ev) { if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') { ev.preventDefault(); open(); } });
    search.addEventListener('input', draw);
    search.addEventListener('keydown', function (ev) {
      if (ev.isComposing) return;
      if (ev.key === 'ArrowDown') { ev.preventDefault(); mark(Math.min(active + 1, shown.length - 1)); }
      else if (ev.key === 'ArrowUp') { ev.preventDefault(); mark(Math.max(active - 1, 0)); }
      else if (ev.key === 'Enter') { ev.preventDefault(); choose(shown[active]); }   // never submits the form
      else if (ev.key === 'Escape') { ev.preventDefault(); close(true); }
    });
    list.addEventListener('mousedown', function (ev) { ev.preventDefault(); });   // keep the cursor in the search box
    list.addEventListener('click', function (ev) { choose(ev.target.closest('[role="option"]')); });
    wrap.addEventListener('focusout', function (ev) { if (ev.relatedTarget && !wrap.contains(ev.relatedTarget)) close(false); });
    document.addEventListener('pointerdown', function (ev) { if (!wrap.contains(ev.target)) close(false); });
    sel.addEventListener('change', sync); window.addEventListener('pageshow', sync); sync();
  });
})();
