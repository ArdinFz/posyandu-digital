const { spawn } = require('node:child_process');
const { test, expect } = require('@playwright/test');
const { query, resetDatabase, scalar } = require('./db.cjs');

test.beforeEach(async () => resetDatabase());

async function login(page, username = 'admin', password = 'password') {
  await page.goto('login.php');
  await page.locator('input[name="username"]').fill(username);
  await page.locator('input[name="password"]').fill(password);
  await page.getByRole('button', { name: /Masuk ke Dashboard/ }).click();
}

async function addParticipant(page, {
  code = `PW-${Date.now()}`,
  name = 'Peserta Playwright',
  category = 'balita',
  gender = 'P',
} = {}) {
  await page.goto('peserta.php?aksi=tambah');
  const form = page.locator('form').filter({ has: page.locator('input[name="kode"]') });
  await form.locator('input[name="kode"]').fill(code);
  await form.locator('input[name="nama"]').fill(name);
  await form.locator('select[name="kategori"]').selectOption(category);
  await form.locator('select[name="jenis_kelamin"]').selectOption(gender);
  await form.getByRole('button', { name: 'Simpan Peserta' }).click();
  return { code, name, category, gender };
}

async function assertParticipantFormBlocked(page) {
  const formIsInvalid = await page.locator('[required]').first()
    .evaluate((input) => !input.form.checkValidity());
  expect(formIsInvalid).toBe(true);
}

test('TC-001 - URL utama mengarahkan pengguna belum login ke login', async ({ page }) => {
  await page.goto('/');
  await expect(page).toHaveURL(/login\.php$/);
});

test('TC-002 - URL utama mengarahkan pengguna login ke dashboard', async ({ page }) => {
  await login(page);
  await page.goto('/');
  await expect(page).toHaveURL(/dashboard\.php$/);
});

test('TC-003 - admin dapat login', async ({ page }) => {
  await login(page);
  await expect(page).toHaveURL(/dashboard\.php$/);
  await expect(page.getByRole('heading', { name: 'Dashboard' })).toBeVisible();
});

test('TC-004 - kader dapat login', async ({ page }) => {
  await login(page, 'kader');
  await expect(page).toHaveURL(/dashboard\.php$/);
});

test('TC-005 - kredensial salah ditolak', async ({ page }) => {
  await page.goto('login.php');
  await page.locator('input[name="username"]').fill('admin');
  await page.locator('input[name="password"]').fill('salah');
  await page.getByRole('button', { name: /Masuk ke Dashboard/ }).click();
  await expect(page.locator('.alert.error')).toContainText('Username atau password tidak sesuai');
});

test('TC-006 - kolom login kosong diblokir browser', async ({ page }) => {
  await page.goto('login.php');
  await assertParticipantFormBlocked(page);
});

test('TC-007 - akun nonaktif tidak dapat login', async ({ page }) => {
  await query("UPDATE users SET status='nonaktif' WHERE username='kader'");
  await page.goto('login.php');
  await page.locator('input[name="username"]').fill('kader');
  await page.locator('input[name="password"]').fill('password');
  await page.getByRole('button', { name: /Masuk ke Dashboard/ }).click();
  await expect(page.locator('.alert.error')).toContainText('Username atau password tidak sesuai');
});

test('TC-008 - login menolak token CSRF tidak valid', async ({ page }) => {
  await page.goto('login.php');
  await page.locator('input[name="csrf"]').evaluate((input) => {
    input.value = 'token-tidak-valid';
  });
  await page.locator('input[name="username"]').fill('admin');
  await page.locator('input[name="password"]').fill('password');
  await page.getByRole('button', { name: /Masuk ke Dashboard/ }).click();
  await expect(page.locator('body')).toContainText('Token keamanan tidak valid');
});

test('TC-009 - dashboard melindungi sesi yang belum login', async ({ page }) => {
  await page.goto('dashboard.php');
  await expect(page).toHaveURL(/login\.php$/);
});

test('TC-010 - logout mengakhiri sesi dan mencatat aktivitas', async ({ page }) => {
  await login(page);
  await page.getByRole('link', { name: /Keluar/ }).click();
  await expect(page).toHaveURL(/login\.php$/);
  expect(await scalar("SELECT COUNT(*) FROM activity_logs WHERE action='Logout'")).toBe(1);
});

test('TC-011 - halaman privat kembali ke login setelah logout', async ({ page }) => {
  await login(page);
  await page.goto('logout.php');
  await page.goto('dashboard.php');
  await expect(page).toHaveURL(/login\.php$/);
});

