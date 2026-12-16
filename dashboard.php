<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('admin', 'wali');
$isAdmin = $u['role'] === 'admin';
$ids = scoped_class_ids($u);

if (!$ids) {
    page_start('Dashboard', 'Ringkasan presensi', 'dashboard');
    echo '<div class="card empty"><b>Belum ada kelas yang Anda ampu</b>Minta Super Admin menetapkan Anda sebagai wali kelas.</div>';
    page_end(); exit;
}
$in = in_marks($ids);
$today = today();

// ukuran kelas (mahasiswa aktif)
$sizes = [];
foreach (all("SELECT class_id, COUNT(*) n FROM students WHERE active = 1 AND class_id IN ($in) GROUP BY class_id", $ids) as $r) $sizes[(int) $r['class_id']] = (int) $r['n'];

$totalStudents = array_sum($sizes);
$cardsActive = (int) val("SELECT COUNT(*) FROM cards c JOIN students s ON s.id = c.student_id WHERE c.active = 1 AND s.active = 1 AND s.class_id IN ($in)", $ids);

$todaySessions = all("SELECT * FROM class_sessions WHERE session_date = ? AND class_id IN ($in)", array_merge([$today], $ids));
$expectedToday = 0;
foreach ($todaySessions as $s) $expectedToday += $sizes[(int) $s['class_id']] ?? 0;
$presentToday = (int) val("SELECT COUNT(*) FROM attendances a JOIN class_sessions cs ON cs.id = a.session_id
                            WHERE cs.session_date = ? AND a.status = 'hadir' AND cs.class_id IN ($in)", array_merge([$today], $ids));
$izinSakit = (int) val("SELECT COUNT(*) FROM attendances a JOIN class_sessions cs ON cs.id = a.session_id
                         WHERE cs.session_date = ? AND a.status IN ('izin','sakit') AND cs.class_id IN ($in)", array_merge([$today], $ids));
$activeCount = 0; foreach ($todaySessions as $s) if ($s['status'] === 'active') $activeCount++;
$belum = max(0, $expectedToday - $presentToday - $izinSakit);

// tren 7 hari terakhir
$from = date('Y-m-d', strtotime('-6 days'));
$sessByDate = []; $expByDate = [];
foreach (all("SELECT session_date, class_id FROM class_sessions WHERE session_date BETWEEN ? AND ? AND class_id IN ($in)", array_merge([$from, $today], $ids)) as $r) {
    $expByDate[$r['session_date']] = ($expByDate[$r['session_date']] ?? 0) + ($sizes[(int) $r['class_id']] ?? 0);
}
$presByDate = [];
foreach (all("SELECT cs.session_date d, COUNT(*) c FROM attendances a JOIN class_sessions cs ON cs.id = a.session_id
               WHERE a.status = 'hadir' AND cs.session_date BETWEEN ? AND ? AND cs.class_id IN ($in) GROUP BY cs.session_date", array_merge([$from, $today], $ids)) as $r) {
    $presByDate[$r['d']] = (int) $r['c'];
}
$trend = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $e = $expByDate[$d] ?? 0;
    $trend[] = ['d' => $d, 'label' => substr(id_day($d), 0, 3), 'pct' => $e ? pct($presByDate[$d] ?? 0, $e) : null];
}

// aktivitas tap terbaru
if ($isAdmin) {
    $taps = all('SELECT l.*, st.name, st.nim, cl.name AS class_name FROM tap_log l
                   LEFT JOIN students st ON st.id = l.student_id LEFT JOIN classes cl ON cl.id = st.class_id ORDER BY l.id DESC LIMIT 7');
} else {
    $taps = all("SELECT l.*, st.name, st.nim, cl.name AS class_name FROM tap_log l
                   JOIN class_sessions cs ON cs.id = l.session_id
                   LEFT JOIN students st ON st.id = l.student_id LEFT JOIN classes cl ON cl.id = st.class_id
                  WHERE cs.class_id IN ($in) ORDER BY l.id DESC LIMIT 7", $ids);
}
$tapBadge = [
    'success' => ['ok', 'Hadir'], 'duplicate' => ['warn', 'Duplikat'], 'unregistered' => ['err', 'Kartu tak dikenal'],
    'inactive' => ['err', 'Kartu nonaktif'], 'not_member' => ['err', 'Bukan peserta'], 'empty' => ['warn', 'UID kosong'], 'no_session' => ['mute', 'Tanpa sesi'],
];

// sesi berlangsung / hari ini
$live = all("SELECT cs.*, c.name AS class_name FROM class_sessions cs JOIN classes c ON c.id = cs.class_id
              WHERE cs.class_id IN ($in) AND (cs.status = 'active' OR cs.session_date = ?) ORDER BY (cs.status = 'active') DESC, cs.start_time", array_merge($ids, [$today]));

$stat = fn($ic, $label, $val, $note, $tone) =>
    '<div class="card stat"><div class="stat-ic t-' . $tone . '">' . icon($ic, 22) . '</div><div class="stat-b"><span>' . h($label) . '</span><b>' . h($val) . '</b><em class="mut">' . h($note) . '</em></div></div>';

page_start($isAdmin ? 'Dashboard' : 'Dashboard Kelas', ($isAdmin ? 'Ringkasan presensi seluruh kelas' : 'Kelas Anda') . ' · ' . id_day($today) . ', ' . id_date($today, true),
    'dashboard', $isAdmin ? '<a class="btn btn-outline btn-md" href="reports.php">' . icon('file', 18) . 'Laporan</a>' : '');
?>
<div class="grid4">
<?php if ($isAdmin): ?>
  <?= $stat('users', 'Total Mahasiswa', number_format($totalStudents, 0, ',', '.'), 'Mahasiswa aktif', 'blue') ?>
  <?= $stat('card', 'Kartu RFID Aktif', number_format($cardsActive, 0, ',', '.'), pct($cardsActive, $totalStudents) . '% mahasiswa punya kartu', 'green') ?>
  <?= $stat('calendar', 'Sesi Hari Ini', (string) count($todaySessions), $activeCount . ' berlangsung', 'amber') ?>
  <?= $stat('trend', 'Kehadiran Hari Ini', $expectedToday ? pct($presentToday, $expectedToday) . '%' : '—', $presentToday . ' dari ' . $expectedToday . ' mahasiswa', 'violet') ?>
<?php else: ?>
  <?= $stat('users', 'Mahasiswa Kelas', (string) $totalStudents, implode(', ', array_column(scoped_classes($u), 'name')), 'blue') ?>
  <?= $stat('check', 'Hadir Hari Ini', (string) $presentToday, $expectedToday ? pct($presentToday, $expectedToday) . '% dari ' . $expectedToday : 'Belum ada sesi hari ini', 'green') ?>
  <?= $stat('clock', 'Izin / Sakit', (string) $izinSakit, 'Dengan keterangan', 'amber') ?>
  <?= $stat('x', 'Belum Presensi', (string) $belum, 'Alpa jika sesi berakhir', 'red') ?>
<?php endif; ?>
</div>

<div class="grid-2-1">
  <div class="card">
    <div class="card-h"><div><h3>Tren Kehadiran 7 Hari</h3><p>Persentase hadir dari mahasiswa yang dijadwalkan</p></div></div>
    <div class="bars" style="height:260px">
      <?php foreach ($trend as $t): $last = $t['d'] === $today; ?>
        <div class="bar-col"><span class="bar-v"><?= $t['pct'] === null ? '—' : $t['pct'] . '%' ?></span>
          <div class="bar-track"><div class="bar-fill<?= $last ? ' hi' : '' ?>" style="height:<?= (int) (($t['pct'] ?? 0) * 1.9) ?>px"></div></div>
          <span class="bar-l"><?= h($t['label']) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card">
    <div class="card-h"><div><h3>Aktivitas Tap Terbaru</h3><p>Dari semua kiosk</p></div><span class="live"><i></i>Live</span></div>
    <div class="rec-list" id="liveList">
      <?php if (!$taps): ?><div class="empty" style="padding:24px 0">Belum ada aktivitas tap.</div><?php endif; ?>
      <?php foreach ($taps as $i => $t): [$k, $txt] = $tapBadge[$t['result']] ?? ['mute', $t['result']]; ?>
        <div class="rec"><?= $t['name'] ? avatar($t['name'], 40) : '<div class="avatar" style="width:40px;height:40px;background:#F1F5F9;color:#64748B">' . icon('card', 18) . '</div>' ?>
          <div class="rec-t"><b><?= h($t['name'] ?: 'UID ' . $t['uid']) ?></b><span><?= h(($t['class_name'] ?: '—') . ' · ' . substr($t['created_at'], 11, 5)) ?></span></div><?= badge($k, $txt) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="card flush">
  <div class="card-h pad"><div><h3>Sesi Hari Ini</h3><p>Pantau jumlah kehadiran per sesi</p></div><?php if ($isAdmin): ?><a class="btn btn-outline btn-sm" href="sessions.php">Kelola sesi</a><?php endif; ?></div>
  <?php if (!$live): ?><div class="empty">Tidak ada sesi hari ini.</div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Mata kuliah</th><th>Kelas</th><th>Jam</th><th>Hadir</th><th>Persentase</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($live as $s):
        $tot = $sizes[(int) $s['class_id']] ?? 0;
        $hd = (int) val("SELECT COUNT(*) FROM attendances WHERE session_id = ? AND status = 'hadir'", [$s['id']]);
        $p = pct($hd, $tot); ?>
      <tr><td><b><?= h($s['course']) ?></b><div class="muted-s" style="font-size:12px;color:var(--mut)">Pertemuan <?= (int) $s['meeting_no'] ?></div></td><td><?= h($s['class_name']) ?></td>
        <td><?= h(hm($s['start_time'])) ?>–<?= h(hm($s['end_time'])) ?></td><td><?= $hd ?> / <?= $tot ?></td>
        <td><div class="pbar"><i style="width:<?= $p ?>%"></i></div><span class="pct"><?= $p ?>%</span></td><td><?= sess_badge($s['status']) ?></td>
        <td class="act"><a class="row-link" href="attendance.php?session_id=<?= (int) $s['id'] ?>">Lihat</a></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</div>
<?php page_end(); ?>
