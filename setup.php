<?php
/**
 * Setup TapHadir: membuat database + tabel + data contoh.
 *
 *   Terminal Laragon :  php setup.php           (pertama kali)
 *                       php setup.php --force   (reset total, hapus semua data)
 *   Browser          :  http://localhost/taphadir/setup.php?confirm=1   (hanya dari localhost)
 */
require __DIR__ . '/includes/bootstrap.php';

$cli = PHP_SAPI === 'cli';
$force = $cli ? in_array('--force', $argv ?? [], true) : (($_GET['force'] ?? '') === '1');

function out(string $m): void { echo $m . (PHP_SAPI === 'cli' ? "\n" : "<br>\n"); }

if (!$cli) {
    header('Content-Type: text/html; charset=utf-8');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Setup hanya boleh dijalankan dari komputer lokal.'); }
    if (($_GET['confirm'] ?? '') !== '1') exit('Tambahkan ?confirm=1 pada URL untuk menjalankan setup.');
    echo '<pre style="font:14px/1.6 monospace">';
}

$c = cfg('db');
$sqlFile = $c['driver'] === 'sqlite' ? ROOT . '/tests/sqlite.sql' : ROOT . '/database.sql';

try {
    if ($c['driver'] === 'mysql') {
        $root = db(false);
        $root->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    $pdo = db();
} catch (PDOException $e) {
    out('GAGAL terhubung ke database: ' . $e->getMessage());
    out('Pastikan Laragon sudah "Start All" (MySQL menyala), lalu cek config.php.');
    exit(1);
}

$tables = ['tap_log', 'attendances', 'class_sessions', 'cards', 'students', 'classes', 'users'];
$exists = false;
try { $exists = (int) val('SELECT COUNT(*) FROM users') > 0; } catch (Throwable $e) { $exists = false; }
if ($exists && !$force) {
    out('Database sudah berisi data. Jalankan dengan --force (atau &force=1) bila ingin reset total.');
    exit(0);
}

// 1) tabel
if ($c['driver'] === 'mysql') $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
else $pdo->exec('PRAGMA foreign_keys = OFF');
foreach ($tables as $t) $pdo->exec("DROP TABLE IF EXISTS $t");
if ($c['driver'] === 'mysql') $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
else $pdo->exec('PRAGMA foreign_keys = ON');

$sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($sqlFile));
foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
    if (preg_match('/^(CREATE DATABASE|USE)\b/i', $stmt)) continue;
    $pdo->exec($stmt);
}
out('✔ Tabel dibuat');

// 2) pengguna
mt_srand(7);
$now = now();
$mkUser = fn($n, $e, $p, $r) => insert('INSERT INTO users (name,email,password_hash,role,active,created_at) VALUES (?,?,?,?,1,?)',
    [$n, $e, password_hash($p, PASSWORD_DEFAULT), $r, $now]);
$admin = $mkUser('Rudi Hartono', 'admin@taphadir.test', 'admin123', 'admin');
$wali  = $mkUser('Dewi Lestari, M.Kom.', 'wali@taphadir.test', 'wali123', 'wali');
$wali2 = $mkUser('Anwar Sadikin, M.T.', 'wali2@taphadir.test', 'wali123', 'wali');
$mkUser('Kiosk Ruang Lab 1', 'kiosk@taphadir.test', 'kiosk123', 'kiosk');
out('✔ Pengguna dibuat');

// 3) kelas + mahasiswa + kartu
$c3a = insert('INSERT INTO classes (name, semester, wali_id) VALUES (?,?,?)', ['TRPL 3A', 'Semester 5', $wali]);
$c3b = insert('INSERT INTO classes (name, semester, wali_id) VALUES (?,?,?)', ['TRPL 3B', 'Semester 5', $wali2]);

$names3a = ['Ahmad Fauzi Ramadhan', 'Alya Nur Rahmawati', 'Bagas Prasetyo', 'Citra Ayu Lestari', 'Dimas Arya Pratama', 'Elsa Fitriani',
            'Farhan Maulana', 'Gina Salsabila', 'Hilman Nurzaman', 'Intan Permatasari', 'Jaka Wiratama', 'Kirana Putri Anggraeni'];
$names3b = ['Lutfi Hakim', 'Maya Sari Dewi', 'Naufal Rizky', 'Olivia Tamara', 'Putra Ramadhan', 'Qonita Azzahra'];
$uidPool = ['04A35F1C', '04B7218E', '04C19D42', '04D56AF0', '04E23B77', '04F9C41A', '04087ED3', '041A926B', '042CE835', '043D50A9',
            '044E6B12', '045F7C23', '046A8D34', '047B9E45', '048CAF56', '049DB067', '04AEC178', '04BFD289'];
