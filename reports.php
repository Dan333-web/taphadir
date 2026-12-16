<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('admin', 'wali');
$classes = scoped_classes($u);
if (!$classes) {
    page_start('Laporan Rekap', 'Rekap kehadiran per kelas dan pertemuan', 'reports.php');
    echo '<div class="card empty"><b>Belum ada kelas yang Anda ampu</b></div>'; page_end(); exit;
}

$cid = (int) get('class_id');
$class = null;
foreach ($classes as $c) if ((int) $c['id'] === $cid) $class = $c;
$class = $class ?: $classes[0];
$cid = (int) $class['id'];

$courses = array_column(all('SELECT DISTINCT course FROM class_sessions WHERE class_id = ? ORDER BY course', [$cid]), 'course');
$course = get('course');
if (!in_array($course, $courses, true)) $course = $courses[0] ?? '';

$sessions = $course ? all('SELECT * FROM class_sessions WHERE class_id = ? AND course = ? ORDER BY meeting_no, session_date', [$cid, $course]) : [];
$students = all('SELECT id, nim, name FROM students WHERE class_id = ? AND active = 1 ORDER BY name', [$cid]);

$map = [];
if ($sessions) {
    $sids = array_column($sessions, 'id');
    foreach (all('SELECT session_id, student_id, status FROM attendances WHERE session_id IN (' . in_marks($sids) . ')', $sids) as $a) $map[$a['session_id']][$a['student_id']] = $a['status'];
}

// huruf sel: H/I/S/A; belum tercatat di sesi selesai = A; sesi belum selesai = kosong
$letter = ['hadir' => 'H', 'izin' => 'I', 'sakit' => 'S', 'alpa' => 'A'];
$matrix = []; $totals = ['H' => 0, 'I' => 0, 'S' => 0, 'A' => 0];
foreach ($students as $st) {
    $row = ['st' => $st, 'cells' => [], 'h' => 0, 'held' => 0];
    foreach ($sessions as $s) {
        $stt = $map[$s['id']][$st['id']] ?? null;
        if ($stt === null && $s['status'] === 'closed') $stt = 'alpa';
        if ($s['status'] === 'closed' || $stt !== null) {
            $l = $letter[$stt]; $row['held']++; $totals[$l]++;
            if ($stt === 'hadir') $row['h']++;
            $row['cells'][] = $l;
        } else $row['cells'][] = null;
    }
    $row['pct'] = pct($row['h'], $row['held']);
    $matrix[] = $row;
}
$grandHeld = array_sum($totals);
$avg = pct($totals['H'], $grandHeld);

if (get('export') === 'csv' && $sessions) {
    $head = ['NIM', 'Nama']; foreach ($sessions as $s) $head[] = 'P' . $s['meeting_no']; $head[] = 'Hadir'; $head[] = 'Persen';
    $rows = [["Rekap Presensi {$class['name']} - $course"], $head];
    foreach ($matrix as $m) $rows[] = array_merge([$m['st']['nim'], $m['st']['name']], array_map(fn($c) => $c ?? '', $m['cells']), [$m['h'] . '/' . $m['held'], $m['pct'] . '%']);
    csv_out('rekap-' . preg_replace('/\W+/', '-', $class['name'] . '-' . $course) . '.csv', $rows);
}

page_start('Laporan Rekap', 'Rekap kehadiran per kelas, mata kuliah, dan pertemuan', 'reports.php',
    $sessions ? '<a class="btn btn-outline btn-md" href="?' . h(qs(['export' => 'csv', 'class_id' => $cid, 'course' => $course])) . '">' . icon('download', 18) . 'Excel (CSV)</a><button class="btn btn-primary btn-md" onclick="window.print()">' . icon('printer', 18) . 'Cetak / PDF</button>' : '');
?>
<form class="toolbar no-print" method="get">
  <select class="fi" style="width:auto;height:44px" name="class_id" onchange="this.form.submit()"><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>" <?= $cid === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?></select>
  <select class="fi" style="width:auto;height:44px" name="course" onchange="this.form.submit()"><?php foreach ($courses as $c): ?><option <?= $course === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select>
</form>

<?php if (!$sessions): ?><div class="card empty"><b>Belum ada sesi untuk kelas ini</b></div><?php else: ?>
<div class="grid4">
  <div class="card stat"><div class="stat-ic t-violet"><?= icon('trend', 22) ?></div><div class="stat-b"><span>Rata-rata kehadiran</span><b><?= $avg ?>%</b><em class="mut"><?= count($sessions) ?> pertemuan</em></div></div>
  <?php foreach ([['H', 'Hadir', 'check', 'green'], ['I', 'Izin / Sakit', 'clock', 'amber'], ['A', 'Alpa', 'x', 'red']] as [$k, $lb, $ic, $tone]): $n = $k === 'I' ? $totals['I'] + $totals['S'] : $totals[$k]; ?>
    <div class="card stat"><div class="stat-ic t-<?= $tone ?>"><?= icon($ic, 22) ?></div><div class="stat-b"><span><?= $lb ?></span><b><?= $n ?></b><em class="mut">total kejadian</em></div></div>
  <?php endforeach; ?>
</div>

<div class="card flush">
  <div class="card-h pad"><div><h3>Rekap Presensi per Pertemuan</h3><p><?= h($class['name'] . ' · ' . $course) ?> · Wali kelas: <?= h(val('SELECT name FROM users WHERE id = ?', [$class['wali_id'] ?? 0]) ?: '—') ?></p></div>
    <div class="legend-row"><span><i class="cell h">H</i>Hadir</span><span><i class="cell i">I</i>Izin</span><span><i class="cell s">S</i>Sakit</span><span><i class="cell a">A</i>Alpa</span></div></div>
  <div class="tbl-wrap"><table class="tbl mat"><thead><tr><th style="width:260px">Mahasiswa</th><th style="width:100px">NIM</th>
    <?php foreach ($sessions as $s): ?><th class="c" title="<?= h(id_date($s['session_date'])) ?>"><?= (int) $s['meeting_no'] ?></th><?php endforeach; ?><th class="c" style="width:70px">%</th></tr></thead><tbody>
  <?php foreach ($matrix as $m): ?>
    <tr><td><div class="who tight"><?= avatar($m['st']['name'], 32) ?><b><?= h($m['st']['name']) ?></b></div></td><td><?= h($m['st']['nim']) ?></td>
      <?php foreach ($m['cells'] as $c): ?><td class="c"><i class="cell <?= $c ? strtolower($c) : 'n' ?>"><?= $c ?? '·' ?></i></td><?php endforeach; ?>
      <td class="c"><b><?= $m['pct'] ?>%</b></td></tr>
  <?php endforeach; ?></tbody></table></div>
</div>
<?php endif; page_end(); ?>
