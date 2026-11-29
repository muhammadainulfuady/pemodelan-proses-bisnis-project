CREATE DATABASE IF NOT EXISTS db_layanan_cuti_tobe
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_layanan_cuti_tobe;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  nama_lengkap VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL,
  role ENUM('mahasiswa', 'perpus_lab', 'admin_siakad', 'bakk', 'dpa', 'keuangan') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mahasiswa_profiles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  nim VARCHAR(30) NOT NULL UNIQUE,
  prodi VARCHAR(100) NOT NULL,
  fakultas VARCHAR(100) NOT NULL,
  semester_berjalan INT NOT NULL DEFAULT 1,
  status_akademik ENUM('AKTIF', 'CUTI', 'SKORSING', 'LULUS') NOT NULL DEFAULT 'AKTIF',
  kuota_cuti_terpakai INT NOT NULL DEFAULT 0,
  kuota_cuti_maks INT NOT NULL DEFAULT 2,
  dpa_user_id INT NOT NULL,
  CONSTRAINT fk_mhs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_mhs_dpa FOREIGN KEY (dpa_user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS konfigurasi_syarat_cuti (
  id INT AUTO_INCREMENT PRIMARY KEY,
  min_semester INT NOT NULL DEFAULT 2,
  maks_cuti_kumulatif INT NOT NULL DEFAULT 2,
  periode_cuti_dibuka TINYINT(1) NOT NULL DEFAULT 1,
  nama_periode_aktif VARCHAR(80) NOT NULL DEFAULT 'Semester Genap 2026/2027',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS data_lab_perpustakaan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mahasiswa_id INT NOT NULL,
  sumber_unit ENUM('Perpustakaan', 'Laboratorium', 'Fakultas') NOT NULL,
  jenis_tanggungan VARCHAR(180) NOT NULL,
  nominal_denda INT NOT NULL DEFAULT 0,
  status ENUM('BELUM_LUNAS', 'LUNAS') NOT NULL DEFAULT 'BELUM_LUNAS',
  updated_by INT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_tanggungan_mhs FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_tanggungan_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS data_ttd_pejabat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jabatan ENUM('Kepala BAK', 'Ketua Jurusan/Prodi') NOT NULL,
  nama_pejabat VARCHAR(120) NOT NULL,
  nip VARCHAR(40) NOT NULL,
  kode_tte VARCHAR(60) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pengajuan_cuti (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_pengajuan VARCHAR(32) NOT NULL UNIQUE,
  mahasiswa_id INT NOT NULL,
  semester_cuti VARCHAR(60) NOT NULL,
  jumlah_semester INT NOT NULL DEFAULT 1,
  alasan_cuti TEXT NOT NULL,
  email_tujuan VARCHAR(120) NOT NULL,
  status_proses ENUM(
    'VALIDASI_AWAL',
    'DITOLAK_SYARAT',
    'PROSES_PARALEL',
    'DITOLAK_DPA',
    'MENUNGGU_BAKK',
    'REVISI_BERKAS',
    'PENERBITAN_SURAT',
    'CUTI_AKTIF',
    'SIAP_AKTIF_KEMBALI',
    'PENGAJUAN_AKTIF',
    'REVISI_AKTIF',
    'SELESAI'
  ) NOT NULL DEFAULT 'VALIDASI_AWAL',
  hasil_5_syarat_json TEXT NULL,
  status_dpa ENUM('MENUNGGU', 'DISETUJUI', 'DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
  catatan_dpa TEXT NULL,
  dpa_decided_at DATETIME NULL,
  status_tanggungan ENUM('MENUNGGU_CEK', 'ADA_TANGGUNGAN', 'SELESAI') NOT NULL DEFAULT 'MENUNGGU_CEK',
  status_spp ENUM('MENUNGGU_TAGIHAN', 'BELUM_BAYAR', 'LUNAS') NOT NULL DEFAULT 'MENUNGGU_TAGIHAN',
  nominal_tagihan_spp INT NOT NULL DEFAULT 0,
  nominal_terbayar INT NOT NULL DEFAULT 0,
  kode_pembayaran VARCHAR(50) NULL,
  status_bakk ENUM('MENUNGGU', 'KURANG_BERKAS', 'LENGKAP') NOT NULL DEFAULT 'MENUNGGU',
  catatan_bakk TEXT NULL,
  bakk_verified_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_pengajuan_mhs FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS berkas_pengajuan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pengajuan_id INT NOT NULL,
  nama_dokumen VARCHAR(150) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  versi INT NOT NULL DEFAULT 1,
  status_valid ENUM('MENUNGGU', 'VALID', 'PERLU_REVISI') NOT NULL DEFAULT 'MENUNGGU',
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_berkas_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_cuti(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pengajuan_aktif_kembali (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pengajuan_cuti_id INT NOT NULL UNIQUE,
  mahasiswa_id INT NOT NULL,
  semester_aktif_tujuan VARCHAR(60) NOT NULL,
  rencana_krs TEXT NOT NULL,
  jumlah_sks_rencana INT NOT NULL DEFAULT 0,
  catatan_perbaikan TEXT NULL,
  status_validasi_krs ENUM('MENUNGGU', 'VALID', 'TIDAK_VALID') NOT NULL DEFAULT 'MENUNGGU',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_aktif_cuti FOREIGN KEY (pengajuan_cuti_id) REFERENCES pengajuan_cuti(id) ON DELETE CASCADE,
  CONSTRAINT fk_aktif_mhs FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS surat_elektronik (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pengajuan_cuti_id INT NOT NULL,
  jenis_surat ENUM('SURAT_CUTI', 'SURAT_AKTIF_KULIAH') NOT NULL,
  nomor_surat VARCHAR(80) NOT NULL UNIQUE,
  tanggal_terbit DATE NOT NULL,
  ttd_bak_id INT NOT NULL,
  ttd_jurusan_id INT NOT NULL,
  token_verifikasi_qr VARCHAR(80) NOT NULL,
  dikirim_email_at DATETIME NOT NULL,
  CONSTRAINT fk_surat_pengajuan FOREIGN KEY (pengajuan_cuti_id) REFERENCES pengajuan_cuti(id) ON DELETE CASCADE,
  CONSTRAINT fk_surat_ttd_bak FOREIGN KEY (ttd_bak_id) REFERENCES data_ttd_pejabat(id),
  CONSTRAINT fk_surat_ttd_jur FOREIGN KEY (ttd_jurusan_id) REFERENCES data_ttd_pejabat(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifikasi_dan_email (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  pengajuan_id INT NULL,
  kanal ENUM('PORTAL', 'EMAIL_SIMULASI') NOT NULL DEFAULT 'PORTAL',
  judul VARCHAR(160) NOT NULL,
  pesan TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_notif_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_cuti(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS process_audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pengajuan_id INT NOT NULL,
  node_bpmn VARCHAR(160) NOT NULL,
  lane_aktor VARCHAR(60) NOT NULL,
  actor_user_id INT NULL,
  aksi VARCHAR(100) NOT NULL,
  keterangan TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_cuti(id) ON DELETE CASCADE,
  CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO users (id, username, password_hash, nama_lengkap, email, role) VALUES
(1, 'mhs01', '$2y$10$Zo4sjohaTcZxvONGjn1n5uFj4KqIMNIFUR.7BZNqmkKCCT3W7VH.C', 'Mahasiswa Uji 1 (Ada Tanggungan)', 'mhs01@kampus.ac.id', 'mahasiswa'),
(2, 'mhs02', '$2y$10$Zo4sjohaTcZxvONGjn1n5uFj4KqIMNIFUR.7BZNqmkKCCT3W7VH.C', 'Mahasiswa Uji 2 (Semester 1 / Gagal Syarat)', 'mhs02@kampus.ac.id', 'mahasiswa'),
(3, 'mhs03', '$2y$10$Zo4sjohaTcZxvONGjn1n5uFj4KqIMNIFUR.7BZNqmkKCCT3W7VH.C', 'Mahasiswa Uji 3 (Bebas Tanggungan)', 'mhs03@kampus.ac.id', 'mahasiswa'),
(4, 'dpa01', '$2y$10$Zo4sjohaTcZxvONGjn1n5uFj4KqIMNIFUR.7BZNqmkKCCT3W7VH.C', 'Dosen Wali Uji, M.Kom.', 'dpa01@kampus.ac.id', 'dpa'),
(5, 'perpus01', '$2y$10$Zo4sjohaTcZxvONGjn1n5uFj4KqIMNIFUR.7BZNqmkKCCT3W7VH.C', 'Petugas Perpus & Lab Uji', 'perpus01@kampus.ac.id', 'perpus_lab'),
(6, 'keuangan01', '$2y$10$Zo4sjohaTcZxvONGjn1n5uFj4KqIMNIFUR.7BZNqmkKCCT3W7VH.C', 'Petugas Keuangan Uji', 'keuangan01@kampus.ac.id', 'keuangan'),
(7, 'bakk01', '$2y$10$Zo4sjohaTcZxvONGjn1n5uFj4KqIMNIFUR.7BZNqmkKCCT3W7VH.C', 'Petugas BAKK Uji', 'bakk01@kampus.ac.id', 'bakk'),
(8, 'siakad01', '$2y$10$Zo4sjohaTcZxvONGjn1n5uFj4KqIMNIFUR.7BZNqmkKCCT3W7VH.C', 'Administrator SIAKAD', 'siakad01@kampus.ac.id', 'admin_siakad')
ON DUPLICATE KEY UPDATE nama_lengkap = VALUES(nama_lengkap);

INSERT INTO mahasiswa_profiles (id, user_id, nim, prodi, fakultas, semester_berjalan, status_akademik, kuota_cuti_terpakai, kuota_cuti_maks, dpa_user_id) VALUES
(1, 1, '23051204001', 'Sistem Informasi', 'Fakultas Teknik', 5, 'AKTIF', 0, 2, 4),
(2, 2, '26051204002', 'Sistem Informasi', 'Fakultas Teknik', 1, 'AKTIF', 0, 2, 4),
(3, 3, '22051204003', 'Sistem Informasi', 'Fakultas Teknik', 6, 'AKTIF', 0, 2, 4)
ON DUPLICATE KEY UPDATE semester_berjalan = VALUES(semester_berjalan);

INSERT INTO konfigurasi_syarat_cuti (id, min_semester, maks_cuti_kumulatif, periode_cuti_dibuka, nama_periode_aktif) VALUES
(1, 2, 2, 1, 'Semester Genap 2026/2027')
ON DUPLICATE KEY UPDATE nama_periode_aktif = VALUES(nama_periode_aktif);

INSERT INTO data_lab_perpustakaan (id, mahasiswa_id, sumber_unit, jenis_tanggungan, nominal_denda, status) VALUES
(1, 1, 'Perpustakaan', 'Keterlambatan pengembalian 2 buku referensi', 25000, 'BELUM_LUNAS'),
(2, 1, 'Laboratorium', 'Peminjaman modul sensor praktikum', 0, 'BELUM_LUNAS')
ON DUPLICATE KEY UPDATE jenis_tanggungan = VALUES(jenis_tanggungan);

INSERT INTO data_ttd_pejabat (id, jabatan, nama_pejabat, nip, kode_tte, is_active) VALUES
(1, 'Kepala BAK', 'Drs. Hendra Wijaya, M.Si.', '197204151998031002', 'TTE-BAK-2026-01', 1),
(2, 'Ketua Jurusan/Prodi', 'Dr. Ratna Sari, S.Kom., M.T.', '198008122005012003', 'TTE-JUR-2026-01', 1)
ON DUPLICATE KEY UPDATE nama_pejabat = VALUES(nama_pejabat);
