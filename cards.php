<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('admin');

if (is_post()) {
    csrf_verify();
    $act = post('action'); $id = (int) post('id');
    try {
        if ($act === 'register') {
            $uid = normalize_uid(post('uid')); $sid = (int) post('student_id');
            if (strlen($uid) < 4) throw new RuntimeException('UID belum terbaca. Tempelkan KTM pada reader (atau ketik UID) terlebih dahulu.');
            $stu = one('SELECT id, name FROM students WHERE id = ?', [$sid]);
            if (!$stu) throw new RuntimeException('Pilih mahasiswa pemilik kartu.');
            $dupe = one('SELECT s.name FROM cards c JOIN students s ON s.id = c.student_id WHERE c.uid = ?', [$uid]);
            if ($dupe) throw new RuntimeException("UID $uid sudah terdaftar atas nama {$dupe['name']}.");
            $active = post('status') === 'nonaktif' ? 0 : 1;
            if ($active) run('UPDATE cards SET active = 0 WHERE student_id = ?', [$sid]);   // kartu lama otomatis dinonaktifkan (penggantian kartu)
            insert('INSERT INTO cards (uid, student_id, active, registered_at) VALUES (?,?,?,?)', [$uid, $sid, $active, now()]);
            flash('ok', "Kartu $uid terdaftar untuk {$stu['name']}.");
        } elseif ($act === 'toggle') {
            $card = one('SELECT * FROM cards WHERE id = ?', [$id]);
            if ($card) {
                if (!(int) $card['active']) run('UPDATE cards SET active = 0 WHERE student_id = ? AND id <> ?', [$card['student_id'], $id]);
                run('UPDATE cards SET active = 1 - active WHERE id = ?', [$id]);
                flash('ok', 'Status kartu diubah.');
            }
        } elseif ($act === 'delete') {
            run('DELETE FROM cards WHERE id = ?', [$id]); flash('ok', 'Kartu dihapus.');
        }
    } catch (RuntimeException $e) { flash('err', $e->getMessage()); }
    redirect('cards.php?' . qs([], ['page']));
}

$q = get('q');
$where = '1=1'; $par = [];
if ($q !== '') { $where = '(c.uid LIKE ? OR s.name LIKE ? OR s.nim LIKE ?)'; $par = ['%' . strtoupper($q) . '%', "%$q%", "%$q%"]; }
$total = (int) val("SELECT COUNT(*) FROM cards c JOIN students s ON s.id = c.student_id WHERE $where", $par);
$pg = paginate($total, 10, (int) get('page', '1'));
$rows = all("SELECT c.*, s.name, s.nim, cl.name AS class_name FROM cards c JOIN students s ON s.id = c.student_id JOIN classes cl ON cl.id = s.class_id
              WHERE $where ORDER BY c.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $par);
$nAktif = (int) val('SELECT COUNT(*) FROM cards WHERE active = 1'); $nOff = (int) val('SELECT COUNT(*) FROM cards WHERE active = 0');
$noCard = (int) val('SELECT COUNT(*) FROM students s WHERE s.active = 1 AND NOT EXISTS (SELECT 1 FROM cards c WHERE c.student_id = s.id AND c.active = 1)');
$students = all('SELECT s.id, s.name, s.nim, c.name AS class_name FROM students s JOIN classes c ON c.id = s.class_id WHERE s.active = 1 ORDER BY c.name, s.name');
$pre = (int) get('student_id');

page_start('Kartu RFID', 'Registrasi, aktivasi, dan penonaktifan UID kartu KTM', 'cards.php');
?>
<div class="grid-2-1 wide-left">
  <div class="card flush">
    <div class="card-h pad"><div><h3>Daftar Kartu Terdaftar</h3><p><?= $nAktif ?> aktif · <?= $nOff ?> nonaktif · <?= $noCard ?> mahasiswa belum punya kartu aktif</p></div>
      <form method="get"><div class="search-wrap" style="width:240px"><?= icon('search', 18) ?><input class="fi sm" style="height:40px" name="q" value="<?= h($q) ?>" placeholder="Cari UID / nama…"></div></form></div>
    <?php if (!$rows): ?><div class="empty"><b>Belum ada kartu</b>Daftarkan kartu pertama lewat panel di samping.</div><?php else: ?>
    <div class="tbl-wrap"><table class="tbl compact"><thead><tr><th>UID</th><th>Pemilik</th><th>Terdaftar</th><th>Status</th><th class="act">Aktif</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><span class="mono strong"><?= h($r['uid']) ?></span></td>
        <td><div class="who"><?= avatar($r['name'], 36) ?><div><b><?= h($r['name']) ?></b><span><?= h($r['nim'] . ' · ' . $r['class_name']) ?></span></div></div></td>
        <td><?= h(id_date($r['registered_at'])) ?></td><td><?= $r['active'] ? badge('ok', 'Aktif') : badge('mute', 'Nonaktif') ?></td>
        <td class="act"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button name="action" value="toggle" class="switch<?= $r['active'] ? ' on' : '' ?>" style="border:0;cursor:pointer" title="Aktifkan / nonaktifkan"><i></i></button></form></td>
        <td><form method="post" class="inline" data-confirm="Hapus kartu <?= h($r['uid']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn-icon red" name="action" value="delete" title="Hapus"><?= icon('trash', 16) ?></button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?= pager_html($pg, qs([], ['page'])) ?>
    <?php endif; ?>
  </div>

  <form class="card reg" method="post" autocomplete="off">
    <?= csrf_field() ?>
    <h3>Daftarkan Kartu Baru</h3>
    <p class="muted">Pilih pemilik kartu, lalu baca kode kartu dengan USB RFID reader, NFC NDEF Android, atau masukkan kode yang sudah diketahui.</p>
    <div class="scan"><div class="scan-ring"><div class="scan-c"><?= icon('nfc', 40, '', 1.7) ?></div></div>
      <label for="uidCapture">UID / kode kartu</label>
      <input class="uid-capture" id="uidCapture" name="uid" placeholder="Baca kartu atau ketik UID/kode…" autocomplete="off" spellcheck="false" required>
      <button class="btn btn-outline" type="button" data-nfc-scan data-nfc-input="uidCapture" data-nfc-status="cardNfcStatus">Baca dengan NFC HP</button>
      <span class="hint" id="cardNfcStatus" role="status" aria-live="polite">NFC HP membaca teks NDEF yang tersimpan di kartu, bukan UID RFID mentah. Masukkan kode unik sebagai NDEF Text UTF-8.</span>
      <em><?= icon('shield', 16) ?>Gunakan kode unik, bukan NIM atau nomor cetak. USB reader membaca UID RFID; NFC HP membaca teks NDEF.</em>
      <span class="hint">NFC HP memerlukan Android Chrome, NFC aktif, dan HTTPS (kecuali localhost). Kartu harus mendukung NDEF dan berisi kode yang sama dengan nilai di kolom ini.</span></div>
    <div class="field"><label>Pemilik kartu</label>
      <select class="fi" name="student_id" required><option value="">Pilih mahasiswa…</option>
        <?php $cur = ''; foreach ($students as $s): if ($cur !== $s['class_name']) { if ($cur !== '') echo '</optgroup>'; echo '<optgroup label="' . h($s['class_name']) . '">'; $cur = $s['class_name']; } ?>
          <option value="<?= $s['id'] ?>" <?= $pre === (int) $s['id'] ? 'selected' : '' ?>><?= h($s['name'] . ' (' . $s['nim'] . ')') ?></option>
        <?php endforeach; if ($cur !== '') echo '</optgroup>'; ?></select></div>
    <div class="field"><label>Status awal</label><select class="fi" name="status"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select>
      <span class="hint">Mendaftarkan kartu aktif baru otomatis menonaktifkan kartu lama milik mahasiswa yang sama.</span></div>
    <button class="btn btn-primary btn-lg full" name="action" value="register">Simpan Kartu</button>
  </form>
</div>
<script src="assets/js/web-nfc.js?v=<?= @filemtime(__DIR__ . '/assets/js/web-nfc.js') ?>"></script>
<?php page_end(); ?>
