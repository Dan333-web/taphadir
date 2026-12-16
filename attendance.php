<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('admin', 'wali');
$ids = scoped_class_ids($u);
if (!$ids) {
    page_start('Kehadiran', 'Presensi per sesi', 'attendance.php');
    echo '<div class="card empty"><b>Belum ada kelas yang Anda ampu</b>Minta Super Admin menetapkan Anda sebagai wali kelas.</div>';
    page_end(); exit;
}
$in = in_marks($ids);

$sessions = all("SELECT cs.*, c.name AS class_name FROM class_sessions cs JOIN classes c ON c.id = cs.class_id
                  WHERE cs.class_id IN ($in) ORDER BY cs.session_date DESC, cs.start_time DESC LIMIT 80", $ids);

$sid = (int) get('session_id');
$cur = null;
foreach ($sessions as $s) if ((int) $s['id'] === $sid) $cur = $s;
if (!$cur) foreach ($sessions as $s) if ($s['status'] === 'active') { $cur = $s; break; }
if (!$cur && $sessions) $cur = $sessions[0];

// ubah status manual (izin / sakit / alpa / hadir / belum)
if (is_post() && $cur) {
    csrf_verify();
    $sidPost = (int) post('session_id');
    $s = one('SELECT * FROM class_sessions WHERE id = ?', [$sidPost]);
    $stu = one('SELECT * FROM students WHERE id = ?', [(int) post('student_id')]);
    $status = post('status');
    if ($s && $stu && can_access_class($u, (int) $s['class_id']) && (int) $stu['class_id'] === (int) $s['class_id'] && in_array($status, ['hadir', 'izin', 'sakit', 'alpa', 'belum'], true)) {
        set_manual_status((int) $s['id'], (int) $stu['id'], $status, post('note'));
        flash('ok', "Status {$stu['name']} diubah menjadi " . (STATUS_LABEL[$status] ?? $status) . '.');
    } else flash('err', 'Perubahan tidak diizinkan.');
    redirect('attendance.php?session_id=' . $sidPost . '&' . qs([], ['session_id']));
}

$roster = $cur ? session_roster((int) $cur['id']) : [];
$f = get('f');
$count = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0, 'belum' => 0];
foreach ($roster as $r) $count[$r['effective']]++;
$filtered = $f && isset($count[$f]) ? array_values(array_filter($roster, fn($r) => $r['effective'] === $f)) : $roster;

if ($cur && get('export') === 'csv') {
    $rows = [['NIM', 'Nama', 'Status', 'Waktu', 'Sumber', 'Catatan']];
    foreach ($roster as $r) $rows[] = [$r['nim'], $r['name'], STATUS_LABEL[$r['effective']], $r['tapped_at'] ?? '', $r['status'] ? ($r['source'] === 'rfid' ? 'RFID' : 'Manual') : '', $r['note'] ?? ''];
    csv_out('presensi-' . preg_replace('/\W+/', '-', $cur['class_name'] . '-' . $cur['course']) . '-p' . $cur['meeting_no'] . '.csv', $rows);
}

page_start('Kehadiran', 'Pantau presensi per sesi dan ubah status izin / sakit bila perlu', 'attendance.php',
    $cur ? '<a class="btn btn-outline btn-md" href="?' . h(qs(['export' => 'csv', 'session_id' => $cur['id']])) . '">' . icon('download', 18) . 'Excel (CSV)</a><button class="btn btn-outline btn-md" onclick="window.print()">' . icon('printer', 18) . 'Cetak</button>' : '');

if (!$cur) { echo '<div class="card empty"><b>Belum ada sesi</b>Sesi dibuat oleh Super Admin.</div>'; page_end(); exit; }
$total = count($roster);
?>
<form class="toolbar no-print" method="get">
  <select class="fi" style="width:auto;min-width:340px;max-width:100%;height:44px" name="session_id" onchange="this.form.submit()">
    <?php foreach ($sessions as $s): ?><option value="<?= $s['id'] ?>" <?= (int) $s['id'] === (int) $cur['id'] ? 'selected' : '' ?>>
      <?= h($s['class_name'] . ' · ' . $s['course'] . ' · P' . $s['meeting_no'] . ' · ' . id_date($s['session_date']) . ($s['status'] === 'active' ? ' (berlangsung)' : '')) ?></option><?php endforeach; ?>
  </select>
