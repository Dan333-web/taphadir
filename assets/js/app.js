/* TapHadir – skrip umum (menu mobile, dialog form, konfirmasi hapus) */
(function () {
  'use strict';

  // --- menu sidebar di layar kecil ---
  var sb = document.getElementById('sidebar'), scrim = document.getElementById('scrim'), btn = document.getElementById('menuBtn');
  function toggle(open) {
    if (!sb) return;
    sb.classList.toggle('open', open);
    if (scrim) scrim.classList.toggle('open', open);
  }
  if (btn) btn.addEventListener('click', function () { toggle(!sb.classList.contains('open')); });
  if (scrim) scrim.addEventListener('click', function () { toggle(false); });

  // --- dialog tambah/ubah: <button data-open="dlg" data-fill='{"id":1,"name":"x"}'> ---
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-open]');
    if (o) {
      var dlg = document.getElementById(o.getAttribute('data-open'));
      if (!dlg) return;
      var form = dlg.querySelector('form');
      form.reset();
      var data = {};
      try { data = JSON.parse(o.getAttribute('data-fill') || '{}'); } catch (err) {}
      form.querySelectorAll('[name]').forEach(function (el) {
        if (el.name === '_csrf' || el.name === 'action' || !(el.name in data)) return;   // yang tidak diberi nilai tetap default (hasil reset)
        var v = data[el.name];
        if (el.type === 'checkbox') el.checked = !!Number(v);
        else el.value = (v === null || v === undefined) ? '' : v;
      });
      var t = dlg.querySelector('.modal-h h3');
      if (t && o.getAttribute('data-title')) t.textContent = o.getAttribute('data-title');
      dlg.showModal();
      var first = dlg.querySelector('.fi:not([type=hidden])');
      if (first) setTimeout(function () { first.focus(); }, 30);
      return;
    }
    var c = e.target.closest('[data-close]');
    if (c) { var d = c.closest('dialog'); if (d) d.close(); }
  });
  document.addEventListener('click', function (e) {          // klik latar dialog = tutup
    if (e.target.tagName === 'DIALOG') e.target.close();
  });

  // --- konfirmasi aksi berbahaya: <form data-confirm="Yakin?"> ---
  document.addEventListener('submit', function (e) {
    var m = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (m && !window.confirm(m)) e.preventDefault();
  });

  // --- pesan flash hilang otomatis ---
  setTimeout(function () {
    document.querySelectorAll('.flash.ok').forEach(function (f) { f.style.transition = 'opacity .4s'; f.style.opacity = '0'; setTimeout(function () { f.remove(); }, 450); });
  }, 5000);

  // --- tangkap UID dari reader di halaman registrasi kartu ---
  var cap = document.getElementById('uidCapture');
  if (cap) {
    cap.focus();
    cap.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); }); // reader biasanya mengirim Enter
    cap.addEventListener('input', function () { cap.value = cap.value.toUpperCase().replace(/[^0-9A-Z]/g, ''); });
  }
})();
