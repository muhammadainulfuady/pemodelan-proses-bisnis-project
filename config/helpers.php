<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $savePath = session_save_path();
    $canWriteSession = false;
    if ($savePath !== '' && is_dir($savePath)) {
        $probe = @fopen(rtrim($savePath, '/\\') . DIRECTORY_SEPARATOR . '.sess_probe_' . getmypid(), 'c');
        if ($probe !== false) {
            fclose($probe);
            @unlink(rtrim($savePath, '/\\') . DIRECTORY_SEPARATOR . '.sess_probe_' . getmypid());
            $canWriteSession = true;
        }
    }
    if (!$canWriteSession) {
        $fallbackDir = __DIR__ . '/../storage/sessions';
        if (!is_dir($fallbackDir)) {
            @mkdir($fallbackDir, 0755, true);
        }
        if (is_dir($fallbackDir)) {
            session_save_path($fallbackDir);
        }
    }
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatRupiah(int $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function formatTanggal(?string $datetime): string
{
    if (!$datetime) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return e($datetime);
    }
    return date('d/m/Y H:i', $ts);
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        exit('Permintaan ditolak karena token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): array
{
    $user = currentUser();
    if (!$user) {
        header('Location: index.php');
        exit;
    }
    return $user;
}

function requireRole(array $allowedRoles): array
{
    $user = requireLogin();
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        exit('Akses ditolak: peran Anda tidak berwenang membuka halaman ini.');
    }
    return $user;
}

function roleLabel(string $role): string
{
    $map = [
        'mahasiswa' => 'Mahasiswa',
        'perpus_lab' => 'Perpus, Lab & Fakultas',
        'admin_siakad' => 'Sistem SIAKAD (Admin)',
        'bakk' => 'Petugas BAKK',
        'dpa' => 'Jurusan/Prodi (DPA)',
        'keuangan' => 'Keuangan',
    ];
    return $map[$role] ?? $role;
}

function statusProsesInfo(string $status): array
{
    $map = [
        'VALIDASI_AWAL' => ['label' => 'Validasi 5 Syarat (SIAKAD)', 'tone' => 'auto'],
        'DITOLAK_SYARAT' => ['label' => 'Tidak Diperbolehkan Cuti', 'tone' => 'err'],
        'PROSES_PARALEL' => ['label' => 'Proses Paralel (DPA, Tanggungan, SPP)', 'tone' => 'warn'],
        'DITOLAK_DPA' => ['label' => 'Pengajuan Cuti Ditolak DPA', 'tone' => 'err'],
        'MENUNGGU_BAKK' => ['label' => 'Menunggu Pemeriksaan Berkas BAKK', 'tone' => 'warn'],
        'REVISI_BERKAS' => ['label' => 'Perlu Melengkapi Berkas', 'tone' => 'warn'],
        'PENERBITAN_SURAT' => ['label' => 'Penerbitan & e-Sign Surat Cuti', 'tone' => 'auto'],
        'CUTI_AKTIF' => ['label' => 'Masa Cuti Berlangsung (Timer)', 'tone' => 'auto'],
        'SIAP_AKTIF_KEMBALI' => ['label' => 'Siap Pengajuan Aktif Kembali', 'tone' => 'warn'],
        'PENGAJUAN_AKTIF' => ['label' => 'Validasi Aktif Kuliah', 'tone' => 'auto'],
        'REVISI_AKTIF' => ['label' => 'Perbaikan Data Aktif Kuliah', 'tone' => 'warn'],
        'SELESAI' => ['label' => 'Selesai (Status Akademik Aktif)', 'tone' => 'auto'],
    ];
    return $map[$status] ?? ['label' => $status, 'tone' => 'neutral'];
}

function uploadBerkasLampiran(array $file, string $prefix): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Berkas lampiran wajib diunggah.'];
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Ukuran berkas melebihi batas maksimal 5 MB.'];
    }

    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'error' => 'Format berkas harus PDF, JPG, atau PNG.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMime = ['application/pdf', 'image/jpeg', 'image/png'];
    if (!in_array($mime, $allowedMime, true)) {
        return ['ok' => false, 'error' => 'Tipe MIME berkas tidak valid.'];
    }

    $uploadDir = __DIR__ . '/../uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $safeName = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destPath = $uploadDir . '/' . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan berkas ke server.'];
    }

    return [
        'ok' => true,
        'file_path' => 'uploads/' . $safeName,
        'original_name' => basename((string) $file['name']),
    ];
}

