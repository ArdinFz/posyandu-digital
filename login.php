<?php require_once 'config/app.php';
if (is_logged_in()) redirect('dashboard.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s = $pdo->prepare("SELECT * FROM users WHERE username=? AND status='aktif' LIMIT 1");
    $s->execute([trim($_POST['username'] ?? '')]);
    $u = $s->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        unset($u['password']);
        $_SESSION['user'] = $u;
        log_activity('Login', 'Masuk ke sistem');
        redirect('dashboard.php');
    }
    $err = 'Username atau password tidak sesuai.';
} ?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Masuk · Posyandu Digital</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/health-theme.css">
</head>

<body>
    <div class="login-page">
        <div class="login-bubble-field" aria-hidden="true">
            <span class="login-bubble login-bubble--one"></span>
            <span class="login-bubble login-bubble--two"></span>
            <span class="login-bubble login-bubble--three"></span>
            <span class="login-bubble login-bubble--four"></span>
            <span class="login-bubble login-bubble--five"></span>
        </div>
        <div class="login-side">
            <div class="brand">
                <div class="brand-mark"><img src="assets/img/logo-posyandu.png" alt="Logo Posyandu"></div>
                <div><b>POSYANDU</b><small>DIGITAL CARE</small></div>
            </div>
            <div class="login-copy">
                <span class="eyebrow">LAYANAN KESEHATAN KOMUNITAS</span>
                <h1>Perhatian kesehatan untuk setiap generasi.</h1>
                <p>Kelola layanan Balita dan Lansia, catatan pemeriksaan, kegiatan, serta laporan dalam satu ruang kerja yang tertata.</p>
                <div class="login-service-tags" aria-label="Kelompok layanan">
                    <span>Posyandu Balita</span>
                    <span>Posyandu Lansia</span>
                </div>
            </div>
            <div class="login-side-footer">
                <span class="login-status-dot"></span>
                Sistem administrasi &amp; monitoring Posyandu
            </div>
        </div>
        <div class="login-card-wrap">
            <form class="login-card" method="post">
                <div class="login-mobile-brand">
                    <div class="brand-mark"><img src="assets/img/logo-posyandu.png" alt="Logo Posyandu"></div>
                    <div><b>POSYANDU</b><small>DIGITAL CARE</small></div>
                </div>
                <div class="login-form-heading">
                    <span class="eyebrow">PORTAL KESEHATAN KOMUNITAS</span>
                    <h2>Selamat datang</h2>
                    <p>Masuk menggunakan akun petugas yang telah terdaftar.</p>
                </div>
                <?php if ($err): ?><div class="alert error" role="alert" aria-live="polite"><?= e($err) ?></div><?php endif; ?>
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" autocomplete="username" required autofocus placeholder="Masukkan username">
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" autocomplete="current-password" required placeholder="Masukkan password">
                </div>
                <button class="btn" type="submit">Masuk ke Dashboard <span aria-hidden="true">→</span></button>
                <div class="login-security-note">
                    <span class="login-security-icon" aria-hidden="true">✓</span>
                    Akses aman untuk petugas Posyandu terdaftar
                </div>
            </form>
        </div>
    </div>
</body>

</html>