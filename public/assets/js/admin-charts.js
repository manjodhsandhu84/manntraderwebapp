// Sales graphs: shows the amount for the bar under the mouse or finger, or chosen with the arrow keys.
(function () {
  document.querySelectorAll('[data-chart]').forEach(function (chart) {
    var plot = chart.querySelector('.chart-plot'), cols = Array.prototype.slice.call(chart.querySelectorAll('.chart-col')), tip = chart.querySelector('[data-chart-tip]'), at = -1;
    function show(i) {
      if (cols[at]) cols[at].classList.remove('on');
      at = i; var c = cols[i]; tip.hidden = !c; if (!c) return;
      c.classList.add('on'); tip.firstChild.textContent = c.dataset.value; tip.lastChild.textContent = c.dataset.name;
      var x = c.offsetLeft + c.offsetWidth / 2, w = tip.offsetWidth, left = x + 14 + w > plot.offsetWidth ? x - w - 14 : x + 14;   // beside the bar, inside the graph
      tip.style.left = Math.max(0, Math.min(left, plot.offsetWidth - w)) + 'px';
    }
    plot.addEventListener('pointermove', function (ev) { pick(ev); }); plot.addEventListener('pointerdown', function (ev) { pick(ev); });
    function pick(ev) { var r = plot.getBoundingClientRect(), i = Math.floor((ev.clientX - r.left) / r.width * cols.length); i = Math.max(0, Math.min(cols.length - 1, i)); if (i !== at) show(i); }
    plot.addEventListener('pointerleave', function (ev) { if (ev.pointerType === 'mouse') show(-1); });
    chart.addEventListener('keydown', function (ev) {
      var i = { ArrowRight: at + 1, ArrowLeft: at < 0 ? cols.length - 1 : at - 1, Home: 0, End: cols.length - 1 }[ev.key];
      if (ev.key === 'Escape') show(-1); else if (i !== undefined) { ev.preventDefault(); show(Math.max(0, Math.min(cols.length - 1, i))); }
    });
    chart.addEventListener('blur', function () { show(-1); });
    document.addEventListener('pointerdown', function (ev) { if (!chart.contains(ev.target)) show(-1); });
  });
})();
