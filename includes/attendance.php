<?php
declare(strict_types=1);

/** Data sesi + hitungan hadir + presensi terbaru (dipakai kiosk, API tap, dan feed). */
function session_snapshot(int $sid): ?array
{
    $s = one('SELECT s.*, c.name AS class_name FROM class_sessions s JOIN classes c ON c.id = s.class_id WHERE s.id = ?', [$sid]);
    if (!$s) return null;
    $total = (int) val('SELECT COUNT(*) FROM students WHERE class_id = ? AND active = 1', [$s['class_id']]);
    $present = (int) val("SELECT COUNT(*) FROM attendances WHERE session_id = ? AND status = 'hadir'", [$sid]);
    $recent = all("SELECT a.tapped_at, st.name, st.nim
                     FROM attendances a JOIN students st ON st.id = a.student_id
                    WHERE a.session_id = ? AND a.source = 'rfid'
                    ORDER BY a.tapped_at DESC, a.id DESC LIMIT 6", [$sid]);
    return [
        'session' => [
            'id' => (int) $s['id'], 'course' => $s['course'], 'meeting' => (int) $s['meeting_no'],
            'class' => $s['class_name'], 'date' => $s['session_date'], 'start' => hm($s['start_time']), 'end' => hm($s['end_time']),
            'status' => $s['status'],
        ],
        'counter' => ['present' => $present, 'total' => $total, 'percent' => pct($present, $total)],
        'recent' => array_map(fn($r) => [
            'name' => $r['name'], 'nim' => $r['nim'], 'initials' => initials($r['name']), 'time' => substr($r['tapped_at'], 11, 5),
        ], $recent),
    ];
}

/** Daftar mahasiswa kelas + status presensi untuk satu sesi. */
function session_roster(int $sid): array
{
    $s = one('SELECT * FROM class_sessions WHERE id = ?', [$sid]);
    if (!$s) return [];
    $rows = all("SELECT st.id, st.nim, st.name, a.status, a.tapped_at, a.source, a.note
                   FROM students st
                   LEFT JOIN attendances a ON a.student_id = st.id AND a.session_id = ?
                  WHERE st.class_id = ? AND st.active = 1
                  ORDER BY st.name", [$sid, $s['class_id']]);
    foreach ($rows as &$r) {
        // Belum tap: "belum" saat sesi masih berjalan/belum mulai, otomatis "alpa" bila sesi sudah selesai.
        $r['effective'] = $r['status'] ?: ($s['status'] === 'closed' ? 'alpa' : 'belum');
    }
    return $rows;
}

/** Upsert status manual (izin/sakit/alpa/hadir) oleh admin atau wali kelas. */
function set_manual_status(int $sid, int $studentId, string $status, string $note = ''): void
{
    $exists = one('SELECT id FROM attendances WHERE session_id = ? AND student_id = ?', [$sid, $studentId]);
    if ($status === 'belum') {
        if ($exists) run('DELETE FROM attendances WHERE id = ?', [$exists['id']]);
        return;
    }
    if ($exists) {
        run('UPDATE attendances SET status = ?, source = ?, note = ? WHERE id = ?', [$status, 'manual', $note, $exists['id']]);
    } else {
        insert('INSERT INTO attendances (session_id, student_id, status, source, tapped_at, note) VALUES (?,?,?,?,?,?)',
            [$sid, $studentId, $status, 'manual', now(), $note]);
    }
}
