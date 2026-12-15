<?php require_login();
$f = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']); ?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($title) ?> · Posyandu Digital</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/app-polish.css">
    <?php if (($active ?? '') === 'dashboard'): ?>
        <link rel="stylesheet" href="assets/dashboard.css">
    <?php endif; ?>
    <link rel="stylesheet" href="assets/health-theme.css">
</head>

<body class="app-body page-<?= e($active ?? 'default') ?> <?= ($active ?? '') === 'dashboard' ? 'dashboard-body' : '' ?>">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-bubble-field" aria-hidden="true">
            <span class="sidebar-bubble sidebar-bubble--one"></span>
            <span class="sidebar-bubble sidebar-bubble--two"></span>
            <span class="sidebar-bubble sidebar-bubble--three"></span>
            <span class="sidebar-bubble sidebar-bubble--four"></span>
            <span class="sidebar-bubble sidebar-bubble--five"></span>
        </div>
        <div class="brand">
            <div class="brand-mark"><img src="assets/img/logo-posyandu.png" alt="Logo Posyandu" style="width:44px;height:44px;object-fit:contain;display:block;"></div>
            <div><b>POSYANDU</b><small>DIGITAL CARE</small></div>
        </div>
        <div class="nav-caption">MENU UTAMA</div>
        <a class="nav-link <?= $active === 'dashboard' ? 'active' : '' ?>" href="dashboard.php"><span>▦</span> Dashboard</a>
        <div class="nav-caption">DATA & LAYANAN</div>
        <a class="nav-link <?= $active === 'peserta' ? 'active' : '' ?>" href="peserta.php"><span>♧</span> Data Peserta</a>
        <a class="nav-link <?= $active === 'jadwal' ? 'active' : '' ?>" href="jadwal.php"><span>▣</span> Jadwal Kegiatan</a>
        <a class="nav-link <?= $active === 'kunjungan' ? 'active' : '' ?>" href="kunjungan.php"><span>↗</span> Kunjungan & Pemeriksaan</a>
        <a class="nav-link <?= $active === 'monitoring' ? 'active' : '' ?>" href="monitoring.php"><span>⌁</span> Monitoring</a>
        <a class="nav-link <?= $active === 'laporan' ? 'active' : '' ?>" href="laporan.php"><span>▤</span> Laporan</a>
        <?php if (user()['role'] === 'admin'): ?><div class="nav-caption">PENGELOLAAN</div><a class="nav-link <?= $active === 'pengguna' ? 'active' : '' ?>" href="pengguna.php"><span>♙</span> Manajemen Pengguna</a><?php endif; ?>
        <div class="sidebar-bottom">
            <div class="profile-mini">
                <div class="avatar"><?= strtoupper(substr(user()['nama'], 0, 1)) ?></div>
                <div><b><?= e(user()['nama']) ?></b><small><?= e(ucfirst(user()['role'])) ?></small></div>
            </div><a class="nav-link" href="logout.php"><span>⇥</span> Keluar</a>
        </div>
    </aside>
    <main class="main">
        <header class="topbar"><button class="menu-toggle" onclick="document.getElementById('sidebar').classList.toggle('show')">☰</button>
            <div><span class="eyebrow">POSYANDU · SISTEM ADMINISTRASI</span>
                <h1><?= e($title) ?></h1>
            </div>
            <div class="top-user"><span class="status-dot"></span> Sistem aktif <div class="avatar"><?= strtoupper(substr(user()['nama'], 0, 1)) ?></div>
            </div>
        </header>
        <section class="content">
            <?php if ($f): ?><div class="alert <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>