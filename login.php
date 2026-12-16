<?php
require __DIR__ . '/includes/bootstrap.php';

if ($u = current_user()) redirect(role_home($u['role']));

$error = '';
if (is_post()) {
    csrf_verify();
    $email = strtolower(post('email'));
    $pass = (string) ($_POST['password'] ?? '');

    if (($_SESSION['lock_until'] ?? 0) > time()) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam satu menit.';
    } else {
        $user = one('SELECT * FROM users WHERE email = ? AND active = 1', [$email]);
        if ($user && password_verify($pass, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            unset($_SESSION['fails'], $_SESSION['lock_until']);
            redirect(role_home($user['role']));
        }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
        $error = 'Email atau kata sandi salah.';
    }
}
$app = cfg('app.name');
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · <?= h($app) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css?v=<?= @filemtime(__DIR__ . '/assets/css/app.css') ?>">
</head><body>
<div class="auth">
  <div class="login-l">
    <div class="ring r1"></div><div class="ring r2"></div><div class="ring r3"></div>
    <div class="logo dark"><div class="logo-mark"><?= icon('nfc', 20, '', 2) ?></div><div class="logo-text"><b><?= h($app) ?></b><span>Presensi KTM RFID</span></div></div>
    <div class="login-hero">
      <span class="pill-light"><?= h(cfg('app.campus')) ?></span>
      <h2>Presensi cukup<br>dengan menempelkan KTM.</h2>
      <p>Sistem presensi mahasiswa berbasis RFID untuk Program Studi Teknologi Rekayasa Perangkat Lunak.</p>
    </div>
    <div class="feats">
      <div class="feat"><div class="feat-ic"><?= icon('nfc', 22) ?></div><div><b>Tap-in cepat</b><p>Cukup tempelkan KTM, kehadiran tercatat dalam hitungan detik.</p></div></div>
      <div class="feat"><div class="feat-ic"><?= icon('shield', 22) ?></div><div><b>Validasi di server</b><p>Setiap UID diperiksa: status kartu, sesi aktif, dan duplikasi.</p></div></div>
      <div class="feat"><div class="feat-ic"><?= icon('file', 22) ?></div><div><b>Rekap otomatis</b><p>Laporan per kelas dan per pertemuan siap diekspor kapan saja.</p></div></div>
    </div>
    <div class="login-foot">© <?= date('Y') ?> TRPL · <?= h(cfg('app.campus')) ?>, Tasikmalaya</div>
  </div>
  <div class="login-r">
    <form class="login-card" method="post" autocomplete="on">
      <?= csrf_field() ?>
      <div><h3>Masuk ke akun Anda</h3><p class="muted" style="margin-top:6px">Gunakan akun Super Admin, Wali Kelas, atau Kiosk.</p></div>
      <?php if ($error): ?><div class="flash err"><?= icon('alert', 20) ?><span><?= h($error) ?></span></div><?php endif; ?>
      <div class="field"><label for="email">Email</label><input class="fi" id="email" type="email" name="email" placeholder="nama@manahijulhuda.ac.id" value="<?= h($_POST['email'] ?? '') ?>" required autofocus></div>
      <div class="field"><label for="password">Kata sandi</label><input class="fi" id="password" type="password" name="password" placeholder="••••••••" required></div>
      <button class="btn btn-primary btn-lg full">Masuk</button>
    </form>
  </div>
</div>
</body></html>
