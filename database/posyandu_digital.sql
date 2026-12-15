CREATE DATABASE IF NOT EXISTS posyandu_digital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE posyandu_digital;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS activity_logs,pemeriksaan_balita,pemeriksaan_lansia,kunjungan,jadwal,peserta,users;
SET FOREIGN_KEY_CHECKS=1;
CREATE TABLE users(id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(120) NOT NULL,username VARCHAR(60) NOT NULL UNIQUE,password VARCHAR(255) NOT NULL,role ENUM('admin','kader') NOT NULL DEFAULT 'kader',status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE peserta(id INT AUTO_INCREMENT PRIMARY KEY,kode VARCHAR(30) NOT NULL UNIQUE,nama VARCHAR(150) NOT NULL,kategori ENUM('balita','lansia') NOT NULL,jenis_kelamin ENUM('L','P') NOT NULL DEFAULT 'L',tanggal_lahir DATE NULL,nik VARCHAR(16) NULL,alamat TEXT NULL,telepon VARCHAR(30) NULL,status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(kategori),INDEX(nama)) ENGINE=InnoDB;
CREATE TABLE jadwal(id INT AUTO_INCREMENT PRIMARY KEY,nama_kegiatan VARCHAR(160) NOT NULL,kategori ENUM('balita','lansia','gabungan') NOT NULL,tanggal DATE NOT NULL,waktu TIME NULL,lokasi VARCHAR(180) NULL,keterangan TEXT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE kunjungan(id INT AUTO_INCREMENT PRIMARY KEY,peserta_id INT NOT NULL,tanggal_kunjungan DATE NOT NULL,catatan TEXT NULL,user_id INT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,CONSTRAINT fk_kunjungan_peserta FOREIGN KEY(peserta_id) REFERENCES peserta(id),CONSTRAINT fk_kunjungan_user FOREIGN KEY(user_id) REFERENCES users(id),INDEX(tanggal_kunjungan)) ENGINE=InnoDB;
CREATE TABLE pemeriksaan_balita(id INT AUTO_INCREMENT PRIMARY KEY,kunjungan_id INT NOT NULL UNIQUE,peserta_id INT NOT NULL,tanggal_periksa DATE NOT NULL,berat_kg DECIMAL(5,2) NULL,tinggi_cm DECIMAL(5,2) NULL,lingkar_kepala_cm DECIMAL(5,2) NULL,lila_cm DECIMAL(5,2) NULL,catatan TEXT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(kunjungan_id) REFERENCES kunjungan(id),FOREIGN KEY(peserta_id) REFERENCES peserta(id),INDEX(peserta_id,tanggal_periksa)) ENGINE=InnoDB;
CREATE TABLE pemeriksaan_lansia(id INT AUTO_INCREMENT PRIMARY KEY,kunjungan_id INT NOT NULL UNIQUE,peserta_id INT NOT NULL,tanggal_periksa DATE NOT NULL,berat_kg DECIMAL(5,2) NULL,tekanan_sistolik SMALLINT NULL,tekanan_diastolik SMALLINT NULL,gula_darah SMALLINT NULL,keluhan VARCHAR(255) NULL,catatan TEXT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(kunjungan_id) REFERENCES kunjungan(id),FOREIGN KEY(peserta_id) REFERENCES peserta(id),INDEX(peserta_id,tanggal_periksa)) ENGINE=InnoDB;
CREATE TABLE activity_logs(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NULL,action VARCHAR(100) NOT NULL,detail TEXT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL) ENGINE=InnoDB;
INSERT INTO users(nama,username,password,role) VALUES
('Administrator Posyandu','admin','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin'),
('Kader Posyandu','kader','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','kader');
INSERT INTO jadwal(nama_kegiatan,kategori,tanggal,waktu,lokasi,keterangan) VALUES
('Posyandu Balita Bulanan','balita',DATE_ADD(CURDATE(),INTERVAL 5 DAY),'08:00:00','Balai Posyandu','Penimbangan dan pemeriksaan rutin'),
('Posyandu Lansia Bulanan','lansia',DATE_ADD(CURDATE(),INTERVAL 8 DAY),'09:00:00','Balai Posyandu','Pemeriksaan kesehatan lansia'),
('Layanan Posyandu Terpadu','gabungan',DATE_ADD(CURDATE(),INTERVAL 15 DAY),'08:00:00','Balai RW','Kegiatan gabungan');
