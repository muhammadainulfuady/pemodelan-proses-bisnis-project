<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

if (currentUser()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$dbError = '';

try {
    $db = getDb();
} catch (Throwable $e) {
    $db = null;
    $dbError = 'Koneksi MySQL belum aktif. Jalankan layanan MySQL pada Laragon (port 3306), lalu muat ulang halaman ini.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $db instanceof PDO) {
    verifyCsrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Masukkan username dan kata sandi terlebih dahulu.';
    } else {
        $stmt = $db->prepare('SELECT id, username, password_hash, nama_lengkap, email, role FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            unset($user['password_hash']);
            $_SESSION['user'] = $user;
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Username atau kata sandi tidak sesuai.';
    }
}

renderLayoutHeader('Masuk Portal', null);
?>
<section class="login-grid" aria-labelledby="login-heading">
  <div class="card card-login">
    <h1 id="login-heading">Portal Layanan Cuti Kuliah (To-Be)</h1>
    <p class="lead-text">Masuk sesuai peran Anda pada alur proses bisnis pengajuan cuti kuliah (BSS) hingga aktif kuliah kembali.</p>

    <?php if ($dbError !== ''): ?>
      <div class="alert alert-err" role="alert">
        <strong>Koneksi Database Diperlukan:</strong> <?= e($dbError) ?>
      </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="alert alert-err" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="index.php" class="stack-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

      <div class="field">
        <label for="username">Username (NIM / NIP / Kode Akun)</label>
        <input type="text" id="username" name="username" autocomplete="username" placeholder="Contoh: mhs01" required>
      </div>

      <div class="field">
        <label for="password">Kata Sandi</label>
        <input type="password" id="password" name="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
      </div>

      <button type="submit" class="btn btn-primary btn-block" <?= $db === null ? 'disabled' : '' ?>>
        Masuk ke Ruang Kerja
      </button>
    </form>
  </div>

  <aside class="card card-surface" aria-labelledby="demo-heading">
    <h2 id="demo-heading">Akun Simulasi 6 Lane BPMN</h2>
    <p class="helper-text">Gunakan akun uji berikut untuk menguji setiap peran pada diagram <strong>Layanan Cuti Kuliah (To-Be)</strong>. Kata sandi seluruh akun simulasi: <code>demo123</code>.</p>

    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Peran (Lane)</th>
            <th>Username</th>
            <th>Skenario Uji</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Mahasiswa</td>
            <td><code>mhs01</code></td>
            <td>Semester 5, ada denda Perpus &amp; Lab</td>
            <td><button type="button" class="btn btn-sm btn-secondary js-fill-login" data-user="mhs01">Isi Form</button></td>
          </tr>
          <tr>
            <td>Mahasiswa</td>
            <td><code>mhs02</code></td>
            <td>Semester 1 (uji gagal 5 syarat awal)</td>
            <td><button type="button" class="btn btn-sm btn-secondary js-fill-login" data-user="mhs02">Isi Form</button></td>
          </tr>
          <tr>
            <td>Mahasiswa</td>
            <td><code>mhs03</code></td>
            <td>Semester 6, bebas tanggungan</td>
            <td><button type="button" class="btn btn-sm btn-secondary js-fill-login" data-user="mhs03">Isi Form</button></td>
          </tr>
          <tr>
            <td>Jurusan/Prodi (DPA)</td>
            <td><code>dpa01</code></td>
            <td>Persetujuan digital DPA</td>
            <td><button type="button" class="btn btn-sm btn-secondary js-fill-login" data-user="dpa01">Isi Form</button></td>
          </tr>
          <tr>
            <td>Perpus, Lab &amp; Fakultas</td>
            <td><code>perpus01</code></td>
            <td>Perbarui status tanggungan</td>
            <td><button type="button" class="btn btn-sm btn-secondary js-fill-login" data-user="perpus01">Isi Form</button></td>
          </tr>
          <tr>
            <td>Keuangan</td>
            <td><code>keuangan01</code></td>
            <td>Terbitkan tagihan perubahan SPP</td>
            <td><button type="button" class="btn btn-sm btn-secondary js-fill-login" data-user="keuangan01">Isi Form</button></td>
          </tr>
          <tr>
            <td>Petugas BAKK</td>
            <td><code>bakk01</code></td>
            <td>Periksa berkas digital satu pintu</td>
            <td><button type="button" class="btn btn-sm btn-secondary js-fill-login" data-user="bakk01">Isi Form</button></td>
          </tr>
          <tr>
            <td>Sistem SIAKAD (Admin)</td>
            <td><code>siakad01</code></td>
            <td>Atur 5 syarat, TTD pejabat &amp; log email</td>
            <td><button type="button" class="btn btn-sm btn-secondary js-fill-login" data-user="siakad01">Isi Form</button></td>
          </tr>
        </tbody>
      </table>
    </div>
  </aside>
</section>
<?php
renderLayoutFooter();
