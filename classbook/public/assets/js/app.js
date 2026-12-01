/* AMNI ClassBook - perilaku antarmuka (tanpa inline script, kompatibel CSP) */
(function () {
  'use strict';

  // Konfirmasi aksi berbahaya: <form data-confirm="Pesan"> atau <a data-confirm="Pesan">
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); }
  });
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-confirm]') : null;
    if (a && !window.confirm(a.getAttribute('data-confirm'))) { e.preventDefault(); }
    var p = e.target.closest ? e.target.closest('[data-print]') : null;
    if (p) { e.preventDefault(); window.print(); }
    var t = e.target.closest ? e.target.closest('[data-toggle-sidebar]') : null;
    if (t) { var sb = document.getElementById('sidebar'); if (sb) { sb.classList.toggle('open'); } }
    var n = e.target.closest ? e.target.closest('[data-toggle-nav]') : null;
    if (n) { var tl = document.getElementById('topLinks'); if (tl) { tl.classList.toggle('open'); } }
    var sbEl = document.getElementById('sidebar');
    if (sbEl && sbEl.classList.contains('open') && !e.target.closest('#sidebar') && !e.target.closest('[data-toggle-sidebar]')) {
      sbEl.classList.remove('open');
    }
  });

  // Hapus banyak: <form data-bulk-confirm="... {n} ..." data-bulk-empty="..."> + kotak centang name="ids[]" form="id-form"
  document.addEventListener('submit', function (e) {
    var f = e.target;
    var tpl = f.getAttribute && f.getAttribute('data-bulk-confirm');
    if (!tpl) { return; }
    var n = document.querySelectorAll('input[name="ids[]"][form="' + f.id + '"]:checked').length;
    if (n === 0) { e.preventDefault(); window.alert(f.getAttribute('data-bulk-empty') || 'Tidak ada yang dipilih.'); return; }
    if (!window.confirm(tpl.replace('{n}', String(n)))) { e.preventDefault(); }
  });
  document.addEventListener('change', function (e) {
    var all = e.target.closest ? e.target.closest('[data-check-all]') : null;
    if (!all) { return; }
    var name = all.getAttribute('data-check-all');
    Array.prototype.forEach.call(document.querySelectorAll('input[type=checkbox][name="' + name + '"]'), function (cb) { cb.checked = all.checked; });
  });

  // Jam selesai selalu setelah jam mulai
  function syncTimes(scope) {
    var start = scope.querySelector('select[data-time="start"]');
    var end = scope.querySelector('select[data-time="end"]');
    if (!start || !end) { return; }
    function apply(changed) {
      var s = start.value;
      var firstOk = null;
      Array.prototype.forEach.call(end.options, function (o) {
        o.disabled = o.value <= s;
        if (!o.disabled && firstOk === null) { firstOk = o; }
      });
      if (end.value <= s && firstOk) { end.value = firstOk.value; }
    }
    start.addEventListener('change', apply);
    apply();
  }
  Array.prototype.forEach.call(document.querySelectorAll('form'), syncTimes);

  // Auto-submit pada <select data-autosubmit>
  Array.prototype.forEach.call(document.querySelectorAll('select[data-autosubmit]'), function (el) {
    el.addEventListener('change', function () { if (el.form) { el.form.submit(); } });
  });

  // Input WhatsApp: hanya angka, +, spasi, strip
  Array.prototype.forEach.call(document.querySelectorAll('input[data-wa]'), function (el) {
    el.addEventListener('input', function () { el.value = el.value.replace(/[^0-9+\s-]/g, ''); });
  });

  // Auto-uppercase kode booking
  Array.prototype.forEach.call(document.querySelectorAll('input[data-upper]'), function (el) {
    el.addEventListener('input', function () { el.value = el.value.toUpperCase(); });
  });

  // Grafik: <canvas data-chart='{"type":"bar","labels":[],"datasets":[{"label":"","data":[]}]}'>
  var palette = ['#0b2545', '#c9a227', '#2f6db5', '#2a9d8f', '#e07a5f', '#7b5ea7', '#8aa1c1', '#b08900'];
  if (window.Chart) {
    window.Chart.defaults.font.family = 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif';
    window.Chart.defaults.color = '#51607a';
    Array.prototype.forEach.call(document.querySelectorAll('canvas[data-chart]'), function (cv) {
      var cfg;
      try { cfg = JSON.parse(cv.getAttribute('data-chart')); } catch (err) { return; }
      var type = cfg.type || 'bar';
      var circular = (type === 'doughnut' || type === 'pie');
      var datasets = (cfg.datasets || []).map(function (d, i) {
        var o = Object.assign({}, d);
        if (circular) {
          o.backgroundColor = o.backgroundColor || palette;
          o.borderWidth = 2;
        } else if (type === 'line') {
          o.borderColor = o.borderColor || palette[0];
          o.backgroundColor = o.backgroundColor || 'rgba(201,162,39,.18)';
          o.fill = true; o.tension = 0.3; o.pointRadius = 2; o.borderWidth = 2.5;
        } else {
          o.backgroundColor = o.backgroundColor || (i === 0 ? palette[0] : palette[1]);
          o.borderRadius = 5; o.maxBarThickness = 38;
        }
        return o;
      });
      var opts = {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: circular || datasets.length > 1, position: 'bottom' } },
        scales: circular ? {} : {
          y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef1f6' } },
          x: { grid: { display: false } }
        }
      };
      if (cfg.horizontal) { opts.indexAxis = 'y'; }
      if (cfg.decimals) { opts.scales.y.ticks = { precision: 1 }; }
      new window.Chart(cv.getContext('2d'), { type: type, data: { labels: cfg.labels || [], datasets: datasets }, options: opts });
    });
  }
})();
