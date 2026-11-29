<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

$user = requireLogin();
$db = getDb();
$berkasId = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare(
    'SELECT b.*, p.mahasiswa_id, mp.user_id AS mhs_user_id, mp.dpa_user_id
     FROM berkas_pengajuan b
     JOIN pengajuan_cuti p ON p.id = b.pengajuan_id
     JOIN mahasiswa_profiles mp ON mp.id = p.mahasiswa_id
     WHERE b.id = ?'
);
$stmt->execute([$berkasId]);
$berkas = $stmt->fetch();

if (!$berkas) {
    http_response_code(404);
    exit('Berkas lampiran tidak ditemukan.');
}

$bolehAkses = in_array($user['role'], ['bakk', 'admin_siakad', 'perpus_lab', 'keuangan'], true)
    || ($user['role'] === 'mahasiswa' && (int) $berkas['mhs_user_id'] === (int) $user['id'])
    || ($user['role'] === 'dpa' && (int) $berkas['dpa_user_id'] === (int) $user['id']);

if (!$bolehAkses) {
    http_response_code(403);
    exit('Anda tidak memiliki izin mengakses berkas ini.');
}

$fullPath = realpath(__DIR__ . '/' . $berkas['file_path']);
$uploadsRoot = realpath(__DIR__ . '/uploads');
if (!$fullPath || !$uploadsRoot || strpos($fullPath, $uploadsRoot) !== 0 || !is_file($fullPath)) {
    http_response_code(404);
    exit('Berkas fisik tidak ditemukan di penyimpanan.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($fullPath) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($berkas['nama_dokumen']) . '"');
header('Content-Length: ' . filesize($fullPath));
readfile($fullPath);
exit;