function renderLayoutHeader(string $title, ?array $user, int $unreadCount = 0, string $activeNav = ''): void
{
    $safeTitle = e($title);
    echo "<!doctype html>\n";
    echo "<html lang=\"id\">\n<head>\n";
    echo "  <meta charset=\"utf-8\">\n";
    echo "  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n";
    echo "  <title>{$safeTitle} | SIAKAD Cuti To-Be</title>\n";
    echo "  <link rel=\"stylesheet\" href=\"assets/css/style.css\">\n";
    echo "</head>\n<body>\n";
    echo "<a href=\"#main-content\" class=\"skip-link\">Lewati ke konten utama</a>\n";
    if ($user) {
        $roleText = e(roleLabel($user['role']));
        $namaText = e($user['nama_lengkap']);
        echo "<header class=\"topbar\">\n";
        echo "  <div class=\"container topbar-inner\">\n";
        echo "    <div class=\"brand-block\">\n";
        echo "      <a href=\"dashboard.php\" class=\"brand-link\">SIAKAD Layanan Cuti</a>\n";
        echo "      <span class=\"role-tag\">{$roleText}</span>\n";
        echo "    </div>\n";
        echo "    <button type=\"button\" class=\"nav-toggle\" id=\"navToggle\" aria-expanded=\"false\" aria-controls=\"primaryNav\">Menu</button>\n";
        echo "    <nav id=\"primaryNav\" class=\"primary-nav\" aria-label=\"Navigasi utama\">\n";
        $dashClass = $activeNav === 'dashboard' ? 'nav-link is-active' : 'nav-link';
        echo "      <a href=\"dashboard.php\" class=\"{$dashClass}\">Ruang Kerja</a>\n";
        if ($user['role'] === 'mahasiswa') {
            $cutiClass = $activeNav === 'ajukan_cuti' ? 'nav-link is-active' : 'nav-link';
            echo "      <a href=\"ajukan_cuti.php\" class=\"{$cutiClass}\">Ajukan Cuti (BSS)</a>\n";
        }
        if ($user['role'] === 'admin_siakad') {
            $adminClass = $activeNav === 'admin' ? 'nav-link is-active' : 'nav-link';
            echo "      <a href=\"admin_siakad.php\" class=\"{$adminClass}\">Konfigurasi &amp; Log Email</a>\n";
        }
        $notifText = $unreadCount > 0 ? "Notifikasi ({$unreadCount})" : 'Notifikasi';
        echo "      <a href=\"dashboard.php#notifikasi-panel\" class=\"nav-link\">{$notifText}</a>\n";
        echo "      <span class=\"user-name\">{$namaText}</span>\n";
        echo "      <a href=\"logout.php\" class=\"nav-link nav-logout\">Keluar</a>\n";
        echo "    </nav>\n";
        echo "  </div>\n";
        echo "</header>\n";
    }
    echo "<main id=\"main-content\" class=\"container main-content\" tabindex=\"-1\">\n";

    $flash = getFlash();
    if ($flash) {
        $tone = $flash['type'] === 'error' ? 'alert-err' : ($flash['type'] === 'warn' ? 'alert-warn' : 'alert-ok');
        $msg = e($flash['message']);
        echo "<div class=\"alert {$tone}\" role=\"status\" aria-live=\"polite\">{$msg}</div>\n";
    }
}

function renderLayoutFooter(): void
{
    echo "</main>\n";
    echo "<footer class=\"site-footer\">\n";
    echo "  <div class=\"container footer-inner\">\n";
    echo "    <span>Portal Implementasi BPMN To-Be: Layanan Cuti Kuliah &amp; Aktif Kuliah Kembali</span>\n";
    echo "    <span>PHP Native, MySQL, HTML5, CSS3, Vanilla JS</span>\n";
    echo "  </div>\n";
    echo "</footer>\n";
    echo "<script src=\"assets/js/app.js\" defer></script>\n";
    echo "</body>\n</html>\n";
}
