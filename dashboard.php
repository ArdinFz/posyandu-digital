<?php require_once 'config/app.php';
require_login();
$title = 'Dashboard';
$active = 'dashboard';
$balita = active_count('balita');
$lansia = active_count('lansia');
$month = date('Y-m');
$s = $pdo->prepare("SELECT COUNT(*) FROM kunjungan WHERE DATE_FORMAT(tanggal_kunjungan,'%Y-%m')=?");
$s->execute([$month]);
$kunjungan = (int)$s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM pemeriksaan_balita WHERE DATE_FORMAT(tanggal_periksa,'%Y-%m')=?");
$s->execute([$month]);
$pb = (int)$s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM pemeriksaan_lansia WHERE DATE_FORMAT(tanggal_periksa,'%Y-%m')=?");
$s->execute([$month]);
$pl = (int)$s->fetchColumn();
$recent = $pdo->query("SELECT k.*,p.nama,p.kategori FROM kunjungan k JOIN peserta p ON p.id=k.peserta_id ORDER BY k.tanggal_kunjungan DESC,k.id DESC LIMIT 6")->fetchAll();
$sched = $pdo->query("SELECT * FROM jadwal WHERE tanggal>=CURDATE() ORDER BY tanggal LIMIT 4")->fetchAll();
$weekdays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$todayLabel = $weekdays[(int) date('w')] . ', ' . date('j') . ' ' . $months[(int) date('n') - 1] . ' ' . date('Y');
page_header($title, $active); ?>
<div class="dashboard-page">
    <section class="welcome dashboard-welcome">
        <div class="dashboard-welcome-content">
            <img class="dashboard-brand-logo" src="assets/img/logo-posyandu.png" alt="Logo Posyandu">
            <div class="dashboard-welcome-copy">
                <span class="dashboard-kicker">POSYANDU DIGITAL · RINGKASAN HARIAN</span>
                <h2>Selamat datang, <?= e(user()['nama']) ?></h2>
                <p>Pantau layanan dan aktivitas Posyandu dalam satu tampilan.</p>
            </div>
        </div>
        <div class="dashboard-date">
            <span>HARI INI</span>
            <strong><?= e($todayLabel) ?></strong>
        </div>
    </section>

    <div class="grid dashboard-stats">
        <article class="stat dashboard-stat dashboard-stat--balita">
            <div class="stat-top">
                <span class="stat-label">Peserta Balita Aktif</span>
                <span class="stat-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="7" r="3.2"></circle>
                        <path d="M5.5 20v-1.6a6.5 6.5 0 0 1 13 0V20"></path>
                    </svg>
                </span>
            </div>
            <div class="stat-value"><?= number_format($balita) ?></div>
            <div class="stat-note">Terdaftar dalam sistem</div>
        </article>
        <article class="stat dashboard-stat dashboard-stat--lansia">
            <div class="stat-top">
                <span class="stat-label">Peserta Lansia Aktif</span>
                <span class="stat-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20.8 8.8c0 5.2-8.8 10-8.8 10s-8.8-4.8-8.8-10a4.8 4.8 0 0 1 8.8-2.6 4.8 4.8 0 0 1 8.8 2.6Z"></path>
                    </svg>
                </span>
            </div>
            <div class="stat-value"><?= number_format($lansia) ?></div>
            <div class="stat-note">Terdaftar dalam sistem</div>
        </article>
        <article class="stat dashboard-stat dashboard-stat--kunjungan">
            <div class="stat-top">
                <span class="stat-label">Kunjungan Bulan Ini</span>
                <span class="stat-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3.5" y="5" width="17" height="16" rx="2.5"></rect>
                        <path d="M7.5 3v4M16.5 3v4M3.5 9.5h17M8 14h3m-3 3h7"></path>
                    </svg>
                </span>
            </div>
            <div class="stat-value"><?= number_format($kunjungan) ?></div>
            <div class="stat-note">Catatan kehadiran peserta</div>
        </article>
        <article class="stat dashboard-stat dashboard-stat--pemeriksaan">
            <div class="stat-top">
                <span class="stat-label">Pemeriksaan Bulan Ini</span>
                <span class="stat-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3.5v17M3.5 12h17"></path>
                        <circle cx="12" cy="12" r="9"></circle>
                    </svg>
                </span>
            </div>
            <div class="stat-value"><?= number_format($pb + $pl) ?></div>
            <div class="stat-note">Balita dan lansia</div>
        </article>
    </div>

    <div class="dashboard-layout">
        <section>
            <div class="dashboard-section-heading">
                <div>
                    <h2>Aktivitas terbaru</h2>
                    <p>Enam catatan kunjungan terakhir</p>
                </div>
                <a class="btn btn-light" href="kunjungan.php">Lihat semua <span aria-hidden="true">→</span></a>
            </div>
            <div class="panel dashboard-panel">
                <div class="table-wrap">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>NAMA PESERTA</th>
                                <th>KATEGORI</th>
                                <th>TANGGAL</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent as $r): ?>
                                <tr>
                                    <td>
                                        <span class="dashboard-person">
                                            <span class="dashboard-person-avatar"><?= e(strtoupper(substr($r['nama'], 0, 1))) ?></span>
                                            <b><?= e($r['nama']) ?></b>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="pill <?= $r['kategori'] === 'lansia' ? 'gold' : '' ?>">
                                            <?= e(ucfirst($r['kategori'])) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($r['tanggal_kunjungan'])) ?></td>
                                    <td><span class="pill">Hadir</span></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$recent): ?>
                                <tr>
                                    <td colspan="4" class="empty">Belum ada kunjungan tercatat.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <aside class="dashboard-aside">
            <section>
                <div class="dashboard-section-heading">
                    <div>
                        <h2>Akses cepat</h2>
                        <p>Menu yang sering digunakan</p>
                    </div>
                </div>
                <div class="panel dashboard-panel dashboard-actions">
                    <?php if ((user()['role'] ?? '') === 'kader'): ?>
                        <a class="dashboard-action" href="peserta.php?aksi=tambah">
                            <span class="dashboard-action-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="9" cy="8" r="3.2"></circle>
                                    <path d="M3 20v-1.3a6 6 0 0 1 12 0V20m4-10v6m-3-3h6"></path>
                                </svg>
                            </span>
                            <span><b>Tambah peserta</b><small>Daftarkan peserta baru</small></span>
                            <span class="dashboard-action-arrow" aria-hidden="true">→</span>
                        </a>
                    <?php endif; ?>
                    <a class="dashboard-action" href="kunjungan.php?aksi=tambah">
                        <span class="dashboard-action-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M7 3.5h7l4 4V20a1.5 1.5 0 0 1-1.5 1.5h-9A1.5 1.5 0 0 1 6 20V5a1.5 1.5 0 0 1 1-1.5Z"></path>
                                <path d="M14 3.5V8h4M12 11v6m-3-3h6"></path>
                            </svg>
                        </span>
                        <span><b>Catat kunjungan</b><small>Rekam layanan peserta</small></span>
                        <span class="dashboard-action-arrow" aria-hidden="true">→</span>
                    </a>
                    <a class="dashboard-action" href="laporan.php">
                        <span class="dashboard-action-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 20V4m0 16h17"></path>
                                <rect x="7" y="12" width="3" height="5" rx=".7"></rect>
                                <rect x="13" y="8" width="3" height="9" rx=".7"></rect>
                                <rect x="19" y="5" width="2" height="12" rx=".7"></rect>
                            </svg>
                        </span>
                        <span><b>Lihat laporan</b><small>Ringkasan data layanan</small></span>
                        <span class="dashboard-action-arrow" aria-hidden="true">→</span>
                    </a>
                </div>
            </section>

            <section>
                <div class="dashboard-section-heading">
                    <div>
                        <h2>Jadwal mendatang</h2>
                        <p>Kegiatan Posyandu terdekat</p>
                    </div>
                    <a class="dashboard-text-link" href="jadwal.php">Semua jadwal</a>
                </div>
                <div class="panel dashboard-panel dashboard-schedule">
                    <?php foreach ($sched as $j): ?>
                        <a class="dashboard-schedule-item" href="jadwal.php">
                            <span class="dashboard-schedule-date">
                                <b><?= date('d', strtotime($j['tanggal'])) ?></b>
                                <small><?= e($months[(int) date('n', strtotime($j['tanggal'])) - 1]) ?></small>
                            </span>
                            <span class="dashboard-schedule-info">
                                <b><?= e($j['nama_kegiatan']) ?></b>
                                <small><?= e($j['lokasi'] ?: 'Lokasi belum diatur') ?></small>
                            </span>
                            <span class="pill <?= $j['kategori'] === 'lansia' ? 'gold' : '' ?>">
                                <?= e(ucfirst($j['kategori'])) ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                    <?php if (!$sched): ?>
                        <div class="empty">Belum ada jadwal mendatang.</div>
                    <?php endif; ?>
                </div>
            </section>
        </aside>
    </div>
</div>
<?php require 'includes/footer.php'; ?>