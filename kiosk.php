<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_role('kiosk', 'admin');

$sessions = all("SELECT s.*, c.name AS class_name FROM class_sessions s JOIN classes c ON c.id = s.class_id
                  WHERE s.status = 'active' ORDER BY s.session_date DESC, s.start_time DESC");
$sid = (int) get('s');
$cur = null;
foreach ($sessions as $s) if ((int) $s['id'] === $sid) $cur = $s;
if (!$cur && $sessions) $cur = $sessions[0];
$snap = $cur ? session_snapshot((int) $cur['id']) : null;

$app = cfg('app.name');
$icons = [
    'nfc' => icon('nfc', 64, '', 1.6), 'check' => icon('checkplain', 56, '', 2.4), 'alert' => icon('alert', 52, '', 2.2),
    'x' => icon('x', 56, '', 2.2), 'wifioff' => icon('wifioff', 52, '', 2), 'user' => icon('user', 18), 'refresh' => icon('refresh', 18),
];
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kiosk Presensi · <?= h($app) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css?v=<?= @filemtime(__DIR__ . '/assets/css/app.css') ?>">
</head>
<body class="kiosk-page"
      data-csrf="<?= h(csrf_token()) ?>"
      data-session="<?= $cur ? (int) $cur['id'] : 0 ?>"
      data-minlen="<?= (int) cfg('app.uid_min_length', 8) ?>">

<div class="kiosk th-idle" id="kiosk">
  <header class="k-top">
    <div class="logo dark"><div class="logo-mark"><?= icon('nfc', 20, '', 2) ?></div><div class="logo-text"><b><?= h($app) ?></b><span><?= h(cfg('app.campus')) ?></span></div></div>
    <div class="k-top-r">
      <div class="k-status ok" id="netChip"><i></i><span id="netText">Siap menerima kartu</span></div>
      <?php if ($user['role'] === 'admin'): ?><a class="k-link" href="dashboard.php"><?= icon('dashboard', 16) ?>Dashboard</a><?php else: ?><a class="k-link" href="logout.php"><?= icon('logout', 16) ?>Keluar</a><?php endif; ?>
      <div class="k-clock"><b id="clock">--:--</b><span id="dateText"></span></div>
    </div>
  </header>

  <div class="k-body">
    <div class="k-main" id="stage">
      <?php if (!$cur): ?>
        <div class="k-view k-nosess">
          <div class="k-badge net"><?= $icons['alert'] ?></div>
          <h2>Belum Ada Sesi Aktif</h2>
          <p class="k-sub">Presensi hanya bisa dilakukan saat sesi dimulai. Minta admin membuka sesi presensi, lalu muat ulang halaman ini.</p>
          <?php if ($user['role'] === 'admin'): ?><a class="btn btn-primary btn-lg" style="margin-top:24px" href="sessions.php">Kelola Sesi Presensi</a><?php endif; ?>
        </div>
      <?php else: ?>
        <div class="k-view" id="viewIdle">
          <div class="k-ill"><div class="k-r k-r3"></div><div class="k-r k-r2"></div><div class="k-r k-r1"></div><div class="k-ill-c"><?= $icons['nfc'] ?></div></div>
          <h2>Tempelkan KTM Anda</h2>
          <p class="k-sub">Gunakan USB RFID reader, NFC NDEF Android, atau masukkan kode kartu secara manual.</p>
          <div class="k-input"><span class="k-input-l">KODE KARTU</span><span class="k-input-v" id="uidPreview">Menunggu kartu…</span><span class="k-live"><i></i>Siap</span></div>
          <div class="k-steps"><div><b>1</b><span>Tempelkan KTM</span></div><i></i><div><b>2</b><span>UID terbaca</span></div><i></i><div><b>3</b><span>Presensi tercatat</span></div></div>
          <form class="k-manual" id="manualTap" autocomplete="off">
            <label for="manualUid">Masukkan UID / kode kartu secara manual</label>
            <div class="k-manual-row">
              <input class="fi" id="manualUid" type="text" inputmode="text" maxlength="40" placeholder="Contoh: 04A35F1C" autocapitalize="characters" spellcheck="false">
              <button class="btn btn-primary" type="submit">Kirim UID</button>
            </div>
            <button class="btn btn-outline" type="button" data-nfc-scan data-nfc-input="manualUid" data-nfc-status="kioskNfcStatus" data-nfc-submit="manualTap">Scan dengan NFC HP</button>
            <p id="kioskNfcStatus" role="status" aria-live="polite">Web NFC memerlukan Android Chrome, kartu berisi NDEF Text, dan HTTPS (kecuali localhost). Kode NDEF harus sama dengan kode yang didaftarkan.</p>
            <p>Web NFC membaca teks NDEF, bukan UID RFID mentah. Gunakan kode yang sudah terdaftar, bukan NIM.</p>
          </form>
        </div>
        <div class="k-view" id="viewResult" hidden></div>
      <?php endif; ?>
    </div>

    <aside class="k-side">
      <div class="k-card">
        <span class="k-eyebrow">SESI AKTIF</span>
        <?php if ($cur): ?>
          <h4 id="sessCourse"><?= h($cur['course']) ?></h4>
          <div class="k-meta">
            <div><?= icon('calendar', 16) ?><span>Pertemuan <?= (int) $cur['meeting_no'] ?> · <?= h(id_day($cur['session_date'])) ?>, <?= h(id_date($cur['session_date'])) ?></span></div>
            <div><?= icon('clock', 16) ?><span><?= h(hm($cur['start_time'])) ?> – <?= h(hm($cur['end_time'])) ?> WIB</span></div>
            <div><?= icon('cap', 16) ?><span><?= h($cur['class_name']) ?></span></div>
          </div>
          <?php if (count($sessions) > 1): ?>
            <form method="get"><select class="k-sessel" name="s" onchange="this.form.submit()">
              <?php foreach ($sessions as $s): ?><option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === (int) $cur['id'] ? 'selected' : '' ?>><?= h($s['class_name'] . ' · ' . $s['course']) ?></option><?php endforeach; ?>
            </select></form>
          <?php endif; ?>
        <?php else: ?>
          <h4>—</h4><div class="k-meta"><div><?= icon('clock', 16) ?><span>Menunggu sesi dimulai</span></div></div>
        <?php endif; ?>
      </div>
      <div class="k-card">
        <div class="row-between"><span class="k-eyebrow">KEHADIRAN</span><b class="k-count"><span id="cntPresent"><?= (int) ($snap['counter']['present'] ?? 0) ?></span><small> / <span id="cntTotal"><?= (int) ($snap['counter']['total'] ?? 0) ?></span></small></b></div>
        <div class="k-bar"><i id="cntBar" style="width:<?= (int) ($snap['counter']['percent'] ?? 0) ?>%"></i></div>
        <p class="k-note"><span id="cntPct"><?= (int) ($snap['counter']['percent'] ?? 0) ?></span>% mahasiswa sudah presensi</p>
      </div>
      <div class="k-card k-grow">
        <span class="k-eyebrow">PRESENSI TERAKHIR</span>
        <div class="rec-list" id="recent">
          <?php foreach (($snap['recent'] ?? []) as $r): ?>
            <div class="rec"><?= avatar($r['name'], 40) ?><div class="rec-t"><b><?= h($r['name']) ?></b><span><?= h($r['nim']) ?></span></div><div class="rec-time"><?= h($r['time']) ?></div></div>
          <?php endforeach; ?>
        </div>
      </div>
    </aside>
  </div>

  <input class="k-hidden-input" id="uid" type="text" inputmode="none" autocomplete="off" autocapitalize="off" spellcheck="false" aria-label="Input UID dari reader RFID">
</div>

<script>window.KIOSK_ICONS = <?= json_encode($icons) ?>;</script>
<script src="assets/js/web-nfc.js?v=<?= @filemtime(__DIR__ . '/assets/js/web-nfc.js') ?>"></script>
<script src="assets/js/kiosk.js?v=<?= @filemtime(__DIR__ . '/assets/js/kiosk.js') ?>"></script>
</body></html>
