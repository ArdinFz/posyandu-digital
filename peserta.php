<?php
require_once 'config/app.php';

require_login();

// Hak akses fitur tambah peserta berdasarkan role akun.
$currentUser = user() ?? [];
$role = strtolower(trim((string) ($currentUser['role'] ?? '')));
$isKader = ($role === 'kader');

$title = 'Data Peserta';
$active = 'peserta';

$err = '';

// =====================================================
// PROSES TAMBAH PESERTA
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'hapus') {
        if (!$isKader) {
            flash('error', 'Hanya akun Kader yang dapat menghapus peserta.');
            redirect('peserta.php');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            flash('error', 'ID peserta tidak valid.');
            redirect('peserta.php');
        }

        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare("SELECT nama FROM peserta WHERE id = ? FOR UPDATE");
            $q->execute([$id]);
            $peserta = $q->fetch();

            if (!$peserta) {
                $pdo->rollBack();
                flash('error', 'Data peserta tidak ditemukan.');
                redirect('peserta.php');
            }

            $q = $pdo->prepare(
                "SELECT
                    EXISTS (SELECT 1 FROM kunjungan WHERE peserta_id = ?) AS has_kunjungan,
                    EXISTS (SELECT 1 FROM pemeriksaan_balita WHERE peserta_id = ?) AS has_pemeriksaan_balita,
                    EXISTS (SELECT 1 FROM pemeriksaan_lansia WHERE peserta_id = ?) AS has_pemeriksaan_lansia"
            );
            $q->execute([$id, $id, $id]);
            $riwayat = $q->fetch();

            if (
                $riwayat['has_kunjungan'] ||
                $riwayat['has_pemeriksaan_balita'] ||
                $riwayat['has_pemeriksaan_lansia']
            ) {
                $pdo->rollBack();
                flash(
                    'error',
                    'Peserta tidak dapat dihapus karena masih memiliki riwayat kunjungan atau pemeriksaan. Hapus riwayat terkait terlebih dahulu jika penghapusan memang diperlukan.'
                );
                redirect('peserta.php');
            }

            $q = $pdo->prepare("DELETE FROM peserta WHERE id = ?");
            $q->execute([$id]);
            log_activity('Hapus peserta', $peserta['nama']);
            $pdo->commit();

            flash('success', 'Data peserta berhasil dihapus.');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal menghapus peserta ID ' . $id . ': ' . $ex->getMessage());
            flash('error', 'Data peserta gagal dihapus. Periksa log PHP untuk detailnya.');
        }

        redirect('peserta.php');
    }

    if ($aksi !== '' || (int) ($_POST['id'] ?? 0) > 0) {
        flash('error', 'Fitur edit peserta tidak tersedia.');
        redirect('peserta.php');
    }

    if (!$isKader) {
        flash('error', 'Hanya akun Kader yang dapat menambahkan peserta.');
        redirect('peserta.php');
    }

    $kode = trim($_POST['kode'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $kategori = $_POST['kategori'] ?? '';
    $jenisKelamin = $_POST['jenis_kelamin'] ?? '';
    $tanggalLahir = trim($_POST['tanggal_lahir'] ?? '');
    $nik = trim($_POST['nik'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $status = $_POST['status'] ?? 'aktif';

    if (
        $kode === '' ||
        $nama === '' ||
        !in_array($kategori, ['balita', 'lansia'], true) ||
        !in_array($jenisKelamin, ['L', 'P'], true) ||
        !in_array($status, ['aktif', 'nonaktif'], true)
    ) {
        $err = 'Lengkapi kode, nama, kategori, jenis kelamin, dan status peserta.';
    } elseif ($nik !== '' && !preg_match('/^\d{16}$/', $nik)) {
        $err = 'NIK harus terdiri dari 16 angka.';
    } elseif ($tanggalLahir !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalLahir)) {
        $err = 'Format tanggal lahir tidak valid.';
    } else {
        try {
            $tanggalLahir = $tanggalLahir !== '' ? $tanggalLahir : null;
            $nik = $nik !== '' ? $nik : null;
            $alamat = $alamat !== '' ? $alamat : null;
            $telepon = $telepon !== '' ? $telepon : null;

            $q = $pdo->prepare(
                "INSERT INTO peserta
                 (kode, nama, kategori, jenis_kelamin, tanggal_lahir, nik, alamat, telepon, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $q->execute([
                $kode,
                $nama,
                $kategori,
                $jenisKelamin,
                $tanggalLahir,
                $nik,
                $alamat,
                $telepon,
                $status
            ]);
            log_activity('Tambah peserta', $nama);
            flash('success', 'Data peserta berhasil ditambahkan.');

            redirect('peserta.php');
        } catch (PDOException $ex) {
            $err = 'Data peserta gagal disimpan. Pastikan kode peserta belum digunakan.';
        }
    }
}

$rows = $pdo->query("SELECT * FROM peserta ORDER BY kategori, nama")->fetchAll();
$showForm = $isKader;

page_header($title, $active);
?>

<?php if ($err): ?>
    <div class="alert error"><?= e($err) ?></div>
<?php endif; ?>

<div class="section-head">
    <div>
        <h2>Data peserta posyandu</h2>
        <p>Kelola data balita dan lansia yang terdaftar.</p>
    </div>
</div>

<?php if ($showForm): ?>
    <div class="panel" style="margin-bottom:18px">
        <h3>Tambah peserta</h3>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

            <div class="form-grid">
                <div class="field">
                    <label>Kode peserta *</label>
                        <input name="kode" maxlength="30" required value="<?= e($_POST['kode'] ?? '') ?>" placeholder="Contoh: BLT-004">
                </div>
                <div class="field">
                    <label>Nama lengkap *</label>
                        <input name="nama" maxlength="150" required value="<?= e($_POST['nama'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Kategori *</label>
                    <select name="kategori" required>
                            <option value="balita" <?= ($_POST['kategori'] ?? '') === 'balita' ? 'selected' : '' ?>>Balita</option>
                            <option value="lansia" <?= ($_POST['kategori'] ?? '') === 'lansia' ? 'selected' : '' ?>>Lansia</option>
                    </select>
                </div>
                <div class="field">
                    <label>Jenis kelamin *</label>
                    <select name="jenis_kelamin" required>
                            <option value="L" <?= ($_POST['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="P" <?= ($_POST['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>
                <div class="field">
                    <label>Tanggal lahir</label>
                        <input type="date" name="tanggal_lahir" value="<?= e($_POST['tanggal_lahir'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>NIK</label>
                        <input name="nik" maxlength="16" inputmode="numeric" value="<?= e($_POST['nik'] ?? '') ?>" placeholder="16 digit NIK">
                </div>
                <div class="field">
                    <label>Telepon</label>
                        <input name="telepon" maxlength="30" value="<?= e($_POST['telepon'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Status *</label>
                    <select name="status" required>
                            <option value="aktif" <?= ($_POST['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= ($_POST['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
                <div class="field full">
                    <label>Alamat</label>
                        <textarea name="alamat"><?= e($_POST['alamat'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                    <button class="btn" type="submit">Tambah Peserta</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>KODE</th>
                    <th>NAMA</th>
                    <th>KATEGORI</th>
                    <th>JENIS KELAMIN</th>
                    <th>TANGGAL LAHIR</th>
                    <th>STATUS</th>
                    <?php if ($isKader): ?>
                        <th>AKSI</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= e($r['kode']) ?></td>
                        <td><b><?= e($r['nama']) ?></b></td>
                        <td><?= e(ucfirst($r['kategori'])) ?></td>
                        <td><?= $r['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                        <td><?= $r['tanggal_lahir'] ? e(date('d M Y', strtotime($r['tanggal_lahir']))) : '—' ?></td>
                        <td><?= e(ucfirst($r['status'])) ?></td>
                        <?php if ($isKader): ?>
                            <td>
                                <form method="post" style="display:inline">
                                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button
                                        type="submit"
                                        class="btn btn-small btn-danger"
                                        data-confirm="Hapus peserta ini? Peserta yang masih memiliki riwayat tidak dapat dihapus."
                                        aria-label="Hapus peserta <?= e($r['nama']) ?>">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="<?= $isKader ? '7' : '6' ?>" class="empty">Belum ada data peserta.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require 'includes/footer.php'; ?>