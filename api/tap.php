<?php
/**
 * POST api/tap.php  — dipanggil JavaScript kiosk setelah UID terbaca lengkap.
 * JavaScript hanya meneruskan UID; keputusan sah/tidaknya presensi SELALU di sini.
 *
 * Aturan (sesuai rancangan):
 *  1. UID kosong            -> 'empty'
 *  2. Tidak ada sesi aktif  -> 'no_session'
 *  3. UID tak terdaftar     -> 'unregistered'
 *  4. Kartu/mahasiswa nonaktif -> 'inactive'
 *  5. Bukan peserta kelas sesi -> 'not_member'
 *  6. Sudah tercatat di sesi yang sama -> 'duplicate'
 *  7. Selain itu simpan (waktu SERVER) -> 'success'
 */
require dirname(__DIR__) . '/includes/bootstrap.php';

if (!is_post()) json_out(['ok' => false, 'code' => 'error', 'message' => 'Metode tidak diizinkan.'], 405);
$user = require_role('kiosk', 'admin');
if (!csrf_ok()) json_out(['ok' => false, 'code' => 'auth', 'message' => 'Sesi kedaluwarsa. Muat ulang halaman kiosk.'], 419);

$uid = normalize_uid((string) ($_POST['uid'] ?? ''));
$sid = (int) ($_POST['session_id'] ?? 0);
$ip  = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

$log = function (string $result, ?int $studentId = null) use ($uid, $sid, $ip) {
    run('INSERT INTO tap_log (uid, session_id, student_id, result, ip, created_at) VALUES (?,?,?,?,?,?)',
        [$uid, $sid ?: null, $studentId, $result, $ip, now()]);
};
$reply = function (string $code, string $message, array $extra = []) use ($sid): never {
    $snap = $sid ? session_snapshot($sid) : null;
    json_out(array_merge([
        'ok' => $code === 'success', 'code' => $code, 'message' => $message,
        'counter' => $snap['counter'] ?? null, 'recent' => $snap['recent'] ?? [],
    ], $extra));
};

// 1) UID kosong / tidak terbaca
if ($uid === '' || strlen($uid) < 4) { $log('empty'); $reply('empty', 'UID tidak terbaca. Silakan tempelkan kartu kembali.'); }

// 2) sesi aktif
$session = $sid ? one("SELECT * FROM class_sessions WHERE id = ? AND status = 'active'", [$sid]) : null;
if (!$session) { $log('no_session'); $reply('no_session', 'Tidak ada sesi presensi yang aktif. Hubungi dosen atau admin.'); }

// 3) kartu terdaftar?
$card = one('SELECT c.id AS card_id, c.active AS card_active, s.id AS student_id, s.name, s.nim, s.class_id, s.active AS student_active, cl.name AS class_name
               FROM cards c JOIN students s ON s.id = c.student_id JOIN classes cl ON cl.id = s.class_id
              WHERE c.uid = ?', [$uid]);
if (!$card) { $log('unregistered'); $reply('unregistered', 'Kartu belum terdaftar. Hubungi admin atau wali kelas.', ['uid' => $uid]); }

$student = ['name' => $card['name'], 'nim' => $card['nim'], 'class' => $card['class_name'], 'initials' => initials($card['name'])];

// 4) kartu / mahasiswa dinonaktifkan
if (!(int) $card['card_active'] || !(int) $card['student_active']) {
    $log('inactive', (int) $card['student_id']);
    $reply('inactive', 'Kartu dinonaktifkan. Presensi ditolak. Hubungi admin atau wali kelas.', ['uid' => $uid, 'student' => $student]);
}

// 5) peserta kelas sesi ini?
if ((int) $card['class_id'] !== (int) $session['class_id']) {
    $log('not_member', (int) $card['student_id']);
    $reply('not_member', 'Anda bukan peserta sesi ini. Presensi ditolak.', ['uid' => $uid, 'student' => $student]);
}

// 6) duplikasi
$dup = one('SELECT tapped_at FROM attendances WHERE session_id = ? AND student_id = ?', [$session['id'], $card['student_id']]);
if ($dup) {
    $log('duplicate', (int) $card['student_id']);
    $reply('duplicate', 'Presensi Anda sudah tercatat pada sesi ini.', ['student' => $student, 'first_time' => substr($dup['tapped_at'], 11, 8)]);
}

// 7) simpan (UNIQUE session_id+student_id menjaga dari tap ganda yang berbarengan)
$ts = now();
try {
    insert('INSERT INTO attendances (session_id, student_id, card_id, status, source, tapped_at) VALUES (?,?,?,?,?,?)',
        [$session['id'], $card['student_id'], $card['card_id'], 'hadir', 'rfid', $ts]);
} catch (PDOException $e) {
    if (in_array($e->getCode(), ['23000', 23000, '23505'], true) || str_contains($e->getMessage(), 'UNIQUE') || str_contains($e->getMessage(), 'Duplicate')) {
        $log('duplicate', (int) $card['student_id']);
        $reply('duplicate', 'Presensi Anda sudah tercatat pada sesi ini.', ['student' => $student, 'first_time' => substr($ts, 11, 8)]);
    }
    throw $e;
}
$log('success', (int) $card['student_id']);
$reply('success', 'Terima kasih, kehadiran Anda sudah tercatat.', [
    'student' => $student, 'time' => substr($ts, 11, 8),
    'session' => ['meeting' => (int) $session['meeting_no'], 'course' => $session['course']],
]);