test('TC-012 - statistik dashboard cocok dengan database', async ({ page }) => {
  await login(page);
  const expected = [
    await scalar("SELECT COUNT(*) FROM peserta WHERE kategori='balita' AND status='aktif'"),
    await scalar("SELECT COUNT(*) FROM peserta WHERE kategori='lansia' AND status='aktif'"),
    await scalar("SELECT COUNT(*) FROM kunjungan WHERE DATE_FORMAT(tanggal_kunjungan,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')"),
    await scalar("SELECT (SELECT COUNT(*) FROM pemeriksaan_balita WHERE DATE_FORMAT(tanggal_periksa,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')) + (SELECT COUNT(*) FROM pemeriksaan_lansia WHERE DATE_FORMAT(tanggal_periksa,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m'))"),
  ];
  const actual = await page.locator('.grid').first().locator('.stat-value').allTextContents();
  expect(actual.map((value) => Number(value.replace(/,/g, '')))).toEqual(expected);
});

test('TC-013 - dashboard menampilkan paling banyak enam kunjungan terbaru', async ({ page }) => {
  await login(page);
  const rows = page.locator('.panel table tbody tr');
  await expect(rows).toHaveCount(await scalar('SELECT LEAST(COUNT(*), 6) FROM kunjungan'));
});

test('TC-014 - dashboard menampilkan jadwal mendatang berurutan', async ({ page }) => {
  await login(page);
  const expected = await query('SELECT nama_kegiatan FROM jadwal WHERE tanggal>=CURDATE() ORDER BY tanggal LIMIT 4');
  const panel = page.locator('.two-col > div').nth(1).locator('.panel');
  const text = await panel.innerText();
  for (const schedule of expected) await expect(panel).toContainText(schedule.nama_kegiatan);
  const positions = expected.map(({ nama_kegiatan }) => text.indexOf(nama_kegiatan));
  expect(positions).toEqual([...positions].sort((a, b) => a - b));
});

test('TC-015 - akses cepat dashboard membuka fitur yang benar', async ({ page }) => {
  await login(page);
  await page.getByRole('link', { name: /Tambah peserta/ }).click();
  await expect(page).toHaveURL(/peserta\.php\?aksi=tambah/);
  await page.goto('dashboard.php');
  await page.getByRole('link', { name: /Catat kunjungan/ }).click();
  await expect(page).toHaveURL(/kunjungan\.php\?aksi=tambah/);
  await page.goto('dashboard.php');
  await page.getByRole('link', { name: /Lihat laporan/ }).click();
  await expect(page).toHaveURL(/laporan\.php$/);
});

test('TC-016 - dashboard menampilkan keadaan kosong tanpa kunjungan dan jadwal', async ({ page }) => {
  await query('DELETE FROM pemeriksaan_balita');
  await query('DELETE FROM pemeriksaan_lansia');
  await query('DELETE FROM kunjungan');
  await query('DELETE FROM jadwal');
  await login(page);
  await expect(page.getByText('Belum ada kunjungan tercatat.')).toBeVisible();
  await expect(page.getByText('Belum ada jadwal mendatang.')).toBeVisible();
});

test('TC-017 - peserta valid dapat ditambahkan', async ({ page }) => {
  await login(page);
  const participant = await addParticipant(page);
  await expect(page.locator('.alert.success')).toContainText('Peserta baru berhasil ditambahkan');
  await expect(page.locator('tbody')).toContainText(participant.code);
});

test('TC-018 - peserta tanpa kode/nama diblokir', async ({ page }) => {
  await login(page);
  await page.goto('peserta.php?aksi=tambah');
  await assertParticipantFormBlocked(page);
});

test('TC-019 - kode peserta duplikat ditolak', async ({ page }) => {
  await login(page);
  await page.goto('peserta.php?aksi=tambah');
  await page.locator('input[name="kode"]').fill('BLT-001');
  await page.locator('input[name="nama"]').fill('Nama Duplikat');
  await page.getByRole('button', { name: 'Simpan Peserta' }).click();
  await expect(page.locator('.alert.error')).toContainText('Pastikan kode peserta tidak digunakan');
});

test('TC-020 - kategori balita dan jenis kelamin tersimpan', async ({ page }) => {
  await login(page);
  const participant = await addParticipant(page, { code: 'PW-BALITA-020', category: 'balita', gender: 'P' });
  const row = page.locator('tbody tr').filter({ hasText: participant.code });
  await expect(row).toContainText('Balita');
  await expect(row).toContainText('Perempuan');
});

