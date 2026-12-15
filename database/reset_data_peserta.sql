-- RESET DATA PESERTA POSYANDU DIGITAL
-- PERINGATAN: Menghapus SEMUA peserta beserta seluruh riwayat kunjungan
-- dan pemeriksaan balita/lansia yang terhubung. Tidak menghapus akun pengguna,
-- jadwal kegiatan, atau struktur tabel. Backup database sebelum menjalankan.

USE posyandu_digital;
START TRANSACTION;

DELETE FROM pemeriksaan_balita;
DELETE FROM pemeriksaan_lansia;
DELETE FROM kunjungan;
DELETE FROM peserta;

COMMIT;

-- Verifikasi: keempat hitungan di bawah seharusnya bernilai 0.
SELECT
  (SELECT COUNT(*) FROM peserta) AS total_peserta,
  (SELECT COUNT(*) FROM kunjungan) AS total_kunjungan,
  (SELECT COUNT(*) FROM pemeriksaan_balita) AS total_pemeriksaan_balita,
  (SELECT COUNT(*) FROM pemeriksaan_lansia) AS total_pemeriksaan_lansia;
