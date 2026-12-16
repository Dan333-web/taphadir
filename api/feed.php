<?php
/** GET api/feed.php?session_id=ID — penyegaran angka kehadiran & presensi terbaru di kiosk. */
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('kiosk', 'admin');
$snap = session_snapshot((int) ($_GET['session_id'] ?? 0));
if (!$snap) json_out(['ok' => false, 'code' => 'no_session'], 404);
json_out(['ok' => true] + $snap);
