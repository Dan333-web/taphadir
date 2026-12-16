<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('admin');

if (is_post()) {
    csrf_verify();
    $act = post('action');
    $id = (int) post('id');
    try {
        if ($act === 'save') {
            $nim = post('nim'); $name = post('name'); $email = strtolower(post('email')); $cid = (int) post('class_id'); $active = isset($_POST['active']) ? 1 : 0;
            if ($nim === '' || $name === '' || !$cid) throw new RuntimeException('NIM, nama, dan kelas wajib diisi.');
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Format email tidak valid.');
            if (!one('SELECT id FROM classes WHERE id = ?', [$cid])) throw new RuntimeException('Kelas tidak ditemukan.');
            if (one('SELECT id FROM students WHERE nim = ? AND id <> ?', [$nim, $id])) throw new RuntimeException("NIM $nim sudah dipakai mahasiswa lain.");
            if ($id) { run('UPDATE students SET nim=?, name=?, email=?, class_id=?, active=? WHERE id=?', [$nim, $name, $email, $cid, $active, $id]); flash('ok', 'Data mahasiswa diperbarui.'); }
            else { insert('INSERT INTO students (nim,name,email,class_id,active) VALUES (?,?,?,?,?)', [$nim, $name, $email, $cid, $active]); flash('ok', 'Mahasiswa ditambahkan.'); }
        } elseif ($act === 'toggle') {
            run('UPDATE students SET active = 1 - active WHERE id = ?', [$id]); flash('ok', 'Status mahasiswa diubah.');
        } elseif ($act === 'delete') {
            run('DELETE FROM students WHERE id = ?', [$id]); flash('ok', 'Mahasiswa beserta kartu dan riwayat presensinya dihapus.');
        }
    } catch (RuntimeException $e) { flash('err', $e->getMessage()); }
    redirect('students.php?' . qs([], ['page']));
}

$q = get('q'); $cid = (int) get('class_id'); $st = get('status');
$where = ['1=1']; $par = [];
if ($q !== '') { $where[] = '(s.name LIKE ? OR s.nim LIKE ?)'; $par[] = "%$q%"; $par[] = "%$q%"; }
if ($cid) { $where[] = 's.class_id = ?'; $par[] = $cid; }
if ($st === 'aktif') $where[] = 's.active = 1'; elseif ($st === 'nonaktif') $where[] = 's.active = 0';
$W = implode(' AND ', $where);

$total = (int) val("SELECT COUNT(*) FROM students s WHERE $W", $par);
$pg = paginate($total, 10, (int) get('page', '1'));
$rows = all("SELECT s.*, c.name AS class_name,
                    (SELECT uid FROM cards k WHERE k.student_id = s.id AND k.active = 1 ORDER BY k.id DESC LIMIT 1) AS uid
               FROM students s JOIN classes c ON c.id = s.class_id WHERE $W ORDER BY c.name, s.name LIMIT {$pg['per']} OFFSET {$pg['offset']}", $par);
$classes = all('SELECT id, name FROM classes ORDER BY name');

page_start('Data Mahasiswa', 'Kelola data master mahasiswa dan keterkaitannya dengan kartu RFID', 'students.php');
?>
<form class="toolbar" method="get">
  <div class="search-wrap"><?= icon('search', 18) ?><input class="fi" name="q" value="<?= h($q) ?>" placeholder="Cari nama atau NIM…"></div>
  <select class="fi" style="width:auto;height:44px" name="class_id" onchange="this.form.submit()"><option value="">Semua kelas</option>
    <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>" <?= $cid === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?></select>
  <select class="fi" style="width:auto;height:44px" name="status" onchange="this.form.submit()"><option value="">Semua status</option>
    <option value="aktif" <?= $st === 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= $st === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option></select>
  <div class="grow"></div>
  <button type="button" class="btn btn-primary btn-md" data-open="dlg" data-title="Tambah Mahasiswa" data-fill='{"active":1}'><?= icon('plus', 18) ?>Tambah Mahasiswa</button>
</form>

<div class="card flush">
  <?php if (!$rows): ?><div class="empty"><b>Tidak ada data</b>Coba ubah kata kunci atau filter.</div><?php else: ?>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Mahasiswa</th><th>NIM</th><th>Kelas</th><th>UID Kartu</th><th>Status</th><th class="act">Aksi</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><div class="who"><?= avatar($r['name'], 40) ?><div><b><?= h($r['name']) ?></b><span><?= h($r['email'] ?: '—') ?></span></div></div></td>
      <td><?= h($r['nim']) ?></td><td><?= h($r['class_name']) ?></td>
      <td><?= $r['uid'] ? '<span class="mono">' . h($r['uid']) . '</span>' : '<a class="row-link" href="cards.php?student_id=' . (int) $r['id'] . '">Daftarkan kartu</a>' ?></td>
      <td><?= $r['active'] ? badge('ok', 'Aktif') : badge('mute', 'Nonaktif') ?></td>
      <td><div class="row-actions">
        <button class="btn-icon" title="Ubah" data-open="dlg" data-title="Ubah Mahasiswa" data-fill='<?= h(json_encode(['id' => $r['id'], 'nim' => $r['nim'], 'name' => $r['name'], 'email' => $r['email'], 'class_id' => $r['class_id'], 'active' => $r['active']])) ?>'><?= icon('edit', 18) ?></button>
        <form method="post" class="inline" data-confirm="Hapus <?= h($r['name']) ?>? Kartu dan riwayat presensinya ikut terhapus. Gunakan Nonaktif bila hanya ingin menutup akses."><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn-icon red" name="action" value="delete" title="Hapus"><?= icon('trash', 18) ?></button></form>
      </div></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?= pager_html($pg, qs([], ['page'])) ?>
  <?php endif; ?>
</div>

<?php modal_open('dlg', 'Tambah Mahasiswa'); ?>
  <div class="form-grid">
    <div class="field"><label>NIM</label><input class="fi" name="nim" required></div>
    <div class="field"><label>Kelas</label><select class="fi" name="class_id" required><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field span2"><label>Nama lengkap</label><input class="fi" name="name" required></div>
    <div class="field span2"><label>Email (opsional)</label><input class="fi" type="email" name="email"></div>
    <label class="check span2" style="cursor:pointer"><input type="checkbox" name="active" value="1" checked> <span>Mahasiswa aktif</span></label>
  </div>
<?php modal_close(); page_end(); ?>