test('TC-021 - kategori lansia dan jenis kelamin tersimpan', async ({ page }) => {
  await login(page);
  const participant = await addParticipant(page, { code: 'PW-LANSIA-021', category: 'lansia', gender: 'L' });
  const row = page.locator('tbody tr').filter({ hasText: participant.code });
  await expect(row).toContainText('Lansia');
  await expect(row).toContainText('Laki-laki');
});

test('TC-022 - data peserta dapat diedit', async ({ page }) => {
  await login(page);
  await query("INSERT INTO peserta(kode,nama,kategori) VALUES('PW-EDIT-022','Sebelum Edit','balita')");
  const id = await scalar("SELECT id FROM peserta WHERE kode='PW-EDIT-022'");
  await page.goto(`peserta.php?aksi=edit&id=${id}`);
  await page.locator('input[name="nama"]').fill('Sesudah Edit');
  await page.getByRole('button', { name: 'Simpan Peserta' }).click();
  await expect(page.locator('.alert.success')).toContainText('Data peserta berhasil diperbarui');
  await expect(page.locator('tbody tr').filter({ hasText: 'PW-EDIT-022' })).toContainText('Sesudah Edit');
  expect(await scalar("SELECT COUNT(*) FROM peserta WHERE id=? AND nama='Sesudah Edit'", [id])).toBe(1);
});

test('TC-023 - batal edit tidak mengubah data', async ({ page }) => {
  await login(page);
  await query("INSERT INTO peserta(kode,nama,kategori) VALUES('PW-CANCEL-023','Tidak Diubah','balita')");
  const id = await scalar("SELECT id FROM peserta WHERE kode='PW-CANCEL-023'");
  await page.goto(`peserta.php?aksi=edit&id=${id}`);
  await page.getByRole('link', { name: 'Batal' }).click();
  expect(await scalar('SELECT COUNT(*) FROM peserta WHERE id=? AND nama=?', [id, 'Tidak Diubah'])).toBe(1);
});

test('TC-024 - peserta dapat dicari berdasarkan nama', async ({ page }) => {
  await login(page);
  await page.goto('peserta.php');
  await page.locator('input[name="q"]').fill('aisyah');
  await page.getByRole('button', { name: 'Filter' }).click();
  await expect(page.locator('tbody')).toContainText('Aisyah Putri');
  await expect(page.locator('tbody')).not.toContainText('Raka Pratama');
});

test('TC-025 - peserta dapat dicari berdasarkan kode', async ({ page }) => {
  await login(page);
  await page.goto('peserta.php');
  await page.locator('input[name="q"]').fill('LNS-002');
  await page.getByRole('button', { name: 'Filter' }).click();
  await expect(page.locator('tbody')).toContainText('Slamet Riyadi');
  await expect(page.locator('tbody tr')).toHaveCount(1);
});

test('TC-026 - filter kategori peserta berfungsi', async ({ page }) => {
  await login(page);
  await page.goto('peserta.php');
  await page.locator('select[name="kategori"]').selectOption('lansia');
  await page.getByRole('button', { name: 'Filter' }).click();
  await expect(page.locator('tbody')).toContainText('Lansia');
  await expect(page.locator('tbody')).not.toContainText('Balita');
});

test('TC-027 - pencarian dan filter kategori dapat digabung', async ({ page }) => {
  await login(page);
  await page.goto('peserta.php');
  await page.locator('input[name="q"]').fill('Siti');
  await page.locator('select[name="kategori"]').selectOption('lansia');
  await page.getByRole('button', { name: 'Filter' }).click();
  await expect(page.locator('tbody')).toContainText('Siti Aminah');
  await expect(page.locator('tbody tr')).toHaveCount(1);
});

test('TC-028 - pencarian tanpa hasil menampilkan keadaan kosong', async ({ page }) => {
  await login(page);
  await page.goto('peserta.php');
  await page.locator('input[name="q"]').fill('TIDAK-ADA-PESERTA');
  await page.getByRole('button', { name: 'Filter' }).click();
  await expect(page.locator('tbody')).toContainText('Data peserta belum tersedia');
  await expect(page.locator('.toolbar')).toContainText('0 peserta ditemukan');
});

test('TC-029 - peserta dapat dinonaktifkan setelah konfirmasi', async ({ page }) => {
  await login(page);
  await page.goto('peserta.php');
  const row = page.locator('tbody tr').filter({ hasText: 'BLT-001' });
  page.once('dialog', (dialog) => dialog.accept());
  await row.locator('a[data-confirm]').click();
  await expect(page.locator('tbody tr').filter({ hasText: 'BLT-001' })).toContainText('Nonaktif');
});

test('TC-030 - pembatalan konfirmasi tidak menonaktifkan peserta', async ({ page }) => {
  await login(page);
  await page.goto('peserta.php');
  const row = page.locator('tbody tr').filter({ hasText: 'BLT-001' });
  page.once('dialog', (dialog) => dialog.dismiss());
  await row.locator('a[data-confirm]').click();
  await expect(row).toContainText('Aktif');
});

test('TC-031 - peserta nonaktif tidak tersedia di kunjungan dan monitoring', async ({ page }) => {
  await login(page);
  await query("UPDATE peserta SET status='nonaktif' WHERE id=1");
  await page.goto('kunjungan.php');
  await expect(page.locator('#participant option[value="1"]')).toHaveCount(0);
  await page.goto('monitoring.php');
  await expect(page.locator('select[name="id"] option[value="1"]')).toHaveCount(0);
});

test('TC-032 - jadwal balita dapat ditambahkan', async ({ page }) => {
  await login(page);
  await page.goto('jadwal.php');
  await page.locator('input[name="nama"]').fill('PW Jadwal Balita 032');
  await page.locator('select[name="kategori"]').selectOption('balita');
  await page.locator('input[name="tanggal"]').fill('2099-01-05');
  await page.getByRole('button', { name: /Simpan Jadwal/ }).click();
  await expect(page.locator('.alert.success')).toContainText('Jadwal kegiatan berhasil disimpan');
  await expect(page.locator('tbody')).toContainText('PW Jadwal Balita 032');
});

test('TC-033 - kategori jadwal lansia dan gabungan tersimpan', async ({ page }) => {
  await login(page);
  await page.goto('jadwal.php');
  for (const [category, name] of [['lansia', 'PW Jadwal Lansia'], ['gabungan', 'PW Jadwal Gabungan']]) {
    await page.locator('input[name="nama"]').fill(`${name} 033`);
    await page.locator('select[name="kategori"]').selectOption(category);
    await page.locator('input[name="tanggal"]').fill('2099-02-05');
    await page.getByRole('button', { name: /Simpan Jadwal/ }).click();
    await page.goto('jadwal.php');
    await expect(page.locator('tbody')).toContainText(name);
  }
  expect(await scalar("SELECT COUNT(*) FROM jadwal WHERE kategori IN ('lansia','gabungan') AND nama_kegiatan LIKE 'PW Jadwal % 033'")).toBe(2);
});

test('TC-034 - nama dan tanggal jadwal wajib diisi', async ({ page }) => {
  await login(page);
  await page.goto('jadwal.php');
  await assertParticipantFormBlocked(page);
});

test('TC-035 - jadwal dapat disimpan tanpa kolom opsional', async ({ page }) => {
  await login(page);
  await page.goto('jadwal.php');
  await page.locator('input[name="nama"]').fill('PW Jadwal Opsional 035');
  await page.locator('input[name="tanggal"]').fill('2099-03-05');
  await page.getByRole('button', { name: /Simpan Jadwal/ }).click();
  const row = page.locator('tbody tr').filter({ hasText: 'PW Jadwal Opsional 035' });
  await expect(row.locator('td').nth(3)).toHaveText('—');
  expect(await scalar("SELECT COUNT(*) FROM jadwal WHERE nama_kegiatan='PW Jadwal Opsional 035' AND waktu IS NULL AND lokasi=''")).toBe(1);
});

test('TC-036 - daftar jadwal berurutan tanggal terbaru ke terlama', async ({ page }) => {
  await login(page);
  await page.goto('jadwal.php');
  const expected = await query('SELECT nama_kegiatan FROM jadwal ORDER BY tanggal DESC');
  const actual = await page.locator('tbody tr td:first-child').allTextContents();
  expect(actual.map((text) => text.trim())).toEqual(expected.map((row) => row.nama_kegiatan));
});

test('TC-037 - jadwal terhapus setelah konfirmasi', async ({ page }) => {
  await login(page);
  const id = await scalar('SELECT id FROM jadwal ORDER BY id LIMIT 1');
  await page.goto('jadwal.php');
  page.once('dialog', (dialog) => dialog.accept());
  await page.locator(`a[href="?hapus=${id}"]`).click();
  expect(await scalar('SELECT COUNT(*) FROM jadwal WHERE id=?', [id])).toBe(0);
});

test('TC-038 - pembatalan konfirmasi mempertahankan jadwal', async ({ page }) => {
  await login(page);
  const id = await scalar('SELECT id FROM jadwal ORDER BY id LIMIT 1');
  await page.goto('jadwal.php');
  page.once('dialog', (dialog) => dialog.dismiss());
  await page.locator(`a[href="?hapus=${id}"]`).click();
  expect(await scalar('SELECT COUNT(*) FROM jadwal WHERE id=?', [id])).toBe(1);
});

test('TC-039 - kunjungan balita dan pengukuran tersimpan bersama', async ({ page }) => {
  await login(page);
  await page.goto('kunjungan.php');
  await page.locator('#participant').selectOption('1');
  await page.locator('input[name="berat"]').fill('13.25');
  await page.locator('input[name="tinggi"]').fill('89.5');
  await page.locator('input[name="lk"]').fill('48.2');
  await page.locator('input[name="lila"]').fill('16.1');
  await page.locator('textarea[name="catatan"]').fill('PW kunjungan balita 039');
  await page.getByRole('button', { name: /Simpan Kunjungan/ }).click();
  await expect(page.locator('.alert.success')).toContainText('berhasil disimpan');
  expect(await scalar("SELECT COUNT(*) FROM pemeriksaan_balita WHERE catatan='PW kunjungan balita 039' AND berat_kg=13.25")).toBe(1);
  expect(await scalar("SELECT COUNT(*) FROM kunjungan WHERE catatan='PW kunjungan balita 039'")).toBe(1);
});

test('TC-040 - pemilihan balita menampilkan kolom balita', async ({ page }) => {
  await login(page);
  await page.goto('kunjungan.php');
  await page.locator('#participant').selectOption('1');
  await expect(page.locator('#heightField')).toBeVisible();
  await expect(page.locator('#lkField')).toBeVisible();
  await expect(page.locator('#lilaField')).toBeVisible();
  await expect(page.locator('#sysField')).toBeHidden();
});

test('TC-041 - kunjungan lansia dan pemeriksaan tersimpan bersama', async ({ page }) => {
  await login(page);
  await page.goto('kunjungan.php');
  await page.locator('#participant').selectOption('4');
  await page.locator('input[name="berat"]').fill('61.5');
  await page.locator('input[name="sistolik"]').fill('128');
  await page.locator('input[name="diastolik"]').fill('82');
  await page.locator('input[name="gula"]').fill('110');
  await page.locator('input[name="keluhan"]').fill('PW keluhan 041');
  await page.locator('textarea[name="catatan"]').fill('PW kunjungan lansia 041');
  await page.getByRole('button', { name: /Simpan Kunjungan/ }).click();
  await expect(page.locator('.alert.success')).toContainText('berhasil disimpan');
  expect(await scalar("SELECT COUNT(*) FROM pemeriksaan_lansia WHERE catatan='PW kunjungan lansia 041' AND tekanan_sistolik=128 AND gula_darah=110")).toBe(1);
});

test('TC-042 - pemilihan lansia menampilkan kolom lansia', async ({ page }) => {
  await login(page);
  await page.goto('kunjungan.php');
  await page.locator('#participant').selectOption('4');
  await expect(page.locator('#sysField')).toBeVisible();
  await expect(page.locator('#diaField')).toBeVisible();
  await expect(page.locator('#gulaField')).toBeVisible();
  await expect(page.locator('#complaintField')).toBeVisible();
  await expect(page.locator('#heightField')).toBeHidden();
});

test('TC-043 - kolom pengukuran kosong tersimpan sebagai NULL', async ({ page }) => {
  await login(page);
  await page.goto('kunjungan.php');
  await page.locator('#participant').selectOption('1');
  await page.locator('textarea[name="catatan"]').fill('PW pengukuran kosong 043');
  await page.getByRole('button', { name: /Simpan Kunjungan/ }).click();
  expect(await scalar("SELECT COUNT(*) FROM pemeriksaan_balita WHERE catatan='PW pengukuran kosong 043' AND berat_kg IS NULL AND tinggi_cm IS NULL")).toBe(1);
});

test('TC-044 - kunjungan tanpa peserta diblokir browser', async ({ page }) => {
  await login(page);
  await page.goto('kunjungan.php');
  await assertParticipantFormBlocked(page);
});

test('TC-045 - peserta tidak aktif ditolak saat mencatat kunjungan', async ({ page }) => {
  await login(page);
  await query("UPDATE peserta SET status='nonaktif' WHERE id=1");
  const countBefore = await scalar('SELECT COUNT(*) FROM kunjungan');
  await page.goto('kunjungan.php');
  await page.locator('#participant').evaluate((select) => {
    const option = new Option('Inactive participant', '1');
    option.dataset.category = 'balita';
    select.add(option);
  });
  await page.locator('#participant').selectOption('1');
  await page.getByRole('button', { name: /Simpan Kunjungan/ }).click();
  await expect(page.locator('.alert.error')).toContainText('Peserta tidak ditemukan atau tidak aktif');
  expect(await scalar('SELECT COUNT(*) FROM kunjungan')).toBe(countBefore);
});

test('TC-046 - kunjungan menolak token CSRF tidak valid', async ({ page }) => {
  await login(page);
  await page.goto('kunjungan.php');
  await page.locator('input[name="csrf"]').evaluate((input) => {
    input.value = 'token-tidak-valid';
  });
  await page.locator('#participant').selectOption('1');
  await page.getByRole('button', { name: /Simpan Kunjungan/ }).click();
  await expect(page.locator('body')).toContainText('Token keamanan tidak valid');
});

test('TC-047 - kunjungan terbaru muncul di riwayat', async ({ page }) => {
  await login(page);
  await page.goto('kunjungan.php');
  await page.locator('#participant').selectOption('1');
  await page.locator('textarea[name="catatan"]').fill('PW riwayat terbaru 047');
  await page.getByRole('button', { name: /Simpan Kunjungan/ }).click();
  await expect(page.locator('tbody tr').first()).toContainText('PW riwayat terbaru 047');
});

test('TC-048 - monitoring meminta peserta dipilih', async ({ page }) => {
  await login(page);
  await page.goto('monitoring.php');
  await expect(page.locator('.panel.empty')).toContainText('Pilih peserta');
});

test('TC-049 - monitoring balita menampilkan riwayat dan grafik berat', async ({ page }) => {
  await login(page);
  await page.goto('monitoring.php?id=1');
  await expect(page.getByRole('heading', { name: /Aisyah Putri/ })).toBeVisible();
  await expect(page.locator('table thead')).toContainText('TINGGI (CM)');
  await expect(page.locator('.chart-bars')).toBeVisible();
});

test('TC-050 - monitoring lansia menampilkan riwayat dan grafik berat', async ({ page }) => {
  await login(page);
  await page.goto('monitoring.php?id=4');
  await expect(page.getByRole('heading', { name: /Siti Aminah/ })).toBeVisible();
  await expect(page.locator('table thead')).toContainText('SISTOLIK');
  await expect(page.locator('table thead')).toContainText('KELUHAN');
  await expect(page.locator('.chart-bars')).toBeVisible();
});

test('TC-051 - peserta tanpa pemeriksaan menampilkan keadaan kosong', async ({ page }) => {
  await login(page);
  await page.goto('monitoring.php?id=3');
  await expect(page.getByText('Belum ada pemeriksaan untuk peserta ini.')).toBeVisible();
  await expect(page.locator('.chart-bars')).toHaveCount(0);
});

test('TC-052 - ID monitoring tidak valid tidak membuka data peserta', async ({ page }) => {
  await login(page);
  await page.goto('monitoring.php?id=999999');
  await expect(page.locator('.panel.empty')).toContainText('Pilih peserta');
  await expect(page.locator('h3')).toHaveCount(0);
});

test('TC-053 - laporan bawaan sesuai rekap bulan berjalan', async ({ page }) => {
  await login(page);
  await page.goto('laporan.php');
  const expected = await query("SELECT p.kategori,COUNT(*) AS total FROM kunjungan k JOIN peserta p ON p.id=k.peserta_id WHERE k.tanggal_kunjungan BETWEEN DATE_FORMAT(CURDATE(),'%Y-%m-01') AND CURDATE() GROUP BY p.kategori");
  const counts = { balita: 0, lansia: 0 };
  for (const row of expected) counts[row.kategori] = Number(row.total);
  const displayed = await page.locator('.grid .stat-value').allTextContents();
  expect(displayed.map(Number)).toEqual([counts.balita, counts.lansia, counts.balita + counts.lansia]);
});

test('TC-054 - laporan menghitung kedua kategori dalam rentang tanggal', async ({ page }) => {
  await login(page);
  await page.goto('laporan.php');
  await page.locator('input[name="from"]').fill('2000-01-01');
  await page.locator('input[name="to"]').fill('2099-12-31');
  await page.getByRole('button', { name: 'Tampilkan Laporan' }).click();
  const expected = await query("SELECT p.kategori,COUNT(*) AS total FROM kunjungan k JOIN peserta p ON p.id=k.peserta_id WHERE k.tanggal_kunjungan BETWEEN '2000-01-01' AND '2099-12-31' GROUP BY p.kategori");
  const counts = { balita: 0, lansia: 0 };
  for (const row of expected) counts[row.kategori] = Number(row.total);
  expect(await page.locator('.grid .stat-value').allTextContents()).toEqual([
    String(counts.balita), String(counts.lansia), String(counts.balita + counts.lansia),
  ]);
});

