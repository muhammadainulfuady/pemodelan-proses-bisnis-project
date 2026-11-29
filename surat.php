<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

$user = requireLogin();
$db = getDb();
$suratId = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare(
    'SELECT s.*, p.kode_pengajuan, p.semester_cuti, p.jumlah_semester, p.alasan_cuti,
            mp.user_id AS mhs_user_id, mp.nim, mp.prodi, mp.fakultas, mp.dpa_user_id,
            u.nama_lengkap AS nama_mahasiswa,
            tb.nama_pejabat AS nama_bak, tb.nip AS nip_bak, tb.kode_tte AS tte_bak,
            tj.nama_pejabat AS nama_jurusan, tj.nip AS nip_jurusan, tj.kode_tte AS tte_jurusan
     FROM surat_elektronik s
     JOIN pengajuan_cuti p ON p.id = s.pengajuan_cuti_id
     JOIN mahasiswa_profiles mp ON mp.id = p.mahasiswa_id
     JOIN users u ON u.id = mp.user_id
     JOIN data_ttd_pejabat tb ON tb.id = s.ttd_bak_id
     JOIN data_ttd_pejabat tj ON tj.id = s.ttd_jurusan_id
     WHERE s.id = ?'
);
$stmt->execute([$suratId]);
$surat = $stmt->fetch();

if (!$surat) {
    http_response_code(404);
    exit('Dokumen surat digital tidak ditemukan.');
}

$bolehLihat = in_array($user['role'], ['admin_siakad', 'bakk', 'dpa'], true)
    || ($user['role'] === 'mahasiswa' && (int) $surat['mhs_user_id'] === (int) $user['id']);

if (!$bolehLihat) {
    http_response_code(403);
    exit('Anda tidak memiliki izin membuka surat digital ini.');
}

// Generate a deterministic 9x9 verification matrix SVG from the e-Sign token so no external QR service is needed.
function renderVerificationMatrixSvg(string $token): string
{
    $hash = hash('sha256', $token, true);
    $size = 9;
    $cell = 8;
    $pad = 8;
    $dim = $size * $cell + ($pad * 2);
    $rects = '';
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
            $idx = ($y * $size + $x) % 32;
            $bit = (ord($hash[$idx]) >> (($x + $y) % 8)) & 1;
            $isCorner = ($x < 2 && $y < 2) || ($x >= $size - 2 && $y < 2) || ($x < 2 && $y >= $size - 2);
            if ($bit === 1 || $isCorner) {
                $rx = $pad + ($x * $cell);
                $ry = $pad + ($y * $cell);
                $rects .= "<rect x=\"{$rx}\" y=\"{$ry}\" width=\"{$cell}\" height=\"{$cell}\" fill=\"#181B20\"/>";
            }
        }
    }
    return "<svg width=\"{$dim}\" height=\"{$dim}\" viewBox=\"0 0 {$dim} {$dim}\" role=\"img\" aria-label=\"Kode verifikasi e-Sign {$token}\">"
        . "<rect width=\"{$dim}\" height=\"{$dim}\" fill=\"#FFFFFF\" stroke=\"#181B20\" stroke-width=\"1.5\"/>"
        . $rects
        . '</svg>';
}

