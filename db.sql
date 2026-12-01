-- ==========================================
-- DATABASE 1: db_siakad
-- ==========================================
CREATE DATABASE IF NOT EXISTS `db_siakad` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_siakad`;

CREATE TABLE IF NOT EXISTS `mahasiswa` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nim` VARCHAR(30) NOT NULL UNIQUE,
    `nama` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL DEFAULT 'raka.pratama@student.univ.ac.id',
    `prodi` VARCHAR(150) NOT NULL DEFAULT 'Teknik Informatika',
    `fakultas` VARCHAR(150) NOT NULL DEFAULT 'Fakultas Teknik',
    `semester` TINYINT UNSIGNED NOT NULL DEFAULT 4,
    `status_akademik` ENUM('aktif', 'cuti') NOT NULL DEFAULT 'aktif',
    `total_sks` INT UNSIGNED NOT NULL DEFAULT 72,
    `is_pelanggaran` TINYINT(1) NOT NULL DEFAULT 0,
    `jumlah_cuti` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `is_ukt_lunas` TINYINT(1) NOT NULL DEFAULT 1,
    `is_krs_aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('mahasiswa', 'unit', 'keuangan', 'jurusan', 'bakk') NOT NULL DEFAULT 'mahasiswa',
    `mahasiswa_id` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_users_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `pengajuan_cuti` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `mahasiswa_id` BIGINT UNSIGNED NOT NULL,
    `semester_cuti` VARCHAR(100) NULL,
    `lama_cuti_semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `alasan` TEXT NOT NULL,
    `status` ENUM(
        'PROSES_PARALEL',
        'MENUNGGU_DPA',
        'DITOLAK_DPA',
        'UPLOAD_BERKAS',
        'MENUNGGU_BAKK',
        'REVISI_BERKAS',
        'DISETUJUI_CUTI',
        'SELESAI_AKTIF'
    ) NOT NULL DEFAULT 'PROSES_PARALEL',
    `dpa_status` ENUM('menunggu', 'disetujui', 'ditolak') NOT NULL DEFAULT 'menunggu',
    `unit_status` ENUM('menunggu', 'ada_tunggakan', 'selesai') NOT NULL DEFAULT 'menunggu',
    `keuangan_status` ENUM('menunggu_tagihan', 'menunggu_bayar', 'menunggu_verifikasi', 'perlu_bayar_ulang', 'lunas') NOT NULL DEFAULT 'menunggu_tagihan',
    `nominal_tagihan_spp` INT UNSIGNED NOT NULL DEFAULT 0,
    `simulasi_gagal_bayar` TINYINT(1) NOT NULL DEFAULT 0,
    `bukti_bayar_path` VARCHAR(255) NULL,
    `catatan_keuangan` TEXT NULL,
    `catatan_dpa` TEXT NULL,
    `catatan_bakk` TEXT NULL,
    `catatan_aktif` TEXT NULL,
    `cuti_berakhir_at` TIMESTAMP NULL,
    `nomor_surat_cuti` VARCHAR(100) NULL,
    `nomor_surat_aktif` VARCHAR(100) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pengajuan_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `berkas_cuti` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `pengajuan_cuti_id` BIGINT UNSIGNED NOT NULL,
    `jenis_berkas` VARCHAR(150) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `status_verifikasi` ENUM('menunggu', 'valid', 'perlu_revisi') NOT NULL DEFAULT 'menunggu',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_berkas_pengajuan` FOREIGN KEY (`pengajuan_cuti_id`) REFERENCES `pengajuan_cuti`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `pengaturan_jurusan` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nama_pejabat` VARCHAR(255) NOT NULL,
    `nip` VARCHAR(50) NOT NULL,
    `jabatan` VARCHAR(150) NOT NULL,
    `ttd_digital` LONGTEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS `pengaturan_bakk` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nama_pejabat` VARCHAR(255) NOT NULL,
    `nip` VARCHAR(50) NOT NULL,
    `jabatan` VARCHAR(150) NOT NULL,
    `ttd_digital` LONGTEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS `notifikasi_portal` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `mahasiswa_id` BIGINT UNSIGNED NOT NULL,
    `pengajuan_cuti_id` BIGINT UNSIGNED NULL,
    `judul` VARCHAR(255) NOT NULL,
    `pesan` TEXT NOT NULL,
    `tipe` ENUM('info', 'warning', 'error', 'success') NOT NULL DEFAULT 'info',
    `channel` ENUM('portal', 'portal_email') NOT NULL DEFAULT 'portal',
    `email_tujuan` VARCHAR(255) NULL,
    `lampiran_jenis` VARCHAR(20) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notifikasi_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_notifikasi_pengajuan` FOREIGN KEY (`pengajuan_cuti_id`) REFERENCES `pengajuan_cuti`(`id`) ON DELETE SET NULL
);

-- Data Awal db_siakad (Multi-Mahasiswa & Akun Role, password demo: password)
INSERT IGNORE INTO `mahasiswa` (`id`, `nim`, `nama`, `email`, `prodi`, `fakultas`, `semester`, `status_akademik`, `total_sks`, `is_pelanggaran`, `jumlah_cuti`, `is_ukt_lunas`, `is_krs_aktif`) VALUES
(1, '240411100101', 'Raka Pratama', 'raka.pratama@student.univ.ac.id', 'Teknik Informatika', 'Fakultas Teknik', 4, 'aktif', 72, 0, 0, 1, 1),
(2, '240411100102', 'Siti Aisyah', 'siti.aisyah@student.univ.ac.id', 'Sistem Informasi', 'Fakultas Teknik', 6, 'aktif', 98, 0, 0, 1, 1);

INSERT IGNORE INTO `users` (`id`, `name`, `email`, `password`, `role`, `mahasiswa_id`) VALUES
(1, 'Raka Pratama', 'raka.pratama@student.univ.ac.id', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa', 1),
(2, 'Siti Aisyah', 'siti.aisyah@student.univ.ac.id', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa', 2),
(3, 'Petugas Unit & Fasilitas', 'unit@siakad.ac.id', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'unit', NULL),
(4, 'Petugas Keuangan', 'keuangan@siakad.ac.id', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'keuangan', NULL),
(5, 'Dosen PA / Jurusan', 'jurusan@siakad.ac.id', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'jurusan', NULL),
(6, 'Petugas BAKK', 'bakk@siakad.ac.id', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bakk', NULL);

INSERT IGNORE INTO `pengaturan_jurusan` (`id`, `nama_pejabat`, `nip`, `jabatan`, `ttd_digital`) VALUES
(1, 'Dr. Hendra Wijaya, S.Kom., M.T.', '198204152008121002', 'Ketua Program Studi Teknik Informatika', NULL);

INSERT IGNORE INTO `pengaturan_bakk` (`id`, `nama_pejabat`, `nip`, `jabatan`, `ttd_digital`) VALUES
(1, 'Dra. Siti Rahmawati, M.Si.', '197908212005012001', 'Kepala Biro Administrasi Akademik & Kemahasiswaan (BAKK)', NULL);


-- ==========================================
-- DATABASE 2: db_unit_fasilitas
-- ==========================================
CREATE DATABASE IF NOT EXISTS `db_unit_fasilitas` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_unit_fasilitas`;

CREATE TABLE IF NOT EXISTS `tunggakan_unit` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `mahasiswa_id` BIGINT UNSIGNED NOT NULL UNIQUE,
    `tunggakan_perpus` TINYINT(1) NOT NULL DEFAULT 0,
    `tunggakan_lab` TINYINT(1) NOT NULL DEFAULT 0,
    `tunggakan_fakultas` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Data Awal db_unit_fasilitas (terhubung ke mahasiswa di db_siakad)
INSERT IGNORE INTO `tunggakan_unit` (`mahasiswa_id`, `tunggakan_perpus`, `tunggakan_lab`, `tunggakan_fakultas`) VALUES
(1, 0, 0, 0),
(2, 0, 0, 0);