</form>

<div class="card sess-banner">
  <div><h3><?= h($cur['course']) ?> · Pertemuan <?= (int) $cur['meeting_no'] ?></h3>
    <p><?= h($cur['class_name']) ?> · <?= h(id_day($cur['session_date']) . ', ' . id_date($cur['session_date'], true)) ?> · <?= h(hm($cur['start_time'])) ?>–<?= h(hm($cur['end_time'])) ?> WIB</p></div>
  <div><?= sess_badge($cur['status']) ?></div>
</div>

<div class="grid4">
  <?php foreach ([['check', 'Hadir', 'hadir', 'green'], ['clock', 'Izin / Sakit', null, 'amber'], ['x', 'Alpa', 'alpa', 'red'], ['users', 'Belum presensi', 'belum', 'blue']] as [$ic, $lb, $key, $tone]):
      $n = $key ? $count[$key] : $count['izin'] + $count['sakit']; ?>
    <div class="card stat"><div class="stat-ic t-<?= $tone ?>"><?= icon($ic, 22) ?></div><div class="stat-b"><span><?= $lb ?></span><b><?= $n ?></b><em class="mut"><?= pct($n, $total) ?>% dari <?= $total ?></em></div></div>
  <?php endforeach; ?>
</div>

<div class="chips no-print" style="display:flex;gap:8px;flex-wrap:wrap">
  <?php $base = ['session_id' => $cur['id']]; ?>
  <a class="chip-link<?= !$f ? ' on' : '' ?>" href="?<?= h(http_build_query($base)) ?>">Semua <?= $total ?></a>
  <?php foreach (['hadir', 'izin', 'sakit', 'alpa', 'belum'] as $k): ?>
    <a class="chip-link<?= $f === $k ? ' on' : '' ?>" href="?<?= h(http_build_query($base + ['f' => $k])) ?>"><?= STATUS_LABEL[$k] ?> <?= $count[$k] ?></a>
  <?php endforeach; ?>
</div>

<div class="card flush">
  <div class="print-title"><?= h($cur['class_name'] . ' · ' . $cur['course'] . ' · Pertemuan ' . $cur['meeting_no'] . ' · ' . id_date($cur['session_date'], true)) ?></div>
  <?php if (!$filtered): ?><div class="empty"><b>Tidak ada data</b>Tidak ada mahasiswa dengan status ini.</div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Mahasiswa</th><th>NIM</th><th>Waktu tap-in</th><th>Sumber</th><th>Status</th><th class="no-print">Ubah status</th></tr></thead><tbody>
  <?php foreach ($filtered as $r): ?>
    <tr><td><div class="who"><?= avatar($r['name'], 36) ?><b><?= h($r['name']) ?></b></div></td><td><?= h($r['nim']) ?></td>
      <td><?= $r['tapped_at'] && $r['source'] === 'rfid' ? h(substr($r['tapped_at'], 11, 8)) : '—' ?></td>
      <td><?= $r['status'] ? ($r['source'] === 'rfid' ? badge('info', 'RFID') : badge('mute', 'Manual')) : '—' ?></td>
      <td><?= status_badge($r['effective']) ?></td>
      <td class="no-print"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="session_id" value="<?= $cur['id'] ?>"><input type="hidden" name="student_id" value="<?= $r['id'] ?>">
        <select class="status-sel" name="status" onchange="this.form.submit()">
          <?php foreach (['hadir', 'izin', 'sakit', 'alpa', 'belum'] as $k): ?><option value="<?= $k ?>" <?= $r['status'] === $k || (!$r['status'] && $k === 'belum') ? 'selected' : '' ?>><?= STATUS_LABEL[$k] ?></option><?php endforeach; ?>
        </select></form></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?php page_end(); ?>