$isSuratCuti = $surat['jenis_surat'] === 'SURAT_CUTI';
$judulSurat = $isSuratCuti ? 'SURAT KEPUTUSAN CUTI KULIAH (BSS)' : 'SURAT KETERANGAN AKTIF KULIAH KEMBALI';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judulSurat . ' - ' . $surat['nomor_surat']) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="print-body">
  <div class="print-toolbar no-print">
    <a href="detail_pengajuan.php?id=<?= (int) $surat['pengajuan_cuti_id'] ?>" class="btn btn-secondary">Kembali ke Detail Pengajuan</a>
    <button type="button" id="btnPrintSurat" class="btn btn-primary">Cetak / Simpan sebagai PDF</button>
  </div>

  <main class="letter-sheet" id="main-content">
    <header class="letter-kop">
      <p class="kop-instansi">UNIVERSITAS LAYANAN AKADEMIK TERPADU</p>
      <p class="kop-unit">BIRO ADMINISTRASI AKADEMIK DAN KEMAHASISWAAN (BAKK)</p>
      <p class="kop-sub">Sistem Informasi Akademik (SIAKAD) | Layanan Dokumen Digital Terverifikasi</p>
    </header>

    <div class="letter-title-block">
      <h1><?= e($judulSurat) ?></h1>
      <p class="letter-num">Nomor: <code class="code-id"><?= e($surat['nomor_surat']) ?></code></p>
    </div>

    <section class="letter-content">
      <p>Berdasarkan hasil validasi Sistem SIAKAD, persetujuan Jurusan/Prodi, serta verifikasi kelengkapan berkas digital oleh Petugas BAKK atas pengajuan kode <strong><?= e($surat['kode_pengajuan']) ?></strong>, menerangkan bahwa mahasiswa berikut:</p>

      <table class="letter-table">
        <tbody>
          <tr>
            <th>Nama Lengkap</th>
            <td><?= e($surat['nama_mahasiswa']) ?></td>
          </tr>
          <tr>
            <th>Nomor Induk Mahasiswa (NIM)</th>
            <td><?= e($surat['nim']) ?></td>
          </tr>
          <tr>
            <th>Program Studi / Fakultas</th>
            <td><?= e($surat['prodi']) ?> / <?= e($surat['fakultas']) ?></td>
          </tr>
          <tr>
            <th>Periode Cuti Terkait</th>
            <td><?= e($surat['semester_cuti']) ?> (<?= (int) $surat['jumlah_semester'] ?> semester)</td>
          </tr>
          <tr>
            <th>Status Akademik Terkini</th>
            <td><strong><?= $isSuratCuti ? 'CUTI KULIAH (BSS)' : 'AKTIF KULIAH KEMBALI' ?></strong></td>
          </tr>
        </tbody>
      </table>

      <?php if ($isSuratCuti): ?>
        <p>Dinyatakan telah memenuhi seluruh persyaratan administrasi akademik, bebas tanggungan Perpustakaan, Laboratorium, dan Fakultas, serta pelunasan perubahan SPP. Status akademik mahasiswa tercatat resmi sebagai <strong>CUTI</strong> pada Sistem SIAKAD terhitung mulai tanggal penerbitan surat ini.</p>
      <?php else: ?>
        <p>Telah menyelesaikan masa cuti kuliah dan lolos validasi otomatis KRS serta status akademik pada Sistem SIAKAD. Terhitung sejak tanggal penerbitan surat ini, status akademik mahasiswa dipulihkan menjadi <strong>AKTIF</strong> dan diperkenankan mengikuti kegiatan perkuliahan.</p>
      <?php endif; ?>
    </section>

    <section class="letter-signatures" aria-label="Tanda Tangan Elektronik Pejabat">
      <div class="sig-box">
        <p class="sig-place">Diterbitkan secara digital pada <?= e($surat['tanggal_terbit']) ?></p>
        <p class="sig-role">Mengetahui, Ketua Jurusan/Prodi</p>
        <div class="sig-qr-wrap">
          <?= renderVerificationMatrixSvg($surat['token_verifikasi_qr'] . '-JUR') ?>
          <div class="sig-meta">
            <span class="badge badge-auto">e-Sign Terverifikasi</span>
            <span class="helper-text"><?= e($surat['tte_jurusan']) ?></span>
          </div>
        </div>
        <p class="sig-name"><?= e($surat['nama_jurusan']) ?></p>
        <p class="sig-nip">NIP <?= e($surat['nip_jurusan']) ?></p>
      </div>

      <div class="sig-box">
        <p class="sig-place">Kode Dokumen: <code><?= e($surat['token_verifikasi_qr']) ?></code></p>
        <p class="sig-role">Kepala Biro Administrasi Akademik (BAK)</p>
        <div class="sig-qr-wrap">
          <?= renderVerificationMatrixSvg($surat['token_verifikasi_qr'] . '-BAK') ?>
          <div class="sig-meta">
            <span class="badge badge-auto">e-Sign Terverifikasi</span>
            <span class="helper-text"><?= e($surat['tte_bak']) ?></span>
          </div>
        </div>
        <p class="sig-name"><?= e($surat['nama_bak']) ?></p>
        <p class="sig-nip">NIP <?= e($surat['nip_bak']) ?></p>
      </div>
    </section>
  </main>

  <script src="assets/js/app.js" defer></script>
</body>
</html>
