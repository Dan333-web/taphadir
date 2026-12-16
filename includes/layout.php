<?php
declare(strict_types=1);

function nav_items(string $role): array
{
    $all = [
        ['dashboard.php', 'Dashboard',          'dashboard', ['admin', 'wali']],
        ['students.php',  'Data Mahasiswa',     'users',     ['admin']],
        ['classes.php',   'Kelas & Wali Kelas', 'cap',       ['admin']],
        ['cards.php',     'Kartu RFID',         'card',      ['admin']],
        ['sessions.php',  'Sesi Presensi',      'calendar',  ['admin']],
        ['attendance.php', 'Kehadiran',         'check',     ['admin', 'wali']],
        ['reports.php',   'Laporan Rekap',      'file',      ['admin', 'wali']],
        ['users.php',     'Pengguna & Peran',   'shield',    ['admin']],
        ['kiosk.php',     'Buka Mode Kiosk',    'monitor',   ['admin']],
    ];
    return array_values(array_filter($all, fn($i) => in_array($role, $i[3], true)));
}

/** Kepala halaman aplikasi (sidebar + topbar). $actions = HTML tombol di kanan atas. */
function page_start(string $title, string $sub, string $active, string $actions = ''): void
{
    $u = current_user();
    $cur = basename($_SERVER['SCRIPT_NAME'] ?? '');
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . h($title) . ' · ' . h(cfg('app.name')) . '</title>'
       . '<link rel="preconnect" href="https://fonts.googleapis.com">'
       . '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">'
       . '<link rel="stylesheet" href="assets/css/app.css?v=' . @filemtime(ROOT . '/assets/css/app.css') . '">'
       . '</head><body data-csrf="' . h(csrf_token()) . '"><div class="app">';

    // sidebar
    echo '<aside class="sidebar" id="sidebar"><div class="sb-top"><div class="logo dark"><div class="logo-mark">' . icon('nfc', 20, '', 2)
       . '</div><div class="logo-text"><b>' . h(cfg('app.name')) . '</b><span>Presensi KTM RFID</span></div></div></div>'
       . '<div class="sb-label">MENU UTAMA</div><nav>';
    if ($u) foreach (nav_items($u['role']) as [$file, $label, $ic]) {
        echo '<a class="nav-item' . ($file === $cur ? ' active' : '') . '" href="' . $file . '">' . icon($ic, 20) . '<span>' . h($label) . '</span></a>';
    }
    echo '</nav><div class="sb-spacer"></div>';
    if ($u) {
        echo '<div class="sb-user">' . avatar($u['name'], 40) . '<div class="sb-user-t"><b>' . h($u['name']) . '</b><span>' . h(ROLE_LABEL[$u['role']]) . '</span></div>'
           . '<a href="logout.php" title="Keluar">' . icon('logout', 18) . '</a></div>';
    }
    echo '</aside><div class="scrim" id="scrim"></div>';

    // main + topbar
    echo '<main class="main"><header class="topbar"><div class="tb-left"><button class="menu-btn" id="menuBtn" aria-label="Menu">'
       . icon('dots', 22) . '</button><div class="tb-t"><h1>' . h($title) . '</h1><p>' . h($sub) . '</p></div></div>'
       . '<div class="tb-r">' . $actions . '</div></header><div class="content">';

    foreach (flash() as [$type, $msg]) {
        $ic = $type === 'ok' ? 'check' : ($type === 'err' ? 'alert' : 'bell');
        echo '<div class="flash ' . h($type) . '">' . icon($ic, 20) . '<span>' . h($msg) . '</span></div>';
    }
}

function page_end(): void
{
    echo '</div></main></div><script src="assets/js/app.js?v=' . @filemtime(ROOT . '/assets/js/app.js') . '"></script></body></html>';
}

/** Dialog form (tambah/ubah). $fields = HTML isi form. */
function modal_open(string $id, string $title): void
{
    echo '<dialog class="modal" id="' . h($id) . '"><form method="post" autocomplete="off">' . csrf_field()
       . '<input type="hidden" name="id" value=""><div class="modal-h"><h3>' . h($title) . '</h3>'
       . '<button type="button" class="btn-icon" data-close aria-label="Tutup">' . icon('x', 18) . '</button></div><div class="modal-b">';
}
function modal_close(string $submitLabel = 'Simpan', string $action = 'save'): void
{
    echo '</div><div class="modal-f"><button type="button" class="btn btn-outline btn-md" data-close>Batal</button>'
       . '<button class="btn btn-primary btn-md" name="action" value="' . h($action) . '">' . h($submitLabel) . '</button></div></form></dialog>';
}