test('TC-055 - laporan tanpa kunjungan menampilkan nilai nol', async ({ page }) => {
  await login(page);
  await page.goto('laporan.php');
  await page.locator('input[name="from"]').fill('1990-01-01');
  await page.locator('input[name="to"]').fill('1990-12-31');
  await page.getByRole('button', { name: 'Tampilkan Laporan' }).click();
  await expect(page.locator('.grid .stat-value')).toHaveText(['0', '0', '0']);
  await expect(page.locator('tbody')).toContainText('Tidak ada kunjungan');
});

test('TC-056 - rentang tanggal terbalik tetap menampilkan laporan kosong', async ({ page }) => {
  await login(page);
  await page.goto('laporan.php');
  await page.locator('input[name="from"]').fill('2099-12-31');
  await page.locator('input[name="to"]').fill('2000-01-01');
  await page.getByRole('button', { name: 'Tampilkan Laporan' }).click();
  await expect(page.locator('.grid .stat-value')).toHaveText(['0', '0', '0']);
  await expect(page.locator('tbody')).toContainText('Tidak ada kunjungan');
});

test('TC-057 - tombol cetak memanggil print dan stylesheet cetak menyembunyikan navigasi', async ({ page }) => {
  await page.addInitScript(() => {
    window.__printCalls = 0;
    window.print = () => { window.__printCalls += 1; };
  });
  await login(page);
  await page.goto('laporan.php');
  await page.getByRole('button', { name: /Cetak/ }).click();
  expect(await page.evaluate(() => window.__printCalls)).toBe(1);
  await page.emulateMedia({ media: 'print' });
  await expect(page.locator('.sidebar')).toHaveCSS('display', 'none');
  await expect(page.locator('form')).toHaveCSS('display', 'none');
});

test('TC-058 - admin dapat membuka manajemen pengguna', async ({ page }) => {
  await login(page);
  await expect(page.getByRole('link', { name: /Manajemen Pengguna/ })).toBeVisible();
  await page.goto('pengguna.php');
  await expect(page.getByRole('heading', { name: 'Manajemen Pengguna' })).toBeVisible();
});

test('TC-059 - menu manajemen pengguna disembunyikan dari kader', async ({ page }) => {
  await login(page, 'kader');
  await expect(page.getByRole('link', { name: /Manajemen Pengguna/ })).toHaveCount(0);
});

test('TC-060 - kader menerima HTTP 403 untuk URL manajemen pengguna', async ({ page }) => {
  await login(page, 'kader');
  const response = await page.goto('pengguna.php');
  expect(response.status()).toBe(403);
  await expect(page.locator('body')).toContainText('Akses hanya untuk Admin');
});

test('TC-061 - admin dapat membuat akun kader aktif', async ({ page }) => {
  await login(page);
  await page.goto('pengguna.php');
  await page.locator('input[name="nama"]').fill('Kader Playwright');
  await page.locator('input[name="username"]').fill('pw_kader_061');
  await page.locator('input[name="password"]').fill('pw-password-061');
  await page.locator('select[name="role"]').selectOption('kader');
  await page.getByRole('button', { name: /Buat Akun/ }).click();
  await expect(page.locator('.alert.success')).toContainText('Akun pengguna berhasil dibuat');
  await expect(page.locator('tbody')).toContainText('pw_kader_061');
  expect(await scalar("SELECT COUNT(*) FROM users WHERE username='pw_kader_061' AND status='aktif' AND password<>'pw-password-061'")).toBe(1);
});

test('TC-062 - admin dapat membuat akun berperan admin', async ({ page }) => {
  await login(page);
  await page.goto('pengguna.php');
  await page.locator('input[name="nama"]').fill('Admin Playwright');
  await page.locator('input[name="username"]').fill('pw_admin_062');
  await page.locator('input[name="password"]').fill('pw-password-062');
  await page.locator('select[name="role"]').selectOption('admin');
  await page.getByRole('button', { name: /Buat Akun/ }).click();
  expect(await scalar("SELECT COUNT(*) FROM users WHERE username='pw_admin_062' AND role='admin'")).toBe(1);
});

test('TC-063 - manajemen pengguna memvalidasi nama dan panjang password', async ({ page }) => {
  await login(page);
  await page.goto('pengguna.php');
  await assertParticipantFormBlocked(page);
  await page.locator('input[name="nama"]').fill('Pengguna Uji');
  await page.locator('input[name="username"]').fill('pw_short_063');
  await page.locator('input[name="password"]').fill('12345');
  expect(await page.locator('input[name="password"]').evaluate((input) => input.validity.tooShort)).toBe(true);
});

test('TC-064 - username yang sudah digunakan ditolak', async ({ page }) => {
  await login(page);
  await page.goto('pengguna.php');
  await page.locator('input[name="nama"]').fill('Username Duplikat');
  await page.locator('input[name="username"]').fill('admin');
  await page.locator('input[name="password"]').fill('pw-password-064');
  await page.getByRole('button', { name: /Buat Akun/ }).click();
  await expect(page.locator('.alert.error')).toContainText('Username sudah digunakan');
});

test('TC-065 - admin dapat menonaktifkan pengguna lain', async ({ page }) => {
  await login(page);
  await page.goto('pengguna.php');
  const row = page.locator('tbody tr').filter({ hasText: 'kader' });
  page.once('dialog', (dialog) => dialog.accept());
  await row.locator('a[data-confirm]').click();
  await expect(page.locator('tbody tr').filter({ hasText: 'kader' })).toContainText('Nonaktif');
  expect(await scalar("SELECT COUNT(*) FROM users WHERE username='kader' AND status='nonaktif'")).toBe(1);
});

test('TC-066 - admin tidak mendapat aksi untuk menonaktifkan akunnya sendiri', async ({ page }) => {
  await login(page);
  await page.goto('pengguna.php');
  const ownRow = page.locator('tbody tr').filter({ hasText: 'admin' });
  await expect(ownRow.locator('a[data-confirm]')).toHaveCount(0);
});

test('TC-067 - tata letak merespons lebar desktop dan ponsel', async ({ page }) => {
  await login(page);
  await page.setViewportSize({ width: 1440, height: 900 });
  await expect(page.locator('.main')).toHaveCSS('margin-left', '250px');
  await page.setViewportSize({ width: 390, height: 844 });
  await expect(page.locator('.main')).toHaveCSS('margin-left', '0px');
  await expect(page.locator('.menu-toggle')).toBeVisible();
});

test('TC-068 - tombol menu membuka dan menutup sidebar di ponsel', async ({ page }) => {
  await login(page);
  await page.setViewportSize({ width: 390, height: 844 });
  const sidebar = page.locator('#sidebar');
  await expect(sidebar).not.toHaveClass(/show/);
  await page.locator('.menu-toggle').click();
  await expect(sidebar).toHaveClass(/show/);
  await page.locator('.menu-toggle').click();
  await expect(sidebar).not.toHaveClass(/show/);
});

test('TC-069 - pembatalan dialog hapus tidak menjalankan aksi', async ({ page }) => {
  await login(page);
  const id = await scalar('SELECT id FROM jadwal ORDER BY id LIMIT 1');
  await page.goto('jadwal.php');
  page.once('dialog', (dialog) => dialog.dismiss());
  await page.locator(`a[href="?hapus=${id}"]`).click();
  expect(await scalar('SELECT COUNT(*) FROM jadwal WHERE id=?', [id])).toBe(1);
});

test('TC-070 - flash sukses hanya tampil sekali', async ({ page }) => {
  await login(page);
  await addParticipant(page, { code: 'PW-FLASH-070', name: 'Notifikasi Sekali' });
  await expect(page.locator('.alert.success')).toContainText('Peserta baru berhasil ditambahkan');
  await page.reload();
  await expect(page.locator('.alert.success')).toHaveCount(0);
});

test('TC-071 - aplikasi menampilkan pesan saat koneksi database gagal', async ({ page }) => {
  const server = spawn('php', ['-S', '127.0.0.1:4174', '-t', '.'], {
    cwd: process.cwd(),
    env: {
      ...process.env,
      POSYANDU_DB_HOST: '127.0.0.1',
      POSYANDU_DB_NAME: 'posyandu_database_that_does_not_exist_test',
      POSYANDU_DB_USER: process.env.POSYANDU_DB_USER || 'root',
      POSYANDU_DB_PASS: process.env.POSYANDU_DB_PASS || '',
    },
    stdio: 'ignore',
  });

  try {
    await expect.poll(async () => {
      try {
        const response = await fetch('http://127.0.0.1:4174/login.php');
        return response.status;
      } catch {
        return 0;
      }
    }, { timeout: 15000 }).toBe(500);
    const response = await page.goto('http://127.0.0.1:4174/login.php');
    expect(response.status()).toBe(500);
    await expect(page.locator('body')).toContainText('Koneksi database gagal');
  } finally {
    server.kill();
  }
});