$students = [];
$k = 0;
foreach ([[$c3a, $names3a, 2301001], [$c3b, $names3b, 2302001]] as [$cid, $list, $nimStart]) {
    foreach ($list as $i => $n) {
        $nim = (string) ($nimStart + $i);
        $sid = insert('INSERT INTO students (nim,name,email,class_id,active) VALUES (?,?,?,?,1)',
            [$nim, $n, strtolower(explode(' ', $n)[0]) . '.' . substr($nim, -3) . '@manahijulhuda.ac.id', $cid]);
        $students[$cid][] = ['id' => $sid, 'uid' => $uidPool[$k]];
        // satu kartu sengaja dinonaktifkan untuk demo (Farhan Maulana)
        insert('INSERT INTO cards (uid, student_id, active, registered_at) VALUES (?,?,?,?)', [$uidPool[$k], $sid, $n === 'Farhan Maulana' ? 0 : 1, $now]);
        $k++;
    }
}
out('✔ Kelas, mahasiswa, dan kartu RFID dibuat');

// 4) sesi + presensi contoh
$mkSession = function (int $cid, string $course, int $no, string $date, string $st, string $s, string $e) use ($admin) {
    return insert('INSERT INTO class_sessions (class_id, course, meeting_no, session_date, start_time, end_time, status, created_by) VALUES (?,?,?,?,?,?,?,?)',
        [$cid, $course, $no, $date, $s, $e, $st, $admin]);
};
$fill = function (int $sid, array $list, string $date, int $hadirRate) {
    foreach ($list as $stu) {
        $r = mt_rand(1, 100);
        $status = $r <= $hadirRate ? 'hadir' : ($r <= $hadirRate + 4 ? 'izin' : ($r <= $hadirRate + 7 ? 'sakit' : null));
        if ($status === null) continue;      // tidak tercatat -> dihitung alpa saat sesi selesai
        insert('INSERT INTO attendances (session_id, student_id, status, source, tapped_at) VALUES (?,?,?,?,?)',
            [$sid, $stu['id'], $status, $status === 'hadir' ? 'rfid' : 'manual', $date . ' 08:' . str_pad((string) mt_rand(0, 25), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) mt_rand(0, 59), 2, '0', STR_PAD_LEFT)]);
    }
};
for ($m = 1; $m <= 7; $m++) {
    $d = date('Y-m-d', strtotime('-' . ((8 - $m) * 7) . ' days'));
    $fill($mkSession($c3a, 'Pemrograman Web Lanjut', $m, $d, 'closed', '08:00', '10:30'), $students[$c3a], $d, 88);
}
for ($m = 1; $m <= 4; $m++) {
    $d = date('Y-m-d', strtotime('-' . ((5 - $m) * 7 + 2) . ' days'));
    $fill($mkSession($c3a, 'Basis Data', $m, $d, 'closed', '13:00', '15:30'), $students[$c3a], $d, 90);
}
for ($m = 1; $m <= 5; $m++) {
    $d = date('Y-m-d', strtotime('-' . ((6 - $m) * 7 + 1) . ' days'));
    $fill($mkSession($c3b, 'Rekayasa Perangkat Lunak', $m, $d, 'closed', '09:00', '11:30'), $students[$c3b], $d, 85);
}
// Sesi aktif hari ini (kelas 3A) + beberapa mahasiswa sudah tap
$active = $mkSession($c3a, 'Pemrograman Web Lanjut', 8, today(), 'active', '08:00', '17:00');
foreach (array_slice($students[$c3a], 0, 7) as $i => $stu) {
    if ($i === 4) continue; // satu mahasiswa belum tap
    insert('INSERT INTO attendances (session_id, student_id, status, source, tapped_at) VALUES (?,?,?,?,?)',
        [$active, $stu['id'], 'hadir', 'rfid', today() . ' 08:0' . $i . ':1' . $i]);
}
// Sesi 3B hari ini belum dimulai
$mkSession($c3b, 'Rekayasa Perangkat Lunak', 6, today(), 'draft', '09:00', '11:30');
out('✔ Sesi dan presensi contoh dibuat');

out('');
out('SELESAI. Buka  http://localhost/taphadir/  lalu masuk dengan:');
out('  Super Admin : admin@taphadir.test / admin123');
out('  Wali Kelas  : wali@taphadir.test  / wali123');
out('  Kiosk       : kiosk@taphadir.test / kiosk123');
out('');
out('UID kartu contoh untuk uji tanpa reader (ketik di halaman kiosk lalu Enter):');
out('  04A35F1C (Ahmad)  04B7218E (Alya)  04C19D42 (Bagas)  04087ED3 (kartu NONAKTIF)  04AAAAAA (tidak terdaftar)');
if (!$cli) echo '</pre>';
