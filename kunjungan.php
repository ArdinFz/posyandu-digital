<?php require_once 'config/app.php';
require_login();
$title = 'Kunjungan & Pemeriksaan';
$active = 'kunjungan';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? 'simpan';

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            flash('error', 'ID kunjungan tidak valid.');
            redirect('kunjungan.php');
        }

        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare(
                "SELECT k.peserta_id, p.nama, k.tanggal_kunjungan
                 FROM kunjungan k
                 JOIN peserta p ON p.id = k.peserta_id
                 WHERE k.id = ?
                 FOR UPDATE"
            );
            $q->execute([$id]);
            $kunjungan = $q->fetch();

            if (!$kunjungan) {
                $pdo->rollBack();
                flash('error', 'Riwayat kunjungan tidak ditemukan.');
                redirect('kunjungan.php');
            }

            $q = $pdo->prepare("DELETE FROM pemeriksaan_balita WHERE kunjungan_id = ?");
            $q->execute([$id]);
            $q = $pdo->prepare("DELETE FROM pemeriksaan_lansia WHERE kunjungan_id = ?");
            $q->execute([$id]);
            $q = $pdo->prepare("DELETE FROM kunjungan WHERE id = ?");
            $q->execute([$id]);
            $pdo->commit();

            log_activity(
                'Hapus kunjungan',
                $kunjungan['nama'] . ' tanggal ' . $kunjungan['tanggal_kunjungan']
            );
            flash('success', 'Riwayat kunjungan dan data pemeriksaannya berhasil dihapus.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal menghapus kunjungan ID ' . $id . ': ' . $e->getMessage());
            flash('error', 'Riwayat kunjungan gagal dihapus. Periksa log PHP untuk detailnya.');
        }

        redirect('kunjungan.php');
    }

    $pid = (int)$_POST['peserta_id'];
    $date = $_POST['tanggal'];
    $note = trim($_POST['catatan'] ?? '');
    $q = $pdo->prepare("SELECT kategori FROM peserta WHERE id=? AND status='aktif'");
    $q->execute([$pid]);
    $p = $q->fetch();
    if (!$p) {
        $err = 'Peserta tidak ditemukan atau tidak aktif.';
    } else {
        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare("INSERT INTO kunjungan(peserta_id,tanggal_kunjungan,catatan,user_id) VALUES(?,?,?,?)");
            $q->execute([$pid, $date, $note, user()['id']]);
            $kid = $pdo->lastInsertId();
            if ($p['kategori'] === 'balita') {
                $q = $pdo->prepare("INSERT INTO pemeriksaan_balita(kunjungan_id,peserta_id,tanggal_periksa,berat_kg,tinggi_cm,lingkar_kepala_cm,lila_cm,catatan) VALUES(?,?,?,?,?,?,?,?)");
                $q->execute([$kid, $pid, $date, $_POST['berat'] ?: null, $_POST['tinggi'] ?: null, $_POST['lk'] ?: null, $_POST['lila'] ?: null, $note]);
            } else {
                $q = $pdo->prepare("INSERT INTO pemeriksaan_lansia(kunjungan_id,peserta_id,tanggal_periksa,berat_kg,tekanan_sistolik,tekanan_diastolik,gula_darah,keluhan,catatan) VALUES(?,?,?,?,?,?,?,?,?)");
                $q->execute([$kid, $pid, $date, $_POST['berat'] ?: null, $_POST['sistolik'] ?: null, $_POST['diastolik'] ?: null, $_POST['gula'] ?: null, trim($_POST['keluhan'] ?? ''), $note]);
            }
            $pdo->commit();
            log_activity('Catat kunjungan', 'Peserta ID ' . $pid . ' tanggal ' . $date);
            flash('success', 'Kunjungan dan pemeriksaan berhasil disimpan.');
            redirect('kunjungan.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $err = 'Gagal menyimpan pemeriksaan: ' . $e->getMessage();
        }
    }
}
$people = $pdo->query("SELECT id,kode,nama,kategori FROM peserta WHERE status='aktif' ORDER BY nama")->fetchAll();
$rows = $pdo->query("SELECT k.*,p.nama,p.kode,p.kategori,u.nama AS pencatat FROM kunjungan k JOIN peserta p ON p.id=k.peserta_id LEFT JOIN users u ON u.id=k.user_id ORDER BY k.tanggal_kunjungan DESC,k.id DESC LIMIT 100")->fetchAll();
page_header($title, $active); ?>
<?php if ($err): ?><div class="alert error"><?= e($err) ?></div><?php endif; ?><div class="section-head">
    <div>
        <h2>Catat layanan peserta</h2>
        <p>Satu kali penyimpanan membuat catatan kunjungan sekaligus pemeriksaan sesuai kategori.</p>
    </div>
