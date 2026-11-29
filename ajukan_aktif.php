<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/services/BpmnEngine.php';
require_once __DIR__ . '/services/NotificationService.php';

$user = requireRole(['mahasiswa']);
$db = getDb();
$engine = new BpmnEngine($db);
$notifier = new NotificationService($db);

$pengajuanId = (int) ($_GET['id'] ?? $_POST['pengajuan_id'] ?? 0);
$p = $engine->getPengajuanDetail($pengajuanId);

if (!$p || (int) $p['mhs_user_id'] !== (int) $user['id']) {
    setFlash('error', 'Data pengajuan cuti tidak ditemukan atau tidak sesuai akun Anda.');
    header('Location: dashboard.php');
    exit;
}

if (!in_array($p['status_proses'], ['SIAP_AKTIF_KEMBALI', 'REVISI_AKTIF'], true)) {
    setFlash('warn', 'Pengajuan ini belum memasuki tahap pengajuan aktif kuliah kembali.');
    header('Location: detail_pengajuan.php?id=' . $pengajuanId);
    exit;
}

$stmtAktif = $db->prepare('SELECT * FROM pengajuan_aktif_kembali WHERE pengajuan_cuti_id = ?');
$stmtAktif->execute([$pengajuanId]);
$aktifData = $stmtAktif->fetch();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $res = $engine->ajukanAktifKembali(
        $pengajuanId,
        (int) $user['id'],
        (string) ($_POST['semester_aktif_tujuan'] ?? ''),
        (string) ($_POST['rencana_krs'] ?? ''),
        (int) ($_POST['jumlah_sks_rencana'] ?? 0)
    );
    if ($res['ok']) {
        if ($res['valid']) {
            setFlash('ok', 'Validasi KRS & status lulus. Surat Aktif Kuliah sudah diterbitkan, diberi e-Sign, dan dikirim ke portal serta email.');
        } else {
            setFlash('warn', 'Validasi otomatis KRS & status gagal: ' . $res['catatan'] . ' Silakan lakukan perbaikan data.');
        }
        header('Location: detail_pengajuan.php?id=' . $pengajuanId);
        exit;
    }
    $error = $res['error'];
}

$unreadCount = $notifier->getUnreadCount((int) $user['id']);
renderLayoutHeader('Ajukan Aktif Kuliah Kembali', $user, $unreadCount);
?>
<div class="page-head">
  <a href="detail_pengajuan.php?id=<?= $pengajuanId ?>" class="text-link">Kembali ke Detail Pengajuan <?= e($p['kode_pengajuan']) ?></a>
  <h1><?= $p['status_proses'] === 'REVISI_AKTIF' ? 'Perbaikan Data Aktif Kuliah Kembali' : 'Ajukan Aktif Kuliah Kembali via Portal' ?></h1>
  <p class="lead-text">Lengkapi formulir digital pengaktifan status akademik. Sistem SIAKAD akan memvalidasi status cuti dan rencana KRS Anda secara otomatis.</p>
</div>

<div class="two-col-layout">
  <section class="card" aria-labelledby="form-aktif-heading">
    <h2 id="form-aktif-heading">Form Digital Aktif Kuliah Kembali</h2>

    <?php if ($p['status_proses'] === 'REVISI_AKTIF' && !empty($aktifData['catatan_perbaikan'])): ?>
      <div class="alert alert-warn" role="alert">
        <strong>Catatan Perbaikan Data (SIAKAD):</strong> <?= e($aktifData['catatan_perbaikan']) ?>
      </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="alert alert-err" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="ajukan_aktif.php?id=<?= $pengajuanId ?>" class="stack-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="pengajuan_id" value="<?= $pengajuanId ?>">

      <div class="field">
        <label for="semester_aktif_tujuan">Semester Aktif Tujuan</label>
        <input type="text" id="semester_aktif_tujuan" name="semester_aktif_tujuan"
               value="<?= e($aktifData['semester_aktif_tujuan'] ?? 'Semester Ganjil 2027/2028') ?>" required>
      </div>

      <div class="field">
        <label for="jumlah_sks_rencana">Rencana Total SKS KRS (12 sampai 24 SKS)</label>
        <input type="number" id="jumlah_sks_rencana" name="jumlah_sks_rencana" min="1" max="30"
               value="<?= (int) ($aktifData['jumlah_sks_rencana'] ?? 20) ?>" required>
        <p class="helper-text">Untuk menguji cabang "Valid? = Tidak" pada BPMN, Anda dapat memasukkan angka di bawah 12 SKS.</p>
      </div>

      <div class="field">
        <label for="rencana_krs">Daftar Rencana Mata Kuliah KRS</label>
        <textarea id="rencana_krs" name="rencana_krs" rows="4" placeholder="Contoh: Pemodelan Proses Bisnis, Rekayasa Perangkat Lunak, Basis Data Lanjut" required><?= e($aktifData['rencana_krs'] ?? '') ?></textarea>
      </div>

      <button type="submit" class="btn btn-primary">Kirim Pengajuan &amp; Validasi Otomatis KRS</button>
    </form>
  </section>

  <aside class="card card-surface" aria-labelledby="info-fase2-heading">
    <h2 id="info-fase2-heading">Alur Otomatisasi Fase 2</h2>
    <ol class="plain-steps">
      <li>Mahasiswa mengajukan form digital melalui portal.</li>
      <li>Sistem SIAKAD memvalidasi otomatis status akademik (CUTI) dan rencana KRS (12-24 SKS).</li>
      <li>Jika belum valid, mahasiswa melakukan perbaikan data dan mengirim ulang.</li>
      <li>Jika valid, sistem menerbitkan surat otomatis, membubuhkan e-Sign Kepala BAK dan Ketua Jurusan, mengirim PDF ke portal serta email, dan memulihkan status menjadi AKTIF.</li>
    </ol>
  </aside>
</div>
<?php
renderLayoutFooter();
