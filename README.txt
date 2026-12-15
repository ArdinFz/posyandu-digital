POSYANDU DIGITAL - DEMO LOCAL XAMPP
===================================

TEKNOLOGI
- PHP Native (tanpa Composer/Laravel agar langsung kompatibel dengan XAMPP)
- MySQL / MariaDB
- HTML, CSS, JavaScript

CARA MENJALANKAN
1. Ekstrak folder posyandu-digital ke:
   C:\xampp\htdocs\posyandu-digital
2. Buka XAMPP Control Panel, jalankan Apache dan MySQL.
3. Buka http://localhost/phpmyadmin
4. Import file database/posyandu_digital.sql
5. Periksa konfigurasi database di config/database.php (default XAMPP).
6. Buka:
   http://localhost/posyandu-digital/
7. Login demo:
   Admin : admin / password
   Kader : kader / password

CATATAN PENTING
- Ini adalah DEMO pengembangan lokal. Ganti password dan konfigurasi sebelum digunakan dengan data nyata.
- Data contoh adalah data fiktif, bukan data pasien sungguhan.
- Sistem tidak membuat diagnosis medis. Hasil pemeriksaan hanya dicatat dan ditampilkan.
- Fitur pengukuran dan pelaporan perlu disesuaikan dengan formulir resmi Posyandu/Puskesmas mitra.
- Untuk keamanan produksi wajib HTTPS, backup terjadwal, pembatasan akses, dan pengujian keamanan.
- Aplikasi ini menggunakan PHP Native agar mudah dijalankan di XAMPP tanpa instalasi Composer.

RESET DATA PESERTA PADA DATABASE YANG SUDAH TERPASANG
----------------------------------------------------
Jika aplikasi sudah terpasang dan ingin mengosongkan semua data peserta,
kunjungan, serta pemeriksaan yang terkait tanpa menghapus akun pengguna
dan jadwal, lakukan backup database terlebih dahulu. Setelah itu buka
phpMyAdmin > database posyandu_digital > tab SQL, lalu import/jalankan file:
  database/reset_data_peserta.sql

FILE SQL INSTALASI BARU
----------------------
File database/posyandu_digital.sql membuat ulang tabel dan akun demo,
serta jadwal contoh, tetapi tidak mengisi data peserta, kunjungan, atau
pemeriksaan contoh. Perhatian: file instalasi ini menjatuhkan (DROP) tabel
yang sudah ada. Jangan import ke database berisi data penting tanpa backup.

PENGHAPUSAN PESERTA DARI APLIKASI
--------------------------------
Tombol Hapus menghapus permanen data peserta beserta kunjungan dan
pemeriksaan balita/lansia yang terhubung. Gunakan hanya jika memang yakin;
untuk menyimpan riwayat kesehatan, gunakan fitur Nonaktifkan.
