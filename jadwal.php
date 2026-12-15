<?php require_once 'config/app.php';
require_login();
$title = 'Jadwal Kegiatan';
$active = 'jadwal';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $q = $pdo->prepare("INSERT INTO jadwal(nama_kegiatan,kategori,tanggal,waktu,lokasi,keterangan) VALUES(?,?,?,?,?,?)");
    $q->execute([trim($_POST['nama']), $_POST['kategori'], $_POST['tanggal'], $_POST['waktu'], trim($_POST['lokasi']), trim($_POST['keterangan'])]);
    log_activity('Tambah jadwal', $_POST['nama']);
    flash('success', 'Jadwal kegiatan berhasil disimpan.');
    redirect('jadwal.php');
}
if (isset($_GET['hapus'])) {
    $pdo->prepare("DELETE FROM jadwal WHERE id=?")->execute([(int)$_GET['hapus']]);
    flash('success', 'Jadwal dihapus.');
    redirect('jadwal.php');
}
$rows = $pdo->query("SELECT * FROM jadwal ORDER BY tanggal DESC")->fetchAll();
page_header($title, $active); ?>
<div class="section-head">
    <div>
        <h2>Kalender kegiatan</h2>
        <p>Rencanakan kegiatan layanan Balita dan Lansia.</p>
    </div>
</div>
<div class="panel" style="margin-bottom:18px">
    <h3>Tambah jadwal kegiatan</h3>
    <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="form-grid">
            <div class="field"><label>Nama kegiatan</label><input name="nama" required placeholder="Contoh: Posyandu Balita Bulanan"></div>
            <div class="field"><label>Kategori</label><select name="kategori">
                    <option value="balita">Balita</option>
                    <option value="lansia">Lansia</option>
                    <option value="gabungan">Gabungan</option>
                </select></div>
            <div class="field"><label>Tanggal</label><input type="date" name="tanggal" required></div>
            <div class="field"><label>Waktu</label><input type="time" name="waktu"></div>
            <div class="field"><label>Lokasi</label><input name="lokasi" placeholder="Balai warga / Posyandu"></div>
            <div class="field"><label>Keterangan</label><input name="keterangan"></div>
        </div>
        <div class="form-actions"><button class="btn">＋ Simpan Jadwal</button></div>
    </form>
</div>
<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>KEGIATAN</th>
                    <th>KATEGORI</th>
                    <th>TANGGAL</th>
                    <th>WAKTU</th>
                    <th>LOKASI</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $r): ?><tr>
                        <td><b><?= e($r['nama_kegiatan']) ?></b></td>
                        <td><?= e(ucfirst($r['kategori'])) ?></td>
                        <td><?= date('d M Y', strtotime($r['tanggal'])) ?></td>
                        <td><?= e($r['waktu'] ?: '—') ?></td>
                        <td><?= e($r['lokasi']) ?></td>
                        <td><a class="btn btn-small btn-danger" data-confirm="Hapus jadwal ini?" href="?hapus=<?= $r['id'] ?>">Hapus</a></td>
                    </tr><?php endforeach; ?><?php if (!$rows): ?><tr>
                        <td colspan="6" class="empty">Belum ada jadwal kegiatan.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</div><?php require 'includes/footer.php'; ?>