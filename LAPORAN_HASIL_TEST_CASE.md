# Laporan Hasil Pengujian Posyandu Digital

## Ringkasan

| Item | Hasil |
|---|---|
| Tanggal pengujian | 2 Desember 2026 |
| Framework | Playwright 1.65.2 |
| Browser | Chromium Headless |
| Aplikasi | PHP 8.1.10, server lokal `127.0.0.1:4173` |
| Database pengujian | `posyandu_digital_test` |
| Total test case | 71 |
| Lulus pada eksekusi yang dilaporkan | 62 |
| Gagal pada eksekusi yang dilaporkan | 9 |

Angka lulus dihitung dari 71 test case dikurangi 9 kegagalan yang dilaporkan. Daftar berikut mencatat test case selain sembilan kegagalan tersebut sebagai lulus pada eksekusi itu.

## Test case yang lulus

| Kode | Test case | Hasil |
|---|---|---|
| TC-001 | URL utama mengarahkan pengguna belum login ke login | Lulus |
| TC-002 | URL utama mengarahkan pengguna login ke dashboard | Lulus |
| TC-003 | Admin dapat login | Lulus |
| TC-004 | Kader dapat login | Lulus |
| TC-005 | Kredensial salah ditolak | Lulus |
| TC-006 | Kolom login kosong diblokir browser | Lulus |
| TC-007 | Akun nonaktif tidak dapat login | Lulus |
| TC-008 | Login menolak token CSRF tidak valid | Lulus |
| TC-009 | Dashboard melindungi sesi yang belum login | Lulus |
| TC-010 | Logout mengakhiri sesi dan mencatat aktivitas | Lulus |
| TC-011 | Halaman privat kembali ke login setelah logout | Lulus |
| TC-012 | Statistik dashboard cocok dengan database | Lulus |
| TC-013 | Dashboard menampilkan paling banyak enam kunjungan terbaru | Lulus |
| TC-014 | Dashboard menampilkan jadwal mendatang berurutan | Lulus |
| TC-015 | Akses cepat dashboard membuka fitur yang benar | Lulus |
| TC-016 | Dashboard menampilkan keadaan kosong tanpa kunjungan dan jadwal | Lulus |
| TC-018 | Peserta tanpa kode/nama diblokir | Lulus |
| TC-019 | Kode peserta duplikat ditolak | Lulus |
| TC-023 | Batal edit tidak mengubah data | Lulus |
| TC-024 | Peserta dapat dicari berdasarkan nama | Lulus |
| TC-025 | Peserta dapat dicari berdasarkan kode | Lulus |
| TC-026 | Filter kategori peserta berfungsi | Lulus |
| TC-027 | Pencarian dan filter kategori dapat digabung | Lulus |
| TC-028 | Pencarian tanpa hasil menampilkan keadaan kosong | Lulus |
| TC-029 | Peserta dapat dinonaktifkan setelah konfirmasi | Lulus |
| TC-030 | Pembatalan konfirmasi tidak menonaktifkan peserta | Lulus |
| TC-031 | Peserta nonaktif tidak tersedia di kunjungan dan monitoring | Lulus |
| TC-032 | Jadwal balita dapat ditambahkan | Lulus |
| TC-033 | Kategori jadwal lansia dan gabungan tersimpan | Lulus |
| TC-034 | Nama dan tanggal jadwal wajib diisi | Lulus |
| TC-036 | Daftar jadwal berurutan tanggal terbaru ke terlama | Lulus |
| TC-037 | Jadwal terhapus setelah konfirmasi | Lulus |
| TC-038 | Pembatalan konfirmasi mempertahankan jadwal | Lulus |
| TC-039 | Kunjungan balita dan pengukuran tersimpan bersama | Lulus |
| TC-040 | Pemilihan balita menampilkan kolom balita | Lulus |
| TC-041 | Kunjungan lansia dan pemeriksaan tersimpan bersama | Lulus |
| TC-042 | Pemilihan lansia menampilkan kolom lansia | Lulus |
| TC-043 | Kolom pengukuran kosong tersimpan sebagai NULL | Lulus |
| TC-044 | Kunjungan tanpa peserta diblokir browser | Lulus |
| TC-045 | Peserta tidak aktif ditolak saat mencatat kunjungan | Lulus |
| TC-046 | Kunjungan menolak token CSRF tidak valid | Lulus |
| TC-047 | Kunjungan terbaru muncul di riwayat | Lulus |
| TC-048 | Monitoring meminta peserta dipilih | Lulus |
| TC-052 | ID monitoring tidak valid tidak membuka data peserta | Lulus |
| TC-053 | Laporan bawaan sesuai rekap bulan berjalan | Lulus |
| TC-054 | Laporan menghitung kedua kategori dalam rentang tanggal | Lulus |
| TC-055 | Laporan tanpa kunjungan menampilkan nilai nol | Lulus |
| TC-056 | Rentang tanggal terbalik tetap menampilkan laporan kosong | Lulus |
| TC-057 | Tombol cetak memanggil print dan stylesheet cetak menyembunyikan navigasi | Lulus |
| TC-058 | Admin dapat membuka manajemen pengguna | Lulus |
| TC-059 | Menu manajemen pengguna disembunyikan dari kader | Lulus |
| TC-060 | Kader menerima HTTP 403 untuk URL manajemen pengguna | Lulus |
| TC-061 | Admin dapat membuat akun kader aktif | Lulus |
| TC-062 | Admin dapat membuat akun berperan admin | Lulus |
| TC-063 | Manajemen pengguna memvalidasi nama dan panjang password | Lulus |
| TC-064 | Username yang sudah digunakan ditolak | Lulus |
| TC-065 | Admin dapat menonaktifkan pengguna lain | Lulus |
| TC-066 | Admin tidak mendapat aksi untuk menonaktifkan akunnya sendiri | Lulus |
| TC-067 | Tata letak merespons lebar desktop dan ponsel | Lulus |
| TC-068 | Tombol menu membuka dan menutup sidebar di ponsel | Lulus |
| TC-069 | Pembatalan dialog hapus tidak menjalankan aksi | Lulus |
| TC-071 | Aplikasi menampilkan pesan saat koneksi database gagal | Lulus |

## Kegagalan pada eksekusi yang dilaporkan

| Kode | Test case | Temuan saat pengujian |
|---|---|---|
| TC-017 | Peserta valid dapat ditambahkan | Locator kategori menemukan dropdown pada formulir peserta dan filter tabel sekaligus. |
| TC-020 | Kategori balita dan jenis kelamin tersimpan | Locator kategori ambigu karena ada dua dropdown dengan nama sama. |
| TC-021 | Kategori lansia dan jenis kelamin tersimpan | Locator kategori ambigu karena ada dua dropdown dengan nama sama. |
| TC-022 | Data peserta dapat diedit | Data hasil edit tidak tampil setelah penyimpanan; tanggal lahir kosong perlu dinormalisasi. |
| TC-035 | Jadwal dapat disimpan tanpa kolom opsional | Waktu kosong tersimpan sebagai `00:00:00`, bukan nilai kosong/NULL. |
| TC-049 | Monitoring balita menampilkan riwayat dan grafik berat | Locator `.panel` mencocokkan panel pemilih dan panel detail sekaligus. |
| TC-050 | Monitoring lansia menampilkan riwayat dan grafik berat | Locator `.panel` mencocokkan panel pemilih dan panel detail sekaligus. |
| TC-051 | Peserta tanpa pemeriksaan menampilkan keadaan kosong | Locator `.panel` mencocokkan panel pemilih dan panel detail sekaligus. |
| TC-070 | Flash sukses hanya tampil sekali | Gagal saat memilih kategori pada formulir peserta karena locator kategori ambigu. |

## Catatan tindak lanjut

Perbaikan untuk sembilan temuan di atas telah diterapkan pada test suite dan, untuk normalisasi tanggal lahir serta waktu kosong, pada aplikasi. **Perbaikan tersebut belum diverifikasi melalui eksekusi ulang**, sehingga status lulus pada tabel hanya berlaku untuk eksekusi yang dilaporkan sebelum perbaikan. Jalankan kembali `npm run test:e2e` untuk memperbarui hasil dan memastikan tidak ada kegagalan baru.
