<?php
declare(strict_types=1);

const ROLE_LABEL = ['admin' => 'Super Admin', 'wali' => 'Wali Kelas', 'kiosk' => 'Kiosk Absensi'];

/** Pengguna yang sedang login (selalu dibaca ulang dari DB agar akun nonaktif langsung tertolak). */
function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $id = $_SESSION['user_id'] ?? null;
    $u = $id ? one('SELECT id, name, email, role, active FROM users WHERE id = ? AND active = 1', [(int) $id]) : null;
    if (!$u) unset($_SESSION['user_id']);
    return $u;
}

function role_home(string $role): string { return $role === 'kiosk' ? 'kiosk.php' : 'dashboard.php'; }

/** Wajib login dan memiliki salah satu peran (RBAC). */
function require_role(string ...$roles): array
{
    $u = current_user();
    if (!$u) {
        if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) json_out(['ok' => false, 'code' => 'auth', 'message' => 'Sesi login berakhir. Muat ulang halaman.'], 401);
        redirect('login.php');
    }
    if ($roles && !in_array($u['role'], $roles, true)) {
        http_response_code(403);
        page_start('Akses ditolak', 'Peran Anda tidak memiliki izin untuk halaman ini', '');
        echo '<div class="card empty"><b>403 – Akses ditolak</b>Halaman ini hanya untuk ' . h(implode(' / ', array_map(fn($r) => ROLE_LABEL[$r], $roles))) . '.<br><br><a class="btn btn-primary btn-md" style="display:inline-flex" href="' . h(role_home($u['role'])) . '">Kembali</a></div>';
        page_end();
        exit;
    }
    return $u;
}

/** Kelas yang boleh dilihat pengguna: admin = semua, wali = kelas yang diampu. */
function scoped_classes(array $u): array
{
    if ($u['role'] === 'admin') return all('SELECT * FROM classes ORDER BY name');
    return all('SELECT * FROM classes WHERE wali_id = ? ORDER BY name', [$u['id']]);
}
function scoped_class_ids(array $u): array { return array_map(fn($c) => (int) $c['id'], scoped_classes($u)); }

/** Pastikan pengguna berhak atas sesi tertentu. */
function can_access_class(array $u, int $classId): bool
{
    return $u['role'] === 'admin' || in_array($classId, scoped_class_ids($u), true);
}
