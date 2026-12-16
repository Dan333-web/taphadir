<?php
declare(strict_types=1);

function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function post(string $key, string $default = ''): string { return trim((string) ($_POST[$key] ?? $default)); }
function get(string $key, string $default = ''): string { return trim((string) ($_GET[$key] ?? $default)); }
function now(): string { return date('Y-m-d H:i:s'); }
function today(): string { return date('Y-m-d'); }

/* ---------- flash ---------- */
function flash(?string $type = null, ?string $msg = null): array
{
    if ($type !== null) { $_SESSION['flash'][] = [$type, (string) $msg]; return []; }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">'; }
function csrf_ok(): bool
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($t) && $t !== '' && hash_equals($_SESSION['csrf'] ?? '', $t);
}
function csrf_verify(): void
{
    if (!csrf_ok()) { http_response_code(419); exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.'); }
}

/* ---------- format ---------- */
const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const BULAN_PANJANG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

function id_date(string $d, bool $long = false): string
{
    $t = strtotime($d);
    $m = $long ? BULAN_PANJANG : BULAN;
    return date('j', $t) . ' ' . $m[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}
function id_day(string $d): string { return HARI[(int) date('w', strtotime($d))]; }
function hm(?string $t): string { return $t ? substr($t, 0, 5) : '—'; }
function pct($a, $b): int { return $b > 0 ? (int) round($a / $b * 100) : 0; }

/** UID dari reader dinormalisasi: huruf besar, tanpa spasi/titik dua/strip. */
function normalize_uid(string $s): string { return strtoupper(preg_replace('/[^0-9A-Za-z]/', '', trim($s))); }

function initials(string $name): string
{
    $p = preg_split('/\s+/', trim($name));
    $a = mb_substr($p[0] ?? '', 0, 1);
    $b = count($p) > 1 ? mb_substr($p[1], 0, 1) : mb_substr($p[0] ?? '', 1, 1);
    return mb_strtoupper($a . $b);
}

const AVATAR_COLORS = [['#DBEAFE', '#1D4ED8'], ['#DCFCE7', '#15803D'], ['#FEF3C7', '#B45309'], ['#FCE7F3', '#BE185D'], ['#E0E7FF', '#4338CA'], ['#CFFAFE', '#0E7490']];
function avatar(string $name, int $size = 40): string
{
    [$bg, $fg] = AVATAR_COLORS[abs(crc32($name)) % count(AVATAR_COLORS)];
    return '<div class="avatar" style="width:' . $size . 'px;height:' . $size . 'px;background:' . $bg . ';color:' . $fg . ';font-size:' . (int) ($size * .36) . 'px">' . h(initials($name)) . '</div>';
}

function badge(string $kind, string $text): string { return '<span class="badge b-' . $kind . '"><i></i>' . h($text) . '</span>'; }

const STATUS_LABEL = ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa', 'belum' => 'Belum'];
const STATUS_KIND  = ['hadir' => 'ok', 'izin' => 'info', 'sakit' => 'warn', 'alpa' => 'err', 'belum' => 'mute'];
function status_badge(string $s): string { return badge(STATUS_KIND[$s] ?? 'mute', STATUS_LABEL[$s] ?? $s); }

function sess_badge(string $s): string
{
    return match ($s) {
        'active' => badge('ok', 'Berlangsung'),
        'closed' => badge('mute', 'Selesai'),
        default  => badge('info', 'Belum mulai'),
    };
}

function paginate(int $total, int $per, int $page): array
{
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per, 'per' => $per, 'total' => $total];
}

function pager_html(array $p, string $baseQuery = ''): string
{
    if ($p['pages'] <= 1) return '<div class="pager"><span>' . $p['total'] . ' data</span></div>';
    $link = fn(int $n, string $label, bool $on = false) =>
        '<a class="pg' . ($on ? ' on' : '') . '" href="?' . h($baseQuery . ($baseQuery ? '&' : '') . 'page=' . $n) . '">' . $label . '</a>';
    $from = $p['offset'] + 1;
    $to = min($p['total'], $p['offset'] + $p['per']);
    $h = '<div class="pager"><span>Menampilkan ' . $from . '–' . $to . ' dari ' . $p['total'] . '</span><div class="pages">';
    if ($p['page'] > 1) $h .= $link($p['page'] - 1, '‹');
    $start = max(1, $p['page'] - 2); $end = min($p['pages'], $p['page'] + 2);
    for ($i = $start; $i <= $end; $i++) $h .= $link($i, (string) $i, $i === $p['page']);
    if ($p['page'] < $p['pages']) $h .= $link($p['page'] + 1, '›');
    return $h . '</div></div>';
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Kirim CSV (BOM agar Excel membaca UTF-8 dengan benar). */
function csv_out(string $filename, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    foreach ($rows as $r) fputcsv($out, $r, ';');
    fclose($out);
    exit;
}

/** Bangun potongan input hidden untuk menyimpan query string saat form GET. */
function qs(array $extra = [], array $drop = []): string
{
    $q = array_merge($_GET, $extra);
    foreach ($drop as $d) unset($q[$d]);
    return http_build_query(array_filter($q, fn($v) => $v !== '' && $v !== null));
}
