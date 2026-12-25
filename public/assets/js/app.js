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
  var palette = ['#472f34', '#f2b705', '#c0505e', '#b8860b', '#8a5a44', '#d98a7a', '#9a8f86', '#e0a100'];
  if (window.Chart) {
    window.Chart.defaults.font.family = 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif';
    window.Chart.defaults.color = '#6b5558';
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
          y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f6ecec' } },
          x: { grid: { display: false } }
        }
      };
      if (cfg.horizontal) { opts.indexAxis = 'y'; }
      if (cfg.decimals) { opts.scales.y.ticks = { precision: 1 }; }
      new window.Chart(cv.getContext('2d'), { type: type, data: { labels: cfg.labels || [], datasets: datasets }, options: opts });
    });
  }
  // Pemilih (dosen / taruna): ketik untuk mencari, lalu pilih dari daftar (nama tidak diketik bebas)
  function initPicker(box) {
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
      if (!li.getAttribute('data-id')) { return; }
      hid.value = li.getAttribute('data-id'); input.value = li.getAttribute('data-name') || li.textContent; chosen = input.value;
      validate(); close();
    }
    function render(items) {
      list.innerHTML = '';
      if (!items.length) {
        var n = document.createElement('li'); n.className = 'picker-empty'; n.textContent = emptyMsg; list.appendChild(n);
      }
      items.forEach(function (it) {
        var li = document.createElement('li'); li.setAttribute('role', 'option'); li.setAttribute('data-id', it.id); li.textContent = it.label || it.name;
        if (it.busy) { li.className = 'busy'; li.setAttribute('aria-disabled', 'true'); li.removeAttribute('data-id'); } else { li.setAttribute('data-name', it.name || it.label); }
        list.appendChild(li);
      });
      list.hidden = false; input.setAttribute('aria-expanded', 'true'); idx = -1;
    }
    function load() {
      var my = ++seq;
      var extra = '', ctx = box.getAttribute('data-ctx'), cf = ctx ? document.getElementById(ctx) : null;
      if (cf) {
        var g = function (n) { var el = cf.querySelector('[name="' + n + '"]'); return el ? el.value : ''; };
        extra = '&date=' + encodeURIComponent(g('meet_date')) + '&start=' + encodeURIComponent(g('start_time')) + '&end=' + encodeURIComponent(g('end_time')) + '&except=' + encodeURIComponent(g('id'));
      }
      fetch(url + '?q=' + encodeURIComponent(input.value) + extra, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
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
  }
  Array.prototype.forEach.call(document.querySelectorAll('[data-lecturer-picker], [data-picker]'), initPicker);
  // Undangan rapat: tambah / hapus baris dosen
  (function () {
    var rows = document.getElementById('inv-rows'), tpl = document.getElementById('inv-tpl');
    if (!rows || !tpl) { return; }
    document.addEventListener('click', function (e) {
      var t = e.target;
      if (t.closest && t.closest('[data-add-invitee]')) {
        var d = document.createElement('div'); d.innerHTML = tpl.innerHTML;
        var row = d.firstElementChild; rows.appendChild(row);
        initPicker(row.querySelector('[data-picker]')); row.querySelector('input[type="text"]').focus();
      } else if (t.closest && t.closest('[data-remove-row]')) {
        var r = t.closest('.inv-row');
        if (rows.children.length > 1) { rows.removeChild(r); } else { r.querySelector('input[type="text"]').value = ''; r.querySelector('input[type="hidden"]').value = ''; }
      }
    });
    var iso = document.querySelector('#meetform [data-dmy-iso]'), day = document.getElementById('meet_day');
    var H = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    function showDay() { if (iso && day && iso.value) { var p = iso.value.split('-'); day.textContent = H[new Date(+p[0], +p[1] - 1, +p[2]).getDay()]; } }
    if (iso) { iso.addEventListener('change', showDay); iso.addEventListener('input', showDay); }
  })();
  // Saran nama saat mengetik (filter laporan): pilih dari daftar atau ketik bebas
  Array.prototype.forEach.call(document.querySelectorAll('[data-suggest]'), function (box) {
    var input = box.querySelector('input'), list = box.querySelector('.picker-list'), url = box.getAttribute('data-url');
    var timer = null, seq = 0, idx = -1;
    function close() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); idx = -1; }
    function render(items) {
      list.innerHTML = '';
      if (!items.length) { close(); return; }
      items.forEach(function (it) { var li = document.createElement('li'); li.setAttribute('role', 'option'); li.textContent = it.name; list.appendChild(li); });
      list.hidden = false; input.setAttribute('aria-expanded', 'true'); idx = -1;
    }
    function load() {
      var my = ++seq, v = input.value.trim();
      if (v.length < 1) { close(); return; }
      fetch(url + '?q=' + encodeURIComponent(v), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : { items: [] }; })
        .then(function (d) { if (my === seq) { render(d.items || []); } })
        .catch(function () {});
    }
    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(load, 200); });
    input.addEventListener('keydown', function (e) {
      var items = list.querySelectorAll('li');
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (list.hidden) { return; }
        e.preventDefault();
        idx = e.key === 'ArrowDown' ? Math.min(idx + 1, items.length - 1) : Math.max(idx - 1, 0);
        items.forEach(function (li, i) { li.classList.toggle('active', i === idx); });
      } else if (e.key === 'Enter' && !list.hidden && idx >= 0 && items[idx]) {
        e.preventDefault(); input.value = items[idx].textContent; close();
      } else if (e.key === 'Escape') { close(); }
    });
    list.addEventListener('mousedown', function (e) {
      var li = e.target.closest ? e.target.closest('li') : null;
      if (li) { e.preventDefault(); input.value = li.textContent; close(); }
    });
    document.addEventListener('click', function (e) { if (!box.contains(e.target)) { close(); } });
  });
  // Hak akses: mencentang Edit otomatis mencentang Lihat; menghapus Lihat menghapus Edit
  document.addEventListener('change', function (e) {
    var t = e.target, g, box;
    if (!t || !t.hasAttribute) { return; }
    if (t.hasAttribute('data-perm-edit') && t.checked) {
      g = t.getAttribute('data-perm-edit'); box = document.querySelector('[data-perm-view="' + g + '"]');
      if (box) { box.checked = true; }
    } else if (t.hasAttribute('data-perm-view') && !t.checked) {
      g = t.getAttribute('data-perm-view'); box = document.querySelector('[data-perm-edit="' + g + '"]');
      if (box) { box.checked = false; }
    }
  });
  // Kelas gabungan: 2-4 baris (Program Studi, Semester, Kelas); baris kosong tidak ikut terkirim
  (function () {
    var cb = document.querySelector('[data-combined-toggle]');
    var box = document.querySelector('[data-combined-box]');
    if (!cb || !box) { return; }
    var rows = box.querySelectorAll('[data-combined-row]');
    var add = box.querySelector('[data-combined-add]');
    var del = box.querySelector('[data-combined-del]');
    function visible() { var n = 0; for (var i = 0; i < rows.length; i++) { if (!rows[i].hidden) { n++; } } return n; }
    function sync() {
      box.hidden = !cb.checked;
      var n = visible();
      for (var i = 0; i < rows.length; i++) {
        var f = rows[i].querySelectorAll('[data-cb-field]');
        for (var j = 0; j < f.length; j++) {
          f[j].disabled = rows[i].hidden || !cb.checked;
          f[j].required = cb.checked && !rows[i].hidden;
          if (!cb.checked) { f[j].value = ''; }
        }
      }
      if (add) { add.disabled = n >= rows.length; }
      if (del) { del.disabled = n <= 1; }
    }
    cb.addEventListener('change', sync);
    if (add) { add.addEventListener('click', function () { var n = visible(); if (n < rows.length) { rows[n].hidden = false; sync(); } }); }
    if (del) { del.addEventListener('click', function () { var n = visible(); if (n > 1) { rows[n - 1].hidden = true; var f = rows[n - 1].querySelectorAll('[data-cb-field]'); for (var j = 0; j < f.length; j++) { f[j].value = ''; } sync(); } }); }
    sync();
  })();
  // Tanggal hh/bb/tttt: ketik manual atau pilih dari kalender; nilai kirim tetap ISO
  (function () {
    var wraps = document.querySelectorAll('[data-dmy]');
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function parse(t) {
      var m = /^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/.exec(t.trim());
      if (!m) { return ''; }
      var d = +m[1], mo = +m[2], y = +m[3], dt = new Date(y, mo - 1, d);
      if (dt.getFullYear() !== y || dt.getMonth() !== mo - 1 || dt.getDate() !== d) { return ''; }
      return y + '-' + pad(mo) + '-' + pad(d);
    }
    Array.prototype.forEach.call(wraps, function (w) {
      var tx = w.querySelector('[data-dmy-text]'), iso = w.querySelector('[data-dmy-iso]'), btn = w.querySelector('[data-dmy-btn]');
      function fromText() {
        var v = tx.value.trim() === '' ? '' : parse(tx.value);
        iso.value = v;
        tx.setCustomValidity(tx.value.trim() !== '' && v === '' ? 'Format tanggal: hh/bb/tttt' : '');
      }
      tx.addEventListener('input', function () {
        var d = tx.value.replace(/[^0-9]/g, '');
        if (/^\d{5,8}$/.test(d) && tx.value.indexOf('/') === -1) { tx.value = d.slice(0, 2) + '/' + d.slice(2, 4) + (d.length > 4 ? '/' + d.slice(4, 8) : ''); }
        fromText();
      });
      tx.addEventListener('blur', fromText);
      iso.addEventListener('change', function () {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso.value);
        tx.value = m ? m[3] + '/' + m[2] + '/' + m[1] : '';
        tx.setCustomValidity('');
      });
      btn.addEventListener('click', function () {
        if (iso.showPicker) { try { iso.showPicker(); return; } catch (e) { /* lanjut */ } }
        iso.focus(); iso.click();
      });
    });
  })();
  // PWA: daftarkan service worker agar dapat dipasang di layar utama Android
  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === '127.0.0.1' || location.hostname === 'localhost')) {
    window.addEventListener('load', function () { navigator.serviceWorker.register('/sw.js').catch(function () {}); });
  }
})();
