# Sistem Layanan Pengajuan Cuti Kuliah dan Aktif Kembali UTM (To-Be)

Aplikasi web berbasis **Laravel** (PHP 8.2+, MySQL/MariaDB, Blade, Tailwind CSS, Alpine.js) yang mengimplementasikan alur BPMN To-Be **Layanan Pengajuan Cuti Kuliah dan Aktif Kembali Universitas Trunojoyo Madura (UTM)**.

---

## Prasyarat Sistem

Pastikan perangkat sudah terpasang aplikasi berikut sebelum menjalankan proyek:

1. **PHP >= 8.2** (beserta ekstensi standar Laravel: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd` atau `dom`).
2. **Composer** (manajer paket PHP).
3. **Node.js >= 18 & NPM** (untuk kompilasi aset CSS dan JavaScript via Vite).
4. **MySQL atau MariaDB** (bisa menggunakan Laragon, XAMPP, atau MySQL Server mandiri).
5. **Git** (opsional, untuk melakukan clone dari GitHub).

---

## Panduan Lengkap Menjalankan Website (Dari Clone hingga Jalan)

### 1. Clone Repository dan Masuk ke Folder Proyek

Jika mengambil dari GitHub (sesuaikan nama branch jika menggunakan branch khusus):

```bash
git clone -b cuti-utm-tobe https://github.com/muhammadainulfuady/pemodelan-proses-bisnis-project.git
cd pemodelan-proses-bisnis-project
```

*(Catatan: Jika repository berisi seluruh folder proyek `UAS2`, masuk terlebih dahulu ke subfolder aplikasi dengan `cd siakad-cuti`.)*

### 2. Instal Dependensi PHP dan Frontend

Jalankan perintah berikut di terminal / PowerShell:

```bash
composer install
npm install
npm run build
```

### 3. Siapkan File Konfigurasi `.env`

Salin file `.env.example` menjadi `.env`:

- **Windows (PowerShell / CMD):**
  ```powershell
  copy .env.example .env
  ```
- **Linux / macOS / Git Bash:**
  ```bash
  cp .env.example .env
  ```

Secara bawaan, `.env.example` sudah dikonfigurasi untuk MySQL lokal berikut (sesuaikan `DB_USERNAME` dan `DB_PASSWORD` apabila MySQL kamu memakai kata sandi):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siakad_cuti
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Buat Database MySQL

Hidupkan layanan MySQL (di Laragon / XAMPP), lalu buat database kosong bernama `siakad_cuti` melalui phpMyAdmin, HeidiSQL, atau lewat terminal:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS siakad_cuti CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 5. Generate App Key, Storage Link, Migrasi, dan Seeder Data

Jalankan perintah berikut secara berurutan:

```bash
# Buat kunci enkripsi aplikasi dan tautan folder dokumen publik
php artisan key:generate
php artisan storage:link

# Buat seluruh tabel database + isi akun dasar tiap role (Fresh Seeder)
php artisan migrate:fresh --seed

# Isi data skenario pengujian lengkap (Mahasiswa A, B, C, dan D)
php artisan db:seed --class=TestingSeeder
```

### 6. Jalankan Server Website

- **Cara Cepat di Windows (Direkomendasikan - mengaktifkan OPcache agar halaman responsif):**
  ```powershell
  .\start.bat
  ```
- **Cara Standar Laravel (Semua OS):**
  ```bash
  php artisan serve
  ```

Setelah server aktif, buka browser dan akses:

```text
http://127.0.0.1:8000
```

---

## Cara Menggunakan Aplikasi di Browser

1. Saat membuka `http://127.0.0.1:8000`, halaman utama menyediakan **Pemilih Peran 1-Klik**. Cukup klik kartu aktor yang ingin dicoba (Mahasiswa A/B/C/D, DPA, Kaprodi, Dekan, Kepala BAKK, atau Admin SIAKAD) tanpa perlu mengetik email dan password berulang kali.
2. Saat sudah masuk, kamu juga bisa berpindah peran kapan saja melalui dropdown **Ganti Peran Cepat** di pojok kanan atas halaman.
3. Jika ingin mencoba login manual menggunakan email dan kata sandi, klik tombol **Masuk Manual (Email)** di pojok kanan atas halaman awal (`/login`).

---

## Daftar Akun Login Manual

Kata sandi untuk seluruh akun bawaan adalah: `password`

### 1. Akun Utama (`DatabaseSeeder` / `FreshSeeder`)

| Role | Nama | Email | Password |
| :--- | :--- | :--- | :--- |
| `admin_siakad` | Administrator SIAKAD UTM | `admin@utm.ac.id` | `password` |
| `kepala_bakk` | Dra. Sri Wahyuni, M.Si. | `bakk@utm.ac.id` | `password` |
| `dekan` | Prof. Dr. Ir. Arif Muntasa, S.Si., M.T. | `dekan.ft@utm.ac.id` | `password` |
| `kaprodi` | Dr. Fika Hastarita Rachman, S.T., M.Eng. | `kaprodi.tif@utm.ac.id` | `password` |
| `dpa` | Rika Yunitarini, S.T., M.T. | `dpa.tif@utm.ac.id` | `password` |
| `mahasiswa` | Ahmad Fauzi (akun bersih) | `mahasiswa@utm.ac.id` | `password` |

### 2. Akun Skenario Uji (`TestingSeeder`)

| Skenario | Nama / NIM | Email | Password | Kondisi Data |
| :--- | :--- | :--- | :--- | :--- |
| **Mahasiswa A** | Aulia Rahman (`240411100001`) | `mahasiswa.a@utm.ac.id` | `password` | Status `Aktif`, kuota cuti `0/2`, bebas tanggungan (siap uji alur normal dari awal sampai terbit SK TTE). |
| **Mahasiswa B** | Bima Sakti (`220411100002`) | `mahasiswa.b@utm.ac.id` | `password` | Status `Aktif`, kuota cuti habis `2/2` (uji penolakan otomatis saat validasi awal). |
| **Mahasiswa C** | Citra Dewi Lestari (`240411100003`) | `mahasiswa.c@utm.ac.id` | `password` | Status `Aktif`, memiliki tanggungan di Perpustakaan dan Laboratorium (uji loop cek bebas tanggungan). |
| **Mahasiswa D** | Dimas Pratama (`230411100004`) | `mahasiswa.d@utm.ac.id` | `password` | Status `Cuti`, Surat Cuti TTE sudah terbit (siap uji alur Aktif Kembali Online, VA SPP Aktif, dan KRS Online). |

---

## Ringkasan Alur Proses Bisnis (BPMN To-Be)

1. **Validasi Kelayakan Otomatis:** Mengecek secara paralel status semester berjalan (`Aktif`) dan sisa kuota cuti (maksimal 2 semester).
2. **Pengajuan Online & Unggah Dokumen:** Mahasiswa mengisi formulir cuti online dan mengunggah Surat Izin Orang Tua berformat PDF (maksimal 2 MB).
3. **Persetujuan Digital Paralel:** Pengajuan masuk serentak ke dashboard `dpa`, `kaprodi`, dan `dekan`. Jika salah satu menolak, status menjadi `Ditolak Fakultas`; jika ketiganya menyetujui, lanjut otomatis ke pengecekan tanggungan.
4. **Pengecekan Bebas Tanggungan Otomatis (Loop):** Sistem memeriksa unit Perpustakaan, Laboratorium, dan Fakultas. Jika semua bebas, sistem otomatis menerbitkan **Virtual Account (VA) SPP 25%**.
5. **Pembayaran VA SPP 25% (Host-to-Host):** Pelunasan disimulasikan melalui fitur Simulator Bank Mitra, lalu status mahasiswa otomatis berubah menjadi `Cuti` dan sistem membuat **Draf Surat Cuti Digital**.
6. **Pengesahan TTE Kepala BAKK & Distribusi Digital:** Kepala BAKK mengesahkan draf dengan TTE (SHA-256 + QR Code verifikasi publik), dokumen diarsipkan, tembusan dikirim ke fakultas, dan **Surat Cuti Resmi (PDF + TTE)** siap diunduh mahasiswa.
7. **Pengaktifan Kembali & KRS Online:** Setelah masa cuti selesai, mahasiswa mengajukan Aktif Kembali Online, melunasi **VA SPP Semester Aktif**, status kembali `Aktif` secara otomatis, dan menu **KRS Online** terbuka kembali.

---

## Pengujian Otomatis & Reset Data

- Menjalankan seluruh pengujian fitur otomatis (PHPUnit):
  ```bash
  php artisan test
  ```
- Mereset ulang seluruh isi database kembali ke kondisi awal skenario uji:
  ```bash
  php artisan migrate:fresh --seed
  php artisan db:seed --class=TestingSeeder
  ```
