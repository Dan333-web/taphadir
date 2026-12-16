/*
 * TapHadir – skrip kiosk.
 * USB RFID reader bekerja seperti keyboard: mengetik UID lalu menekan Enter.
 * Skrip ini menjaga fokus pada input tersembunyi, mengirim UID ke api/tap.php setelah
 * lengkap (Enter, atau jeda ketik singkat bila panjang UID sudah memenuhi), lalu
 * menampilkan hasil. Status "berhasil" HANYA muncul setelah server mengonfirmasi.
 */
(function () {
  'use strict';

  var body = document.body;
  var csrf = body.dataset.csrf;
  var sessionId = parseInt(body.dataset.session, 10) || 0;
  var minLen = parseInt(body.dataset.minlen, 10) || 8;
  var kiosk = document.getElementById('kiosk');
  var input = document.getElementById('uid');
  var manualForm = document.getElementById('manualTap');
  var manualInput = document.getElementById('manualUid');
  var viewIdle = document.getElementById('viewIdle');
  var viewResult = document.getElementById('viewResult');
  var preview = document.getElementById('uidPreview');
  var netChip = document.getElementById('netChip');
  var netText = document.getElementById('netText');
  var ICON = window.KIOSK_ICONS || {};
  var busy = false, idleTimer = null, resetTimer = null, typeTimer = null;

  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

  /* ---------- jam ---------- */
  var HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  var BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  function tick() {
    var n = new Date(), p = function (x) { return (x < 10 ? '0' : '') + x; };
    var c = document.getElementById('clock'), d = document.getElementById('dateText');
    if (c) c.textContent = p(n.getHours()) + ':' + p(n.getMinutes());
    if (d) d.textContent = HARI[n.getDay()] + ', ' + n.getDate() + ' ' + BULAN[n.getMonth()] + ' ' + n.getFullYear();
  }
  tick(); setInterval(tick, 10000);

  /* ---------- fokus input ---------- */
  function focusInput() {
    if (input && document.activeElement !== input && !(manualForm && manualForm.contains(document.activeElement))) input.focus({ preventScroll: true });
  }
  document.addEventListener('click', focusInput);
  window.addEventListener('focus', focusInput);
  setInterval(focusInput, 1500);
  focusInput();

  /* ---------- tampilan hasil ---------- */
  var THEME = { success: 'ok', duplicate: 'warn', unregistered: 'err', inactive: 'err', not_member: 'err', empty: 'warn', no_session: 'net', net: 'net', error: 'net', auth: 'net' };
  var TITLE = {
    success: 'Presensi Berhasil', duplicate: 'Presensi Sudah Tercatat', unregistered: 'Kartu Tidak Dikenali', inactive: 'Kartu Dinonaktifkan',
    not_member: 'Bukan Peserta Sesi', empty: 'UID Tidak Terbaca', no_session: 'Sesi Tidak Aktif', net: 'Gagal Menghubungi Server', error: 'Terjadi Kesalahan', auth: 'Sesi Login Berakhir'
  };
  var BADGE = { success: ['ok', 'check'], duplicate: ['warn', 'alert'], empty: ['warn', 'alert'], unregistered: ['err', 'x'], inactive: ['err', 'x'], not_member: ['err', 'x'], no_session: ['net', 'alert'], net: ['net', 'wifioff'], error: ['net', 'alert'], auth: ['net', 'alert'] };

  function setTheme(t) { kiosk.className = 'kiosk th-' + t; }

  function personBlock(s, tone) {
    if (!s) return '';
    var colors = { ok: ['#DBEAFE', '#1D4ED8'], warn: ['#FEF3C7', '#B45309'], err: ['#FEE2E2', '#B91C1C'] }[tone] || ['#DBEAFE', '#1D4ED8'];
    return '<div class="k-person"><div class="avatar" style="width:72px;height:72px;background:' + colors[0] + ';color:' + colors[1] + ';font-size:26px">' + esc(s.initials) + '</div>' +
      '<div><b>' + esc(s.name) + '</b><span>NIM ' + esc(s.nim) + ' · ' + esc(s['class']) + '</span></div></div>';
  }

  function render(res) {
    var code = res.code, theme = THEME[code] || 'net', b = BADGE[code] || ['net', 'alert'];
    var html = '<div class="k-badge ' + b[0] + '">' + (ICON[b[1]] || '') + '</div>' +
      '<h2>' + esc(TITLE[code] || 'Terjadi Kesalahan') + '</h2><p class="k-sub">' + esc(res.message) + '</p>';
    var wait = 4000;

    if (code === 'success') {
      html += personBlock(res.student, 'ok') +
        '<div class="k-details"><div><span>Waktu tercatat</span><b>' + esc(res.time) + ' WIB</b></div><div><span>Sesi</span><b>Pertemuan ' + esc(res.session && res.session.meeting) + '</b></div><div><span>Status</span><b>Hadir</b></div></div>';
    } else if (code === 'duplicate') {
      html += personBlock(res.student, 'warn') +
        '<div class="k-details"><div><span>Tercatat pertama</span><b>' + esc(res.first_time) + ' WIB</b></div><div><span>Status</span><b>Hadir</b></div></div>';
    } else if (code === 'unregistered' || code === 'inactive' || code === 'not_member') {
      html += (res.student ? personBlock(res.student, 'err') : '') +
        '<div class="k-uidbox"><span>UID TERBACA</span><b>' + esc(res.uid || '') + '</b></div>' +
        '<div class="k-help">' + (ICON.user || '') + '<span>Hubungi admin atau wali kelas untuk bantuan.</span></div>';
      wait = 5000;
    } else if (code === 'net') {
      html += '<div class="k-uidbox"><span>UID TERBACA</span><b>' + esc(res.uid || '') + '</b></div>' +
        '<div class="k-help">' + (ICON.refresh || '') + '<span>Periksa koneksi jaringan, lalu tempelkan kartu kembali. Jika berlanjut, beri tahu petugas.</span></div>';
      wait = 5000;
    }
    html += '<div class="k-auto"><div class="k-auto-bar"><i id="autoBar" style="width:0%;transition:width ' + wait + 'ms linear"></i></div><span>Kembali ke layar siap dalam ' + Math.round(wait / 1000) + ' detik</span></div>';

    viewResult.innerHTML = html;
    viewResult.classList.remove('k-flash'); void viewResult.offsetWidth; viewResult.classList.add('k-flash');
    viewIdle.hidden = true; viewResult.hidden = false;
    setTheme(theme);
    requestAnimationFrame(function () { var bar = document.getElementById('autoBar'); if (bar) bar.style.width = '100%'; });

    clearTimeout(resetTimer);
    resetTimer = setTimeout(toIdle, wait);
  }

  function toIdle() {
    viewResult.hidden = true; viewIdle.hidden = false;
    setTheme('idle');
    if (preview) preview.textContent = 'Menunggu kartu…';
    input.value = '';
    focusInput();
  }

  /* ---------- sisi samping ---------- */
  function updateSide(counter, recent) {
    if (counter) {
      document.getElementById('cntPresent').textContent = counter.present;
      document.getElementById('cntTotal').textContent = counter.total;
      document.getElementById('cntPct').textContent = counter.percent;
      document.getElementById('cntBar').style.width = counter.percent + '%';
    }
    if (recent) {
      var pal = [['#DBEAFE', '#1D4ED8'], ['#DCFCE7', '#15803D'], ['#FEF3C7', '#B45309'], ['#FCE7F3', '#BE185D'], ['#E0E7FF', '#4338CA'], ['#CFFAFE', '#0E7490']];
      document.getElementById('recent').innerHTML = recent.map(function (r, i) {
        var c = pal[i % pal.length];
        return '<div class="rec"><div class="avatar" style="width:40px;height:40px;background:' + c[0] + ';color:' + c[1] + ';font-size:14px">' + esc(r.initials) + '</div>' +
          '<div class="rec-t"><b>' + esc(r.name) + '</b><span>' + esc(r.nim) + '</span></div><div class="rec-time">' + esc(r.time) + '</div></div>';
      }).join('');
    }
  }

  function setNet(ok, text) {
    netChip.className = 'k-status ' + (ok ? 'ok' : 'err');
    netText.textContent = text;
  }

  /* ---------- kirim UID ke server ---------- */
  function submitUid(raw) {
    if (busy) return;
    var uid = (raw || '').replace(/[^0-9A-Za-z]/g, '').toUpperCase();
    input.value = '';
    if (manualInput) manualInput.value = '';
    clearTimeout(typeTimer);
    if (!sessionId) return;

    if (uid.length === 0) { render({ code: 'empty', message: 'UID tidak terbaca. Silakan tempelkan kartu kembali.' }); return; }

    busy = true;
    if (preview) preview.textContent = uid;
    var fd = new FormData();
    fd.append('uid', uid); fd.append('session_id', sessionId); fd.append('_csrf', csrf);

    var ctl = new AbortController(), to = setTimeout(function () { ctl.abort(); }, 8000);
    fetch('api/tap.php', { method: 'POST', body: fd, credentials: 'same-origin', signal: ctl.signal, headers: { 'X-CSRF-Token': csrf } })
      .then(function (r) { return r.json().then(function (j) { return j; }); })
      .then(function (res) {
        setNet(true, 'Siap menerima kartu');
        if (!res.uid && (res.code === 'unregistered' || res.code === 'inactive' || res.code === 'not_member')) res.uid = uid;
        render(res);
        updateSide(res.counter, res.recent);
      })
      .catch(function () {
        setNet(false, 'Server tidak terjangkau');
        render({ code: 'net', message: 'Presensi belum tersimpan. Status berhasil hanya muncul setelah server mengonfirmasi.', uid: uid });
      })
      .then(function () { clearTimeout(to); busy = false; focusInput(); });
  }

  if (input) {
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); submitUid(input.value); }
    });
    input.addEventListener('input', function () {
      if (preview && !busy) preview.textContent = input.value.toUpperCase() || 'Menunggu kartu…';
      // Reader yang tidak mengirim Enter: kirim otomatis setelah jeda ketik singkat
      clearTimeout(typeTimer);
      if (input.value.replace(/[^0-9A-Za-z]/g, '').length >= minLen) {
        typeTimer = setTimeout(function () { submitUid(input.value); }, 180);
      }

      if (manualForm && manualInput) {
        manualForm.addEventListener('submit', function (e) {
          e.preventDefault();
          submitUid(manualInput.value);
        });
      }
    });
  }

  /* ---------- sinkronisasi berkala (beberapa kiosk / perubahan sesi) ---------- */
  if (sessionId) {
    setInterval(function () {
      if (busy) return;
      fetch('api/feed.php?session_id=' + sessionId, { credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw 0; return r.json(); })
        .then(function (j) {
          if (j && j.ok) { setNet(true, 'Siap menerima kartu'); updateSide(j.counter, j.recent); if (j.session && j.session.status !== 'active') location.reload(); }
        })
        .catch(function () { setNet(false, 'Server tidak terjangkau'); });
    }, 8000);
  }
})();
