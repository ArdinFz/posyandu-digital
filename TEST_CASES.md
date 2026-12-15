# Test Case Posyandu Digital

Dokumen ini mencakup fitur yang tersedia pada aplikasi. Jalankan pada lingkungan demo dengan Apache, MySQL/MariaDB, dan database `posyandu_digital` yang sudah diimpor. Akun demo: `admin / password` dan `kader / password`.

**Catatan:** Kolom hasil pengujian sengaja berstatus **Belum diuji**; isi dengan hasil aktual setelah test case dijalankan. Gunakan data uji, bukan data pasien nyata. Cadangkan database sebelum menguji perubahan atau penghapusan data.

## Menjalankan pengujian otomatis

Suite Playwright mengimplementasikan seluruh ID `TC-001` sampai `TC-071`. Pengujian menjalankan PHP built-in server dan memakai database terpisah bernama `posyandu_digital_test`; skrip setup mereset tabel di database khusus tersebut sebelum tiap test. Database demo `posyandu_digital` tidak digunakan atau diubah.

Prasyarat: Node.js 20 atau lebih baru, PHP dengan `pdo_mysql`, dan MySQL aktif. Dari PowerShell pada folder proyek:

```powershell
npm install
node_modules\node\bin\node.exe node_modules\@playwright\test\cli.js install chromium
npm run test:e2e
```

Jika unduhan Chromium tidak tersedia tetapi Chrome/Edge sudah terpasang, arahkan Playwright ke executable browser:

```powershell
$env:PLAYWRIGHT_CHROMIUM_EXECUTABLE = "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
npm run test:e2e
```

Kredensial database test mengikuti nilai default Laragon (`127.0.0.1`, `root`, tanpa password). Jika berbeda, atur sebelum menjalankan test:

```powershell
$env:POSYANDU_DB_HOST = "127.0.0.1"
$env:POSYANDU_DB_USER = "root"
$env:POSYANDU_DB_PASS = "password-database"
npm run test:e2e
```

Setelah test selesai, HTML report dibuat di `playwright-report\index.html`. Buka melalui server report Playwright dengan `npm run test:e2e:report`; server akan menampilkan report di browser dan tetap aktif sampai dihentikan dengan `Ctrl+C`. Perintah Playwright langsung yang setara:

```powershell
node_modules\node\bin\node.exe node_modules\@playwright\test\cli.js show-report playwright-report
```

TC-071 memulai server kedua dengan nama database yang sengaja tidak ada untuk memastikan pesan kegagalan koneksi.

| Kode test case | Fitur yang diuji | Skenario | Hasil yang diharapkan | Hasil pengujian |
|---|---|---|---|---|
| TC-001 | Beranda / pengalihan awal | Buka URL utama saat belum login | Pengguna diarahkan ke halaman login. | Belum diuji |
| TC-002 | Beranda / pengalihan awal | Buka URL utama saat sudah login | Pengguna diarahkan ke dashboard. | Belum diuji |
| TC-003 | Login | Login menggunakan akun admin aktif dengan kredensial benar | Login berhasil, sesi terbentuk, lalu dashboard ditampilkan. | Belum diuji |
| TC-004 | Login | Login menggunakan akun kader aktif dengan kredensial benar | Login berhasil dan dashboard ditampilkan. | Belum diuji |
| TC-005 | Login | Masukkan username atau password yang salah | Login ditolak dengan pesan kredensial tidak sesuai; sesi tidak terbentuk. | Belum diuji |
| TC-006 | Login | Kosongkan username atau password | Browser menolak pengiriman formulir karena kolom wajib diisi. | Belum diuji |
| TC-007 | Login | Coba login dengan akun berstatus nonaktif | Login ditolak dan pengguna tetap berada di halaman login. | Belum diuji |
| TC-008 | Login / keamanan | Kirim formulir login dengan token CSRF yang hilang atau tidak valid | Permintaan ditolak dengan respons 419 dan pesan token keamanan tidak valid. | Belum diuji |
| TC-009 | Navigasi / sesi | Akses halaman dashboard tanpa login | Pengguna diarahkan ke halaman login. | Belum diuji |
| TC-010 | Logout | Klik menu Keluar ketika sudah login | Aktivitas logout dicatat, sesi diakhiri, lalu halaman login ditampilkan. | Belum diuji |
| TC-011 | Logout | Akses halaman yang memerlukan login setelah logout | Pengguna diarahkan ke halaman login. | Belum diuji |
| TC-012 | Dashboard | Buka dashboard dengan data contoh | Jumlah peserta balita/lansia aktif, kunjungan bulan ini, dan pemeriksaan bulan ini sesuai isi database. | Belum diuji |
| TC-013 | Dashboard | Periksa aktivitas terbaru | Maksimal enam kunjungan terbaru ditampilkan dengan nama peserta, kategori, tanggal, dan status hadir. | Belum diuji |
| TC-014 | Dashboard | Periksa jadwal mendatang | Maksimal empat jadwal pada hari ini atau setelahnya ditampilkan berurutan berdasarkan tanggal. | Belum diuji |
| TC-015 | Dashboard | Buka akses cepat Tambah peserta, Catat kunjungan, dan Lihat laporan | Setiap tautan membuka fitur dan halaman yang sesuai. | Belum diuji |
| TC-016 | Dashboard | Gunakan database tanpa kunjungan atau jadwal mendatang | Pesan keadaan kosong yang sesuai ditampilkan tanpa merusak tata letak halaman. | Belum diuji |
| TC-017 | Data peserta | Tambah peserta dengan kode dan nama valid serta data opsional | Peserta tersimpan, pesan sukses tampil, dan peserta muncul di direktori. | Belum diuji |
| TC-018 | Data peserta | Tambah peserta tanpa kode atau nama | Penyimpanan ditolak dan pesan bahwa kode serta nama wajib diisi ditampilkan. | Belum diuji |
| TC-019 | Data peserta | Tambah peserta dengan kode yang sudah digunakan | Data tidak tersimpan dan pesan kegagalan/duplikasi kode ditampilkan. | Belum diuji |
| TC-020 | Data peserta | Tambah peserta kategori balita | Peserta tersimpan dengan kategori balita dan jenis kelamin yang dipilih. | Belum diuji |
| TC-021 | Data peserta | Tambah peserta kategori lansia | Peserta tersimpan dengan kategori lansia dan jenis kelamin yang dipilih. | Belum diuji |
| TC-022 | Data peserta | Buka formulir edit, ubah data peserta, lalu simpan | Nilai yang diubah tersimpan dan ditampilkan pada direktori. | Belum diuji |
| TC-023 | Data peserta | Buka edit lalu pilih Batal | Kembali ke direktori tanpa mengubah data. | Belum diuji |
| TC-024 | Data peserta | Cari berdasarkan nama peserta | Hasil hanya memuat peserta dengan nama yang cocok; pencarian tidak peka huruf besar/kecil sesuai collation database. | Belum diuji |
| TC-025 | Data peserta | Cari berdasarkan kode peserta | Hasil memuat peserta dengan kode yang cocok. | Belum diuji |
| TC-026 | Data peserta | Terapkan filter kategori balita atau lansia | Hanya peserta pada kategori terpilih yang ditampilkan. | Belum diuji |
| TC-027 | Data peserta | Gabungkan pencarian dengan filter kategori | Hasil memenuhi kata pencarian dan kategori yang dipilih. | Belum diuji |
| TC-028 | Data peserta | Cari kata yang tidak memiliki kecocokan | Tabel menampilkan pesan data peserta belum tersedia dan jumlah hasil nol. | Belum diuji |
| TC-029 | Data peserta | Nonaktifkan peserta aktif dan konfirmasi tindakan | Status peserta berubah menjadi nonaktif dan label status diperbarui. | Belum diuji |
| TC-030 | Data peserta | Batalkan konfirmasi nonaktifkan peserta | Status peserta tidak berubah. | Belum diuji |
| TC-031 | Data peserta | Nonaktifkan peserta lalu periksa pilihan peserta pada formulir kunjungan | Peserta nonaktif tidak tersedia untuk dipilih pada pencatatan kunjungan dan monitoring. | Belum diuji |
| TC-032 | Jadwal kegiatan | Tambah jadwal dengan nama dan tanggal valid, termasuk kategori balita | Jadwal tersimpan, pesan sukses tampil, dan jadwal muncul dalam daftar. | Belum diuji |
| TC-033 | Jadwal kegiatan | Tambah jadwal kategori lansia atau gabungan | Nilai kategori tersimpan dan ditampilkan dengan benar. | Belum diuji |
| TC-034 | Jadwal kegiatan | Tambah jadwal tanpa nama atau tanggal | Browser menolak pengiriman karena kolom wajib tidak diisi. | Belum diuji |
| TC-035 | Jadwal kegiatan | Tambah jadwal dengan waktu, lokasi, dan keterangan kosong | Jadwal tersimpan; kolom waktu kosong ditampilkan sebagai tanda pisah dan data opsional tetap kosong. | Belum diuji |
| TC-036 | Jadwal kegiatan | Periksa urutan daftar jadwal | Jadwal ditampilkan berdasarkan tanggal dari yang terbaru ke yang terlama. | Belum diuji |
| TC-037 | Jadwal kegiatan | Hapus jadwal lalu konfirmasi | Jadwal dihapus dan tidak lagi muncul di daftar. | Belum diuji |
| TC-038 | Jadwal kegiatan | Batalkan konfirmasi hapus jadwal | Jadwal tidak dihapus. | Belum diuji |
| TC-039 | Kunjungan & pemeriksaan | Catat kunjungan untuk peserta balita aktif dengan data pengukuran | Kunjungan dan satu pemeriksaan balita tersimpan; data berat, tinggi, lingkar kepala, lingkar lengan atas, tanggal, catatan, dan pencatat tampil sesuai input. | Belum diuji |
| TC-040 | Kunjungan & pemeriksaan | Pilih peserta balita | Form menampilkan kolom tinggi/panjang badan, lingkar kepala, dan lingkar lengan atas serta menyembunyikan kolom khusus lansia. | Belum diuji |
| TC-041 | Kunjungan & pemeriksaan | Catat kunjungan untuk peserta lansia aktif dengan data pemeriksaan | Kunjungan dan satu pemeriksaan lansia tersimpan; berat, tekanan darah, gula darah, keluhan, dan catatan tampil sesuai input. | Belum diuji |
| TC-042 | Kunjungan & pemeriksaan | Pilih peserta lansia | Form menampilkan sistolik, diastolik, gula darah, dan keluhan serta menyembunyikan kolom pengukuran khusus balita. | Belum diuji |
| TC-043 | Kunjungan & pemeriksaan | Simpan pemeriksaan dengan kolom pengukuran opsional kosong | Kunjungan tetap tersimpan dan nilai pengukuran yang kosong disimpan sebagai NULL. | Belum diuji |
| TC-044 | Kunjungan & pemeriksaan | Kirim formulir tanpa memilih peserta atau tanggal | Browser menolak pengiriman karena kolom wajib tidak diisi. | Belum diuji |
| TC-045 | Kunjungan & pemeriksaan | Kirim kunjungan untuk peserta yang tidak ada atau berstatus nonaktif | Kunjungan tidak tersimpan dan pesan peserta tidak ditemukan/tidak aktif ditampilkan. | Belum diuji |
| TC-046 | Kunjungan & pemeriksaan | Simpan kunjungan dengan token CSRF hilang atau salah | Permintaan ditolak dengan respons 419 dan tidak ada catatan kunjungan/pemeriksaan baru. | Belum diuji |
| TC-047 | Kunjungan & pemeriksaan | Periksa riwayat setelah penyimpanan berhasil | Kunjungan baru muncul di urutan paling atas dengan peserta, kategori, tanggal, pencatat, dan catatan yang sesuai. | Belum diuji |
| TC-048 | Monitoring | Buka halaman monitoring tanpa memilih peserta | Instruksi untuk memilih peserta ditampilkan. | Belum diuji |
| TC-049 | Monitoring | Pilih balita dengan riwayat pemeriksaan | Identitas, jumlah riwayat, tanggal, berat, tinggi, lingkar kepala, lingkar lengan atas, dan grafik berat ditampilkan sesuai data. | Belum diuji |
| TC-050 | Monitoring | Pilih lansia dengan riwayat pemeriksaan | Identitas, jumlah riwayat, tanggal, berat, tekanan sistolik/diastolik, gula darah, keluhan, dan grafik berat ditampilkan sesuai data. | Belum diuji |
| TC-051 | Monitoring | Pilih peserta aktif tanpa riwayat pemeriksaan | Identitas peserta ditampilkan bersama pesan bahwa belum ada pemeriksaan; grafik tidak ditampilkan. | Belum diuji |
| TC-052 | Monitoring | Buka monitoring menggunakan ID peserta yang tidak valid | Halaman tetap dapat digunakan dan tidak menampilkan data peserta yang tidak ditemukan. | Belum diuji |
| TC-053 | Laporan | Buka laporan dengan tanggal bawaan | Periode awal bulan sampai hari ini digunakan; ringkasan kategori, total, dan detail cocok dengan kunjungan dalam periode tersebut. | Belum diuji |
| TC-054 | Laporan | Pilih rentang tanggal yang memuat kunjungan balita dan lansia | Ringkasan balita, lansia, total, dan daftar detail hanya menghitung kunjungan pada rentang inklusif yang dipilih. | Belum diuji |
| TC-055 | Laporan | Pilih rentang tanpa kunjungan | Semua hitungan bernilai nol dan pesan tidak ada kunjungan pada periode ini ditampilkan. | Belum diuji |
| TC-056 | Laporan | Pilih tanggal awal setelah tanggal akhir | Tidak ada kunjungan yang cocok dan halaman tetap ditampilkan tanpa kesalahan. | Belum diuji |
| TC-057 | Laporan | Gunakan tombol Cetak / Simpan PDF | Dialog cetak browser terbuka; elemen navigasi, tombol, dan formulir tidak ikut dicetak. | Belum diuji |
| TC-058 | Manajemen pengguna | Login sebagai admin dan buka Manajemen Pengguna | Halaman daftar akun dan formulir tambah pengguna dapat diakses. | Belum diuji |
| TC-059 | Manajemen pengguna | Login sebagai kader dan periksa navigasi | Menu Manajemen Pengguna tidak ditampilkan. | Belum diuji |
| TC-060 | Manajemen pengguna / hak akses | Sebagai kader, akses URL `pengguna.php` secara langsung | Akses ditolak dengan HTTP 403 dan pesan bahwa halaman hanya untuk Admin. | Belum diuji |
| TC-061 | Manajemen pengguna | Admin membuat akun kader dengan nama, username, dan password valid minimal enam karakter | Akun tersimpan aktif, password disimpan sebagai hash, pesan sukses tampil, dan akun tercantum pada daftar. | Belum diuji |
| TC-062 | Manajemen pengguna | Admin membuat akun admin baru | Akun tersimpan dengan peran Admin. | Belum diuji |
| TC-063 | Manajemen pengguna | Kirim formulir dengan nama/username kosong atau password kurang dari enam karakter | Akun tidak dibuat dan pesan validasi ditampilkan. | Belum diuji |
| TC-064 | Manajemen pengguna | Buat akun dengan username yang sudah terdaftar | Akun tidak dibuat dan pesan username sudah digunakan ditampilkan. | Belum diuji |
| TC-065 | Manajemen pengguna | Admin nonaktifkan akun pengguna lain yang aktif | Status akun target menjadi nonaktif dan label status diperbarui. | Belum diuji |
| TC-066 | Manajemen pengguna | Admin mencoba menonaktifkan akun yang sedang digunakan | Tindakan tidak dilakukan; akun admin yang sedang login tetap aktif. | Belum diuji |
| TC-067 | Tampilan responsif | Buka halaman pada lebar desktop lalu pada lebar ponsel | Konten menyesuaikan lebar layar; navigasi samping dapat dibuka melalui tombol menu pada ponsel. | Belum diuji |
| TC-068 | Navigasi responsif | Tekan tombol menu pada tampilan ponsel berulang kali | Sidebar berganti antara terbuka dan tertutup. | Belum diuji |
| TC-069 | Konfirmasi tindakan | Klik tautan hapus/nonaktifkan lalu pilih Batal pada dialog | Aksi tidak dijalankan dan data tidak berubah. | Belum diuji |
| TC-070 | Pesan notifikasi | Simpan data valid pada fitur yang menampilkan flash message | Pesan sukses tampil setelah pengalihan halaman dan tidak terus berulang setelah halaman berikutnya dimuat. | Belum diuji |
| TC-071 | Koneksi database | Jalankan aplikasi saat MySQL mati atau database belum tersedia | Aplikasi menampilkan pesan koneksi database gagal yang menjelaskan prasyarat database. | Belum diuji |
