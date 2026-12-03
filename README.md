# Sistem Layanan Pengajuan Cuti Kuliah dan Aktif Kembali UTM (To-Be)

Aplikasi web berbasis **Laravel** (PHP 8.2+, MySQL/MariaDB, Blade, Tailwind CSS, Alpine.js) yang mengimplementasikan alur BPMN To-Be **Layanan Pengajuan Cuti Kuliah dan Aktif Kembali Universitas Trunojoyo Madura (UTM)**.

## Arsitektur & Alur Proses (BPMN To-Be)

1. **Validasi Kelayakan Otomatis (Real-time):** Memeriksa secara paralel status akademik semester berjalan (`Aktif`) dan kuota maksimal riwayat cuti (maksimal 2 semester) dari `mahasiswa_profiles`.
2. **Pengajuan Online & Unggah Dokumen:** Mahasiswa mengisi formulir cuti online dan mengunggah **Dokumen Izin Orang Tua (PDF)** dengan validasi MIME `application/pdf` dan batas ukuran 2 MB.
3. **Persetujuan Digital Paralel:** Pengajuan masuk secara bersamaan ke dashboard `dpa`, `kaprodi`, dan `dekan`. Penolakan oleh salah satu pihak langsung mengubah status menjadi `ditolak_fakultas`; persetujuan ketiganya memicu pengecekan tanggungan unit otomatis.
4. **Pengecekan Bebas Tanggungan Unit (Loop):** Memeriksa 3 unit terintegrasi (`perpustakaan`, `laboratorium`, `fakultas`) pada tabel `tanggungan_units`. Mahasiswa dapat menekan **Cek Ulang Tanggungan** hingga ketiga unit bebas, yang otomatis menerbitkan **Virtual Account SPP 25%**.
5. **Pembayaran VA SPP 25% & Verifikasi Host-to-Host:** Verifikasi pelunasan melalui Simulator Payment Gateway Bank Mitra otomatis mengubah status akademik mahasiswa menjadi `Cuti` dan membuat **Draf Surat Cuti Digital**.
6. **Pengesahan TTE Kepala BAKK & Distribusi Digital:** Kepala BAKK mengesahkan draf dengan TTE (hash SHA-256 + QR Code verifikasi publik `/verifikasi-tte/{hash}`), lalu sistem otomatis mengarsipkan dokumen ke `arsip_surat_cutis`, mencatat tembusan digital ke fakultas, dan menerbitkan **Surat Cuti Resmi (PDF + TTE)** di portal mahasiswa.
7. **Pengaktifan Kembali & KRS Online:** Mahasiswa berstatus `Cuti` dapat mengaktifkan toggle simulasi **Masa Cuti Selesai**, mengajukan Aktif Kembali Online, melunasi **VA SPP Semester Aktif** via Bank Mitra, sehingga status otomatis kembali `Aktif` dan menu **KRS Online** terbuka.

## Instalasi & Menjalankan Aplikasi

```bash
# 1. Instal dependensi PHP dan frontend
composer install
npm install
npm run build

# 2. Konfigurasi .env (MySQL database: siakad_cuti) dan generate app key
php artisan key:generate
php artisan storage:link

# 3. Instalasi Fresh (data master minimal + 1 akun per role)
php artisan migrate:fresh --seed

# 4. (Opsional) Muat skenario uji lengkap (Mahasiswa A, B, C, D)
php artisan db:seed --class=TestingSeeder

# 5. Jalankan server pengembangan (mode cepat dengan OPcache di Windows)
.\start.bat
# atau standar Laravel:
php artisan serve
```

## Daftar Akun

Kata sandi seluruh akun default adalah: `password`

### 1. Akun Fresh Seeder (`DatabaseSeeder` / `FreshSeeder`)

| Role | Nama | Email | Password |
| :--- | :--- | :--- | :--- |
| `admin_siakad` | Administrator SIAKAD UTM | `admin@utm.ac.id` | `password` |
| `kepala_bakk` | Dra. Sri Wahyuni, M.Si. | `bakk@utm.ac.id` | `password` |
| `dekan` | Prof. Dr. Ir. Arif Muntasa, S.Si., M.T. | `dekan.ft@utm.ac.id` | `password` |
| `kaprodi` | Dr. Fika Hastarita Rachman, S.T., M.Eng. | `kaprodi.tif@utm.ac.id` | `password` |
| `dpa` | Rika Yunitarini, S.T., M.T. | `dpa.tif@utm.ac.id` | `password` |
| `mahasiswa` | Ahmad Fauzi (akun bersih) | `mahasiswa@utm.ac.id` | `password` |

### 2. Akun Skenario Uji (`TestingSeeder`)

Jalankan `php artisan db:seed --class=TestingSeeder` untuk menambahkan akun skenario pengujian berikut:

| Skenario | Nama / NIM | Email | Password | Kondisi Data |
| :--- | :--- | :--- | :--- | :--- |
| **Mahasiswa A** | Aulia Rahman (`240411100001`) | `mahasiswa.a@utm.ac.id` | `password` | Status `Aktif`, kuota cuti `0/2`, bebas tanggungan (uji *happy path* lengkap). |
| **Mahasiswa B** | Bima Sakti (`220411100002`) | `mahasiswa.b@utm.ac.id` | `password` | Status `Aktif`, kuota cuti habis `2/2` (uji penolakan otomatis awal). |
| **Mahasiswa C** | Citra Dewi Lestari (`240411100003`) | `mahasiswa.c@utm.ac.id` | `password` | Status `Aktif`, memiliki tanggungan aktif di **Perpustakaan** & **Laboratorium** (uji *loop* bebas tanggungan). |
| **Mahasiswa D** | Dimas Pratama (`230411100004`) | `mahasiswa.d@utm.ac.id` | `password` | Status `Cuti`, Surat Cuti TTE (`0001/UN46.1/KM/CUTI/2026`) sudah terbit (uji alur **Aktif Kembali & KRS Online**). |

## Pengujian Otomatis

```bash
php artisan test
```
