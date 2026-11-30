-- ==========================================
-- DATABASE 1: db_siakad
-- ==========================================
CREATE DATABASE IF NOT EXISTS `db_siakad` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_siakad`;

CREATE TABLE IF NOT EXISTS `mahasiswa` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nim` VARCHAR(30) NOT NULL UNIQUE,
    `nama` VARCHAR(255) NOT NULL,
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

CREATE TABLE IF NOT EXISTS `pengajuan_cuti` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `mahasiswa_id` BIGINT UNSIGNED NOT NULL,
    `alasan` TEXT NOT NULL,
    `status` ENUM(
        'MENUNGGU_DPA',
        'DITOLAK_DPA',
        'UPLOAD_BERKAS',
        'MENUNGGU_BAKK',
        'REVISI_BERKAS',
        'DISETUJUI_CUTI',
        'SELESAI_AKTIF'
    ) NOT NULL DEFAULT 'MENUNGGU_DPA',
    `catatan_dpa` TEXT NULL,
    `catatan_bakk` TEXT NULL,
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

-- Data Awal db_siakad
INSERT IGNORE INTO `mahasiswa` (`id`, `nim`, `nama`, `prodi`, `fakultas`, `semester`, `status_akademik`, `total_sks`, `is_pelanggaran`, `jumlah_cuti`, `is_ukt_lunas`, `is_krs_aktif`) VALUES
(1, '240411100101', 'Raka Pratama', 'Teknik Informatika', 'Fakultas Teknik', 4, 'aktif', 72, 0, 0, 1, 1);

INSERT IGNORE INTO `pengaturan_jurusan` (`id`, `nama_pejabat`, `nip`, `jabatan`, `ttd_digital`) VALUES
(1, 'Dr. Hendra Wijaya, S.Kom., M.T.', '198204152008121002', 'Ketua Program Studi Teknik Informatika', NULL);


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

-- Data Awal db_unit_fasilitas (terhubung ke mahasiswa_id = 1 di db_siakad)
INSERT IGNORE INTO `tunggakan_unit` (`mahasiswa_id`, `tunggakan_perpus`, `tunggakan_lab`, `tunggakan_fakultas`) VALUES
(1, 0, 0, 0);