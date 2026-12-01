# Simulasi Pengajuan Cuti Mahasiswa

## Cara Menjalankan

Ikuti langkah-langkah berikut setelah mengunduh atau menyalin project.

### 1. Siapkan kebutuhan

- PHP **8.2 atau lebih baru** beserta ekstensi yang dibutuhkan Laravel.
- Composer.
- MySQL atau MariaDB (contohnya dari XAMPP).
- Node.js dan npm, untuk membangun aset antarmuka.

Jalankan MySQL dari XAMPP Control Panel sebelum melanjutkan.

### 2. Buat dan isi dua database

Project ini menggunakan **dua database MySQL**: `db_siakad` dan `db_unit_fasilitas`. Sebelum mengatur `.env` atau menjalankan aplikasi, impor file [`db.sql`](db.sql) satu kali ke server MySQL.

Cara paling mudah menggunakan phpMyAdmin:

1. Buka `http://localhost/phpmyadmin`.
2. Pilih tab **Import**.
3. Pilih file `db.sql` dari folder utama project.
4. Klik **Import** atau **Go**.

File SQL tersebut membuat kedua database, tabel, serta data awal yang dibutuhkan aplikasi. Pastikan proses import berhasil dan database `db_siakad` serta `db_unit_fasilitas` terlihat di phpMyAdmin. Alternatifnya, jalankan `db.sql` melalui klien MySQL.

### 3. Masuk ke folder project

Buka terminal di folder yang berisi `artisan`, `composer.json`, dan `db.sql`:

```bash
cd simulasi-cuti
```

Jika terminal sudah berada di folder tersebut, langkah ini tidak perlu diulang.

### 4. Pasang dependency PHP

```bash
composer install
```

### 5. Buat file konfigurasi `.env`

Project yang diunduh hanya menyertakan `.env.example` sebagai **template konfigurasi**. Ini normal: `.env` berisi pengaturan lokal mesin masing-masing dan umumnya tidak dibagikan. Salin template tersebut:

**Windows PowerShell:**

```powershell
Copy-Item .env.example .env
```

**macOS/Linux/Git Bash:**

```bash
cp .env.example .env
```

Buka `.env` dan sesuaikan konfigurasi MySQL. Contoh default XAMPP (MySQL di `127.0.0.1:3306`, user `root`, tanpa password):

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_siakad
DB_USERNAME=root
DB_PASSWORD=
DB_UNIT_DATABASE=db_unit_fasilitas
```

Jika MySQL Anda memakai password atau port berbeda, ubah `DB_PASSWORD` atau `DB_PORT` sesuai konfigurasi lokal. Pastikan kedua nama database tetap cocok dengan yang dibuat oleh `db.sql`.

### 6. Buat application key Laravel

```bash
php artisan key:generate
```

Perintah ini mengisi `APP_KEY` di `.env`.

### 7. Pasang dependency frontend dan bangun aset

```bash
npm install
npm run build
```

### 8. Siapkan penyimpanan berkas

Berkas unggahan disimpan pada disk `public` Laravel di `storage/app/public`. Pastikan folder penyimpanan dapat ditulisi oleh PHP/web server. Pratinjau berkas pada halaman BAKK disajikan oleh endpoint aplikasi dan **tidak bergantung pada symlink `public/storage`**, sehingga clone baru tidak memerlukan symlink untuk menampilkan berkas.

Untuk integrasi lain yang mengakses file melalui URL `/storage/...`, buat symlink Laravel secara opsional:

```bash
php artisan storage:link
```

Perintah ini membuat `public/storage` menuju `storage/app/public`; jalankan dari root project setelah direktori `storage/app/public` tersedia. Di Windows, jika pembuatan symlink ditolak, jalankan terminal dengan izin yang sesuai atau gunakan Developer Mode. Pratinjau di BAKK tetap bekerja tanpa langkah opsional ini.

**Penting:** GitHub tidak menyimpan file unggahan lokal. Setelah clone baru, pratinjau akan tampil untuk berkas yang diunggah ke aplikasi tersebut. Catatan baris berkas di database saja tidak memulihkan file fisiknya; jika memindahkan database, salin juga file terkait dari `storage/app/public` pada instalasi lama.

### 9. Jalankan aplikasi

```bash
php artisan serve
```

Buka URL yang ditampilkan terminal, biasanya <http://127.0.0.1:8000>.

### Catatan database dan berkas

Data aplikasi dan data unit disimpan pada **dua database terpisah** sesuai `db.sql`; keduanya harus tersedia agar pemeriksaan pengajuan dapat berjalan. Jangan menjalankan `php artisan migrate` sebagai pengganti impor `db.sql`: struktur dan data awal project ini disediakan dalam file SQL tersebut. File unggahan disimpan di filesystem lokal (bukan di GitHub atau `db.sql`), di `storage/app/public/berkas`.

## Tentang Project

Aplikasi ini merupakan simulasi alur pengajuan cuti mahasiswa berbasis **Laravel 12**. Mahasiswa dapat melihat status akademik, menjalankan pemeriksaan persyaratan akademik dan tunggakan, mengajukan cuti, serta mengunggah berkas. Pengajuan kemudian dapat diproses oleh peran terkait, termasuk DPA/Jurusan dan BAKK. Aplikasi juga menyediakan simulasi data dan pembuatan surat.

### Database

- **`db_siakad`** menyimpan data mahasiswa, pengajuan cuti, berkas, dan pengaturan jurusan.
- **`db_unit_fasilitas`** menyimpan informasi tunggakan unit seperti perpustakaan, laboratorium, dan fakultas.

### Teknologi

- Laravel 12 dan PHP 8.2+.
- MySQL/MariaDB.
- Blade, Tailwind CSS 4, dan Vite.
- DomPDF untuk dokumen PDF.

### Pengujian

Jalankan suite pengujian Laravel dengan:

```bash
php artisan test
```