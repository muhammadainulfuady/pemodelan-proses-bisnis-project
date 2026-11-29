# Sistem Informasi Layanan Cuti Kuliah & Aktif Kuliah Kembali (To-Be)

Implementasi web dari pemodelan proses bisnis **Layanan Cuti Kuliah (To-Be sesuai laporan)** (`Pengajuan Cuti-to_be.bpm`) menggunakan **PHP Native, MySQL (Laragon), HTML5, CSS3, dan Vanilla JavaScript**.

## Cara Menjalankan di Lokal (Laragon + `php -S`)

1. Buka **Laragon** dan jalankan layanan **MySQL** (port `3306`, user `root`, password kosong).
2. Buka terminal di folder `pemodelan-proses-bisnis-project/`, lalu jalankan:
   ```bash
   php -S localhost:8000
   ```
3. Buka `http://localhost:8000` di browser.
   - Pada akses pertama, `config/database.php` otomatis membuat database `db_layanan_cuti_tobe` dan mengimpor data awal dari `database/schema_and_seed.sql` (atau Anda dapat mengimpor `database/schema_and_seed.sql` secara manual melalui HeidiSQL/phpMyAdmin).
4. Gunakan daftar **Akun Simulasi 6 Lane BPMN** di halaman login (kata sandi seluruh akun uji: `demo123`).
