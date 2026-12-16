<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('admin');

if (is_post()) {
    csrf_verify();
    $act = post('action'); $id = (int) post('id');
    try {
        if ($act === 'save') {
            $name = post('name'); $sem = post('semester'); $wali = (int) post('wali_id') ?: null;
            if ($name === '') throw new RuntimeException('Nama kelas wajib diisi.');
            if ($wali && !one("SELECT id FROM users WHERE id = ? AND role = 'wali'", [$wali])) throw new RuntimeException('Wali kelas tidak valid.');
            if (one('SELECT id FROM classes WHERE name = ? AND id <> ?', [$name, $id])) throw new RuntimeException("Kelas $name sudah ada.");
            if ($id) { run('UPDATE classes SET name=?, semester=?, wali_id=? WHERE id=?', [$name, $sem, $wali, $id]); flash('ok', 'Kelas diperbarui.'); }
            else { insert('INSERT INTO classes (name, semester, wali_id) VALUES (?,?,?)', [$name, $sem, $wali]); flash('ok', 'Kelas ditambahkan.'); }
        } elseif ($act === 'delete') {
            if ((int) val('SELECT COUNT(*) FROM students WHERE class_id = ?', [$id]) > 0) throw new RuntimeException('Kelas masih memiliki mahasiswa. Pindahkan atau hapus mahasiswanya dulu.');
            run('DELETE FROM classes WHERE id = ?', [$id]); flash('ok', 'Kelas dihapus.');
        }
    } catch (RuntimeException $e) { flash('err', $e->getMessage()); }
    redirect('classes.php');
}

$rows = all('SELECT c.*, u.name AS wali_name, (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.active = 1) AS n
               FROM classes c LEFT JOIN users u ON u.id = c.wali_id ORDER BY c.name');
$walis = all("SELECT id, name FROM users WHERE role = 'wali' AND active = 1 ORDER BY name");

page_start('Kelas & Wali Kelas', 'Atur kelas dan wali kelas yang memantau presensinya', 'classes.php',
    '<button class="btn btn-primary btn-md" data-open="dlg" data-title="Tambah Kelas">' . icon('plus', 18) . 'Tambah Kelas</button>');
?>
<div class="card flush">
  <?php if (!$rows): ?><div class="empty"><b>Belum ada kelas</b>Tambahkan kelas pertama.</div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Kelas</th><th>Semester</th><th>Wali Kelas</th><th>Mahasiswa</th><th class="act">Aksi</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><b><?= h($r['name']) ?></b></td><td><?= h($r['semester'] ?: '—') ?></td>
      <td><?= $r['wali_name'] ? '<div class="who">' . avatar($r['wali_name'], 32) . '<b>' . h($r['wali_name']) . '</b></div>' : badge('warn', 'Belum ditetapkan') ?></td>
      <td><?= (int) $r['n'] ?> mahasiswa</td>
      <td><div class="row-actions">
        <button class="btn-icon" title="Ubah" data-open="dlg" data-title="Ubah Kelas" data-fill='<?= h(json_encode(['id' => $r['id'], 'name' => $r['name'], 'semester' => $r['semester'], 'wali_id' => $r['wali_id']])) ?>'><?= icon('edit', 18) ?></button>
        <form method="post" class="inline" data-confirm="Hapus kelas <?= h($r['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn-icon red" name="action" value="delete" title="Hapus"><?= icon('trash', 18) ?></button></form>
      </div></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>

<?php modal_open('dlg', 'Tambah Kelas'); ?>
  <div class="field"><label>Nama kelas</label><input class="fi" name="name" placeholder="mis. TRPL 3A" required></div>
  <div class="field"><label>Semester</label><input class="fi" name="semester" placeholder="mis. Semester 5"></div>
  <div class="field"><label>Wali kelas</label><select class="fi" name="wali_id"><option value="">— Belum ditetapkan —</option>
    <?php foreach ($walis as $w): ?><option value="<?= $w['id'] ?>"><?= h($w['name']) ?></option><?php endforeach; ?></select>
    <span class="hint">Akun wali kelas dibuat di menu Pengguna & Peran.</span></div>
<?php modal_close(); page_end(); ?>
