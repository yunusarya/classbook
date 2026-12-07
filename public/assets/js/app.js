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
  // Pemilih (dosen / taruna): ketik untuk mencari, lalu pilih dari daftar (nama tidak diketik bebas)
  Array.prototype.forEach.call(document.querySelectorAll('[data-lecturer-picker], [data-picker]'), function (box) {
    var input = box.querySelector('input[type="text"]');
    var hid = box.querySelector('input[type="hidden"]');
    var list = box.querySelector('.picker-list');
    var url = box.getAttribute('data-url');
    var emptyMsg = box.getAttribute('data-empty') || 'Dosen tidak ditemukan. Hubungi admin untuk menambahkan.';
    var msg = input.getAttribute('data-msg') || 'Pilih nama dosen dari daftar.';
    var keep = box.hasAttribute('data-keep');
    var initial = input.value;
    var timer = null, seq = 0, idx = -1, chosen = input.value;
    function validate() {
      var ok = !!hid.value || (input.value === '' && !input.required) || (keep && input.value === initial);
      input.setCustomValidity(ok ? '' : msg);
    }
    function close() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); idx = -1; }
    function pick(li) {
      hid.value = li.getAttribute('data-id'); input.value = li.textContent; chosen = input.value;
      validate(); close();
    }
    function render(items) {
      list.innerHTML = '';
      if (!items.length) {
        var n = document.createElement('li'); n.className = 'picker-empty'; n.textContent = emptyMsg; list.appendChild(n);
      }
      items.forEach(function (it) {
        var li = document.createElement('li'); li.setAttribute('role', 'option'); li.setAttribute('data-id', it.id); li.textContent = it.label || it.name; list.appendChild(li);
      });
      list.hidden = false; input.setAttribute('aria-expanded', 'true'); idx = -1;
    }
    function load() {
      var my = ++seq;
      fetch(url + '?q=' + encodeURIComponent(input.value), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : { items: [] }; })
        .then(function (d) { if (my === seq) { render(d.items || []); } })
        .catch(function () {});
    }
    input.addEventListener('input', function () {
      if (input.value !== chosen) { hid.value = ''; }
      validate();
      clearTimeout(timer); timer = setTimeout(load, 200);
    });
    input.addEventListener('focus', function () { if (!hid.value) { load(); } });
    input.addEventListener('keydown', function (e) {
      var items = list.querySelectorAll('li[role="option"]');
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (list.hidden) { load(); return; }
        e.preventDefault();
        idx = e.key === 'ArrowDown' ? Math.min(idx + 1, items.length - 1) : Math.max(idx - 1, 0);
        items.forEach(function (li, i) { li.classList.toggle('active', i === idx); });
      } else if (e.key === 'Enter' && !list.hidden && idx >= 0 && items[idx]) {
        e.preventDefault(); pick(items[idx]);
      } else if (e.key === 'Escape') { close(); }
    });
    list.addEventListener('mousedown', function (e) {
      var li = e.target.closest ? e.target.closest('li[role="option"]') : null;
      if (li) { e.preventDefault(); pick(li); }
    });
    document.addEventListener('click', function (e) { if (!box.contains(e.target)) { close(); } });
    if (!hid.value || hid.value === '0') { hid.value = ''; if (input.value && !keep) { input.value = ''; chosen = ''; } }
    validate();
  });
  // Kelas gabungan: tampilkan isian Program Studi dan Semester bila dicentang
  (function () {
    var cb = document.querySelector('[data-combined-toggle]');
    var box = document.querySelector('[data-combined-box]');
    if (!cb || !box) { return; }
    var sel = box.querySelectorAll('select');
    function sync() {
      box.hidden = !cb.checked;
      for (var i = 0; i < sel.length; i++) { sel[i].required = cb.checked; if (!cb.checked) { sel[i].value = ''; } }
    }
    cb.addEventListener('change', sync);
    sync();
  })();
  // PWA: daftarkan service worker agar dapat dipasang di layar utama Android
  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === '127.0.0.1' || location.hostname === 'localhost')) {
    window.addEventListener('load', function () { navigator.serviceWorker.register('/sw.js').catch(function () {}); });
  }
})();