</div>
<div class="panel" style="margin-bottom:20px">
    <form method="post" id="examForm"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="form-grid">
            <div class="field"><label>Peserta *</label><select name="peserta_id" id="participant" required>
                    <option value="">Pilih peserta...</option><?php foreach ($people as $p): ?><option value="<?= $p['id'] ?>" data-category="<?= $p['kategori'] ?>"><?= e($p['nama']) ?> — <?= e($p['kode']) ?> (<?= e(ucfirst($p['kategori'])) ?>)</option><?php endforeach; ?>
                </select></div>
            <div class="field"><label>Tanggal kunjungan *</label><input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required></div>
            <div class="field"><label>Berat badan (kg)</label><input type="number" name="berat" step=".01" min="0" placeholder="Contoh: 12.5"></div>
            <div class="field" id="heightField"><label>Tinggi / panjang badan (cm)</label><input type="number" name="tinggi" step=".1" min="0"></div>
            <div class="field" id="lkField"><label>Lingkar kepala (cm)</label><input type="number" name="lk" step=".1" min="0"></div>
            <div class="field" id="lilaField"><label>LILA (cm)</label><input type="number" name="lila" step=".1" min="0"></div>
            <div class="field" id="sysField" style="display:none"><label>Tekanan sistolik (mmHg)</label><input type="number" name="sistolik" min="0"></div>
            <div class="field" id="diaField" style="display:none"><label>Tekanan diastolik (mmHg)</label><input type="number" name="diastolik" min="0"></div>
            <div class="field" id="gulaField" style="display:none"><label>Gula darah (mg/dL, jika diperiksa)</label><input type="number" name="gula" min="0"></div>
            <div class="field full" id="complaintField" style="display:none"><label>Keluhan (opsional)</label><input name="keluhan"></div>
            <div class="field full"><label>Catatan pemeriksaan</label><textarea name="catatan" placeholder="Catatan tambahan atau tindak lanjut..."></textarea></div>
        </div>
        <div class="form-actions"><button class="btn">Simpan Kunjungan & Pemeriksaan</button></div>
    </form>
</div>
<div class="section-head">
    <div>
        <h2>Riwayat kunjungan</h2>
        <p>100 catatan terbaru</p>
    </div>
</div>
<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>TANGGAL</th>
                    <th>KODE</th>
                    <th>NAMA</th>
                    <th>KATEGORI</th>
                    <th>PENCATAT</th>
                    <th>CATATAN</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $r): ?><tr>
                        <td><?= date('d M Y', strtotime($r['tanggal_kunjungan'])) ?></td>
                        <td><?= e($r['kode']) ?></td>
                        <td><b><?= e($r['nama']) ?></b></td>
                        <td><?= e(ucfirst($r['kategori'])) ?></td>
                        <td><?= e($r['pencatat'] ?? '—') ?></td>
                        <td><?= e($r['catatan'] ?: '—') ?></td>
                        <td>
                            <form method="post" style="display:inline">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger" data-confirm="Hapus riwayat kunjungan dan data pemeriksaannya? Tindakan ini tidak dapat dibatalkan.">Hapus</button>
                            </form>
                        </td>
                    </tr><?php endforeach; ?><?php if (!$rows): ?><tr>
                        <td colspan="7" class="empty">Belum ada kunjungan.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</div>
<script>
    const sel = document.getElementById('participant');

    function toggleFields() {
        const c = sel.options[sel.selectedIndex]?.dataset.category;
        document.getElementById('heightField').style.display = c === 'balita' ? 'block' : 'none';
        document.getElementById('lkField').style.display = c === 'balita' ? 'block' : 'none';
        document.getElementById('lilaField').style.display = c === 'balita' ? 'block' : 'none';
        ['sysField', 'diaField', 'gulaField', 'complaintField'].forEach(id => document.getElementById(id).style.display = c === 'lansia' ? 'block' : 'none')
    }
    sel.addEventListener('change', toggleFields);
    toggleFields();
</script><?php require 'includes/footer.php'; ?>