<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
$GLOBALS['CONFIG'] = require ROOT . '/config.php';
date_default_timezone_set($GLOBALS['CONFIG']['app']['timezone']);

function cfg(string $path, $default = null)
{
    $v = $GLOBALS['CONFIG'];
    foreach (explode('.', $path) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}

if (PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
}

require ROOT . '/includes/db.php';
require ROOT . '/includes/helpers.php';
require ROOT . '/includes/icons.php';
require ROOT . '/includes/auth.php';
require ROOT . '/includes/attendance.php';
require ROOT . '/includes/layout.php';

// Pesan galat yang ramah (mis. MySQL Laragon belum menyala / database belum dibuat)
set_exception_handler(function (Throwable $e) {
    http_response_code(500);
    $isApi = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
    $hint = '';
    if ($e instanceof PDOException) {
        $hint = 'Pastikan MySQL di Laragon sudah menyala (Start All) dan database sudah dibuat dengan menjalankan: php setup.php';
    }
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'code' => 'error', 'message' => 'Terjadi kesalahan pada server.']);
        error_log('[TapHadir] ' . $e);
        return;
    }
    echo '<!doctype html><meta charset="utf-8"><title>Terjadi kesalahan</title>'
       . '<body style="font-family:system-ui;max-width:640px;margin:12vh auto;padding:0 20px;color:#0F172A">'
       . '<h1>Terjadi kesalahan</h1><p>' . htmlspecialchars($hint ?: 'Silakan coba lagi.') . '</p>'
       . '<pre style="background:#F1F5F9;padding:14px;border-radius:10px;white-space:pre-wrap;font-size:13px">'
       . htmlspecialchars($e->getMessage()) . '</pre></body>';
});
