<?php
require_once 'config/app.php';

require_admin();

$title = 'Manajemen Pengguna';
$active = 'pengguna';

$err = '';


// =====================================================
// PROSES TAMBAH DAN HAPUS PENGGUNA
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $aksi = $_POST['aksi'] ?? '';

    // -------------------------------------------------
    // HAPUS PENGGUNA
    // -------------------------------------------------

    if ($aksi === 'hapus') {

        $id = (int) ($_POST['id'] ?? 0);

        // Cegah penghapusan akun sendiri
        if ($id <= 0 || $id === (int) user()['id']) {

            flash(
                'error',
                'Akun yang sedang digunakan tidak dapat dihapus.'
            );

            redirect('pengguna.php');
        }

        try {

            // Periksa keberadaan pengguna
            $q = $pdo->prepare("
                SELECT id, nama, username
                FROM users
                WHERE id = ?
            ");

            $q->execute([$id]);

            $target = $q->fetch();

            if ($target) {

                // Hapus akun pengguna
                $q = $pdo->prepare("
                    DELETE FROM users
                    WHERE id = ?
                ");

                $q->execute([$id]);

                // Catat aktivitas penghapusan
                log_activity(
                    'Hapus pengguna',
                    $target['username']
                );

                flash(
                    'success',
                    'Akun pengguna berhasil dihapus secara permanen.'
                );
            } else {

                flash(
                    'error',
                    'Pengguna tidak ditemukan.'
                );
            }
        } catch (PDOException $e) {

            flash(
                'error',
                'Akun gagal dihapus. Pengguna mungkin masih memiliki data yang terhubung.'
            );
        }

        redirect('pengguna.php');
    }


    // -------------------------------------------------
    // TAMBAH PENGGUNA
    // -------------------------------------------------

    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'kader';

    if (
        !$nama ||
        !$username ||
        strlen($pass) < 6 ||
        !in_array($role, ['admin', 'kader'], true)
    ) {

        $err = 'Lengkapi nama, username, peran, dan password minimal 6 karakter.';
    } else {

        try {

            $q = $pdo->prepare("
                INSERT INTO users (
                    nama,
                    username,
                    password,
                    role,
                    status
                )
                VALUES (?, ?, ?, ?, 'aktif')
            ");

            $q->execute([
                $nama,
                $username,
                password_hash($pass, PASSWORD_DEFAULT),
                $role
            ]);

            log_activity(
                'Tambah pengguna',
                $username
            );

            flash(
                'success',
                'Akun pengguna berhasil dibuat.'
            );

            redirect('pengguna.php');
        } catch (PDOException $e) {

            $err = 'Username sudah digunakan.';
        }
    }
}


// =====================================================
// PROSES NONAKTIFKAN PENGGUNA
// =====================================================

if (
    isset($_GET['nonaktif']) &&
    (int) $_GET['nonaktif'] !== (int) user()['id']
) {

    $id = (int) $_GET['nonaktif'];

    if ($id > 0) {

        $q = $pdo->prepare("
            UPDATE users
            SET status = 'nonaktif'
            WHERE id = ?
        ");

        $q->execute([$id]);

        if ($q->rowCount() > 0) {

            log_activity(
                'Nonaktifkan pengguna',
                'ID ' . $id
            );

            flash(
                'success',
                'Pengguna dinonaktifkan.'
            );
        } else {

            flash(
                'error',
                'Pengguna tidak ditemukan atau sudah nonaktif.'
            );
        }
    }

    redirect('pengguna.php');
}


// =====================================================
// AMBIL DATA SELURUH PENGGUNA
// =====================================================

$rows = $pdo->query("
    SELECT
        id,
        nama,
        username,
        role,
        status,
        created_at
    FROM users
    ORDER BY id
")->fetchAll();


page_header($title, $active);

?>


<!-- =====================================================
     PESAN ERROR
===================================================== -->

<?php if ($err): ?>

    <div class="alert error">
        <?= e($err) ?>
    </div>

<?php endif; ?>


<!-- =====================================================
     HEADER HALAMAN
===================================================== -->

<div class="section-head">

    <div>

        <h2>Akun sistem</h2>

        <p>
            Atur akses Admin dan Kader.
        </p>

    </div>

</div>


<!-- =====================================================
     FORM TAMBAH PENGGUNA
===================================================== -->

<div class="panel" style="margin-bottom:18px">

    <h3>Tambah pengguna</h3>

    <form method="POST">

        <input
            type="hidden"
            name="csrf"
            value="<?= csrf_token() ?>">

        <div class="form-grid">

            <div class="field">

                <label>Nama lengkap</label>

                <input
                    name="nama"
                    required
                    placeholder="Masukkan nama lengkap">

            </div>


            <div class="field">

                <label>Username</label>

                <input
                    name="username"
                    required
                    placeholder="Masukkan username">

            </div>


            <div class="field">

                <label>Password (minimal 6 karakter)</label>

                <input
                    type="password"
                    name="password"
                    required
                    minlength="6"
                    placeholder="Masukkan password">

            </div>


            <div class="field">

                <label>Peran</label>

                <select name="role">

                    <option value="kader">
                        Kader
                    </option>

                    <option value="admin">
                        Admin
                    </option>

                </select>

            </div>

        </div>


        <div class="form-actions">

            <button class="btn" type="submit">
                ＋ Buat Akun
            </button>

        </div>

    </form>

</div>


<!-- =====================================================
     TABEL MANAJEMEN PENGGUNA
===================================================== -->

<div class="panel">

    <div class="table-wrap">

        <table>

            <thead>

                <tr>

                    <th>NAMA</th>

                    <th>USERNAME</th>

                    <th>PERAN</th>

                    <th>STATUS</th>

                    <th>AKSI</th>

                </tr>

            </thead>


            <tbody>

                <?php foreach ($rows as $r): ?>

                    <tr>

                        <!-- NAMA -->

                        <td>

                            <b>
                                <?= e($r['nama']) ?>
                            </b>

                        </td>


                        <!-- USERNAME -->

                        <td>
                            <?= e($r['username']) ?>
                        </td>


                        <!-- PERAN -->

                        <td>
                            <?= e(ucfirst($r['role'])) ?>
                        </td>


                        <!-- STATUS -->

                        <td>

                            <span class="pill <?= $r['status'] === 'aktif' ? '' : 'red' ?>">

                                <?= e(ucfirst($r['status'])) ?>

                            </span>

                        </td>


                        <!-- AKSI -->

                        <td>

                            <?php if ((int) $r['id'] !== (int) user()['id']): ?>


                                <!-- NONAKTIFKAN -->

                                <?php if ($r['status'] === 'aktif'): ?>

                                    <a
                                        class="btn btn-small btn-danger"
                                        data-confirm="Nonaktifkan akun ini?"
                                        href="?nonaktif=<?= (int) $r['id'] ?>">

                                        Nonaktifkan

                                    </a>

                                <?php endif; ?>


                                <!-- HAPUS PENGGUNA -->

                                <form
                                    method="POST"
                                    style="display:inline;"
                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun <?= e($r['username']) ?> secara permanen? Akun ini tidak dapat digunakan lagi setelah dihapus.');">

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= csrf_token() ?>">

                                    <input
                                        type="hidden"
                                        name="aksi"
                                        value="hapus">

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $r['id'] ?>">

                                    <button
                                        type="submit"
                                        class="btn btn-small btn-danger">

                                        Hapus

                                    </button>

                                </form>


                            <?php else: ?>

                                <span class="stat-note">
                                    Akun Anda
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>


                <?php if (!$rows): ?>

                    <tr>

                        <td colspan="5" class="empty">

                            Belum ada pengguna terdaftar.

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<?php require 'includes/footer.php'; ?>