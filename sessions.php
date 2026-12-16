<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('admin');

if (is_post()) {
    csrf_verify();
    $act = post('action'); $id = (int) post('id');
    try {
        if ($act === 'save') {
            $cid = (int) post('class_id'); $course = post('course'); $no = (int) post('meeting_no');
            $date = post('session_date'); $st = post('start_time'); $en = post('end_time');
            if (!$cid || $course === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}/', $st) || !preg_match('/^\d{2}:\d{2}/', $en))
                throw new RuntimeException('Kelas, mata kuliah, tanggal, dan jam wajib diisi dengan benar.');
            if ($en <= $st) throw new RuntimeException('Jam selesai harus setelah jam mulai.');
            if ($no < 1) $no = 1 + (int) val('SELECT COALESCE(MAX(meeting_no), 0) FROM class_sessions WHERE class_id = ? AND course = ? AND id <> ?', [$cid, $course, $id]);
            if (one('SELECT id FROM class_sessions WHERE class_id = ? AND course = ? AND meeting_no = ? AND id <> ?', [$cid, $course, $no, $id]))
                throw new RuntimeException("Pertemuan $no untuk $course sudah ada pada kelas ini.");
            if ($id) { run('UPDATE class_sessions SET class_id=?, course=?, meeting_no=?, session_date=?, start_time=?, end_time=? WHERE id=?', [$cid, $course, $no, $date, $st, $en, $id]); flash('ok', 'Sesi diperbarui.'); }
            else { insert("INSERT INTO class_sessions (class_id, course, meeting_no, session_date, start_time, end_time, status, created_by) VALUES (?,?,?,?,?,?,'draft',?)", [$cid, $course, $no, $date, $st, $en, $u['id']]); flash('ok', "Sesi pertemuan $no dibuat. Klik Mulai saat perkuliahan dimulai."); }
        } elseif ($act === 'start') {
            $s = one('SELECT * FROM class_sessions WHERE id = ?', [$id]);
            if (!$s) throw new RuntimeException('Sesi tidak ditemukan.');
            if (one("SELECT id FROM class_sessions WHERE class_id = ? AND status = 'active' AND id <> ?", [$s['class_id'], $id])) throw new RuntimeException('Kelas ini masih punya sesi aktif lain. Tutup dulu sesi tersebut.');
            run("UPDATE class_sessions SET status = 'active' WHERE id = ?", [$id]); flash('ok', 'Sesi dimulai. Mahasiswa kini bisa tap-in di kiosk.');
        } elseif ($act === 'close') {
            run("UPDATE class_sessions SET status = 'closed' WHERE id = ?", [$id]); flash('ok', 'Sesi ditutup. Mahasiswa yang belum tercatat dihitung alpa.');
        } elseif ($act === 'delete') {
            run('DELETE FROM class_sessions WHERE id = ?', [$id]); flash('ok', 'Sesi dan data presensinya dihapus.');
        }
    } catch (RuntimeException $e) { flash('err', $e->getMessage()); }
    redirect('sessions.php?' . qs([], ['page']));
}

$cid = (int) get('class_id'); $st = get('status');
$where = ['1=1']; $par = [];
if ($cid) { $where[] = 'cs.class_id = ?'; $par[] = $cid; }
if (in_array($st, ['draft', 'active', 'closed'], true)) { $where[] = 'cs.status = ?'; $par[] = $st; }
$W = implode(' AND ', $where);
$total = (int) val("SELECT COUNT(*) FROM class_sessions cs WHERE $W", $par);
$pg = paginate($total, 10, (int) get('page', '1'));
$rows = all("SELECT cs.*, c.name AS class_name,
                    (SELECT COUNT(*) FROM students s WHERE s.class_id = cs.class_id AND s.active = 1) AS total,
                    (SELECT COUNT(*) FROM attendances a WHERE a.session_id = cs.id AND a.status = 'hadir') AS hadir
               FROM class_sessions cs JOIN classes c ON c.id = cs.class_id WHERE $W
              ORDER BY cs.session_date DESC, cs.start_time DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $par);
$classes = all('SELECT id, name FROM classes ORDER BY name');
$courses = array_column(all('SELECT DISTINCT course FROM class_sessions ORDER BY course'), 'course');

page_start('Sesi Presensi', 'Buka sesi saat perkuliahan, tutup saat selesai. Presensi hanya diterima pada sesi aktif.', 'sessions.php',
    '<button class="btn btn-primary btn-md" data-open="dlg" data-title="Buat Sesi Presensi" data-fill=\'' . h(json_encode(['session_date' => today(), 'start_time' => '08:00', 'end_time' => '10:30'])) . '\'>' . icon('plus', 18) . 'Buat Sesi</button>');
?>
<form class="toolbar" method="get">
  <select class="fi" style="width:auto;height:44px" name="class_id" onchange="this.form.submit()"><option value="">Semua kelas</option>
    <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>" <?= $cid === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?></select>
  <select class="fi" style="width:auto;height:44px" name="status" onchange="this.form.submit()"><option value="">Semua status</option>
    <option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Berlangsung</option><option value="draft" <?= $st === 'draft' ? 'selected' : '' ?>>Belum mulai</option><option value="closed" <?= $st === 'closed' ? 'selected' : '' ?>>Selesai</option></select>
</form>

<div class="card flush">
  <?php if (!$rows): ?><div class="empty"><b>Belum ada sesi</b>Klik “Buat Sesi” untuk memulai.</div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Mata kuliah</th><th>Kelas</th><th>Tanggal</th><th>Jam</th><th>Hadir</th><th>Status</th><th class="act">Aksi</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><b><?= h($r['course']) ?></b><div style="font-size:12px;color:var(--mut)">Pertemuan <?= (int) $r['meeting_no'] ?></div></td><td><?= h($r['class_name']) ?></td>
      <td><?= h(id_day($r['session_date']) . ', ' . id_date($r['session_date'])) ?></td><td><?= h(hm($r['start_time'])) ?>–<?= h(hm($r['end_time'])) ?></td>
      <td><?= (int) $r['hadir'] ?> / <?= (int) $r['total'] ?></td><td><?= sess_badge($r['status']) ?></td>
      <td><div class="row-actions">
        <?php if ($r['status'] === 'draft'): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-primary btn-sm" name="action" value="start">Mulai</button></form><?php endif; ?>
        <?php if ($r['status'] === 'active'): ?><form method="post" class="inline" data-confirm="Tutup sesi ini? Mahasiswa yang belum tap-in dihitung alpa."><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-outline btn-sm" name="action" value="close">Tutup</button></form><?php endif; ?>
        <a class="btn-icon" title="Lihat kehadiran" href="attendance.php?session_id=<?= $r['id'] ?>"><?= icon('eye', 18) ?></a>
        <button class="btn-icon" title="Ubah" data-open="dlg" data-title="Ubah Sesi" data-fill='<?= h(json_encode(['id' => $r['id'], 'class_id' => $r['class_id'], 'course' => $r['course'], 'meeting_no' => $r['meeting_no'], 'session_date' => $r['session_date'], 'start_time' => hm($r['start_time']), 'end_time' => hm($r['end_time'])])) ?>'><?= icon('edit', 18) ?></button>
        <form method="post" class="inline" data-confirm="Hapus sesi ini beserta seluruh data presensinya?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn-icon red" name="action" value="delete" title="Hapus"><?= icon('trash', 18) ?></button></form>
      </div></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?= pager_html($pg, qs([], ['page'])) ?>
  <?php endif; ?>
</div>

<?php modal_open('dlg', 'Buat Sesi Presensi'); ?>
  <div class="form-grid">
    <div class="field"><label>Kelas</label><select class="fi" name="class_id" required><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Pertemuan ke-</label><input class="fi" type="number" min="1" name="meeting_no" placeholder="Otomatis"></div>
    <div class="field span2"><label>Mata kuliah</label><input class="fi" name="course" list="courseList" required><datalist id="courseList"><?php foreach ($courses as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?></datalist></div>
    <div class="field span2"><label>Tanggal</label><input class="fi" type="date" name="session_date" required></div>
    <div class="field"><label>Jam mulai</label><input class="fi" type="time" name="start_time" required></div>
    <div class="field"><label>Jam selesai</label><input class="fi" type="time" name="end_time" required></div>
  </div>
<?php modal_close(); page_end(); ?>
