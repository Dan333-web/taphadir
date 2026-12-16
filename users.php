<?php
require __DIR__ . '/includes/bootstrap.php';
$me = require_role('admin');

if (is_post()) {
    csrf_verify();
    $act = post('action'); $id = (int) post('id');
    try {
        if ($act === 'save') {
            $name = post('name'); $email = strtolower(post('email')); $role = post('role'); $pass = (string) ($_POST['password'] ?? ''); $active = isset($_POST['active']) ? 1 : 0;
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Nama dan email yang valid wajib diisi.');
            if (!isset(ROLE_LABEL[$role])) throw new RuntimeException('Peran tidak valid.');
            if (one('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $id])) throw new RuntimeException('Email sudah dipakai pengguna lain.');
            if (!$id && strlen($pass) < 6) throw new RuntimeException('Kata sandi minimal 6 karakter.');
            if ($pass !== '' && strlen($pass) < 6) throw new RuntimeException('Kata sandi minimal 6 karakter.');
            if ($id === (int) $me['id'] && ($role !== 'admin' || !$active)) throw new RuntimeException('Anda tidak dapat menurunkan peran atau menonaktifkan akun sendiri.');
            if ($id) {
                run('UPDATE users SET name=?, email=?, role=?, active=? WHERE id=?', [$name, $email, $role, $active, $id]);
                if ($pass !== '') run('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
                flash('ok', 'Pengguna diperbarui.');
            } else {
                insert('INSERT INTO users (name,email,password_hash,role,active,created_at) VALUES (?,?,?,?,?,?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role, $active, now()]);
                flash('ok', 'Pengguna ditambahkan.');
            }
        } elseif ($act === 'delete') {
            if ($id === (int) $me['id']) throw new RuntimeException('Anda tidak dapat menghapus akun sendiri.');
            run('DELETE FROM users WHERE id = ?', [$id]); flash('ok', 'Pengguna dihapus.');
        }
    } catch (RuntimeException $e) { flash('err', $e->getMessage()); }
    redirect('users.php');
}

$rows = all('SELECT * FROM users ORDER BY role, name');
$kelasWali = [];
foreach (all('SELECT wali_id, name FROM classes WHERE wali_id IS NOT NULL ORDER BY name') as $c) $kelasWali[(int) $c['wali_id']][] = $c['name'];
$roleKind = ['admin' => 'info', 'wali' => 'ok', 'kiosk' => 'warn'];

page_start('Pengguna & Peran', 'Kelola akun dan hak akses (Super Admin, Wali Kelas, Kiosk Absensi)', 'users.php',
    '<button class="btn btn-primary btn-md" data-open="dlg" data-title="Tambah Pengguna" data-fill=\'{"active":1,"role":"wali"}\'>' . icon('plus', 18) . 'Tambah Pengguna</button>');
?>
<div class="grid4">
  <?php foreach ([['admin', 'shield', 'blue', 'Kelola semua data master'], ['wali', 'cap', 'green', 'Memantau kelas yang diampu'], ['kiosk', 'monitor', 'amber', 'Hanya halaman presensi']] as [$r, $ic, $tone, $desc]): ?>
    <div class="card stat"><div class="stat-ic t-<?= $tone ?>"><?= icon($ic, 22) ?></div><div class="stat-b"><span><?= h(ROLE_LABEL[$r]) ?></span><b><?= count(array_filter($rows, fn($x) => $x['role'] === $r)) ?></b><em class="mut"><?= h($desc) ?></em></div></div>
  <?php endforeach; ?>
</div>

<div class="card flush">
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Pengguna</th><th>Peran</th><th>Kelas diampu</th><th>Status</th><th class="act">Aksi</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><div class="who"><?= avatar($r['name'], 40) ?><div><b><?= h($r['name']) ?><?= (int) $r['id'] === (int) $me['id'] ? ' (Anda)' : '' ?></b><span><?= h($r['email']) ?></span></div></div></td>
      <td><?= badge($roleKind[$r['role']], ROLE_LABEL[$r['role']]) ?></td>
      <td><?= $r['role'] === 'wali' ? h(implode(', ', $kelasWali[(int) $r['id']] ?? []) ?: '—') : '—' ?></td>
      <td><?= $r['active'] ? badge('ok', 'Aktif') : badge('mute', 'Nonaktif') ?></td>
      <td><div class="row-actions">
        <button class="btn-icon" title="Ubah" data-open="dlg" data-title="Ubah Pengguna" data-fill='<?= h(json_encode(['id' => $r['id'], 'name' => $r['name'], 'email' => $r['email'], 'role' => $r['role'], 'active' => $r['active']])) ?>'><?= icon('edit', 18) ?></button>
        <?php if ((int) $r['id'] !== (int) $me['id']): ?>
        <form method="post" class="inline" data-confirm="Hapus pengguna <?= h($r['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn-icon red" name="action" value="delete" title="Hapus"><?= icon('trash', 18) ?></button></form>
        <?php endif; ?>
      </div></td></tr>
  <?php endforeach; ?></tbody></table></div>
</div>

<?php modal_open('dlg', 'Tambah Pengguna'); ?>
  <div class="form-grid">
    <div class="field span2"><label>Nama lengkap</label><input class="fi" name="name" required></div>
    <div class="field span2"><label>Email</label><input class="fi" type="email" name="email" required></div>
    <div class="field"><label>Peran</label><select class="fi" name="role"><?php foreach (ROLE_LABEL as $k => $lb): ?><option value="<?= $k ?>"><?= h($lb) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Kata sandi</label><input class="fi" type="password" name="password" minlength="6" placeholder="Kosongkan bila tidak diubah" autocomplete="new-password"></div>
    <label class="check span2" style="cursor:pointer"><input type="checkbox" name="active" value="1" checked> <span>Akun aktif</span></label>
  </div>
<?php modal_close(); page_end(); ?>
