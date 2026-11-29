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

$profile = $engine->getMahasiswaProfileByUserId((int) $user['id']);
$konfig = $engine->getKonfigurasiSyarat();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $result = $engine->ajukanCuti((int) $user['id'], $_POST, $_FILES['berkas_dokumen'] ?? []);
    if ($result['ok']) {
        if ($result['lolos_syarat']) {
            setFlash('ok', 'Pengajuan cuti lolos 5 syarat kelayakan dan masuk ke proses paralel (DPA, Perpus/Lab, Keuangan).');
        } else {
            setFlash('warn', 'Pengajuan diproses, tetapi sistem SIAKAD mendeteksi syarat kelayakan belum terpenuhi.');
        }
        header('Location: detail_pengajuan.php?id=' . (int) $result['pengajuan_id']);
        exit;
    }
    $error = $result['error'];
}

$unreadCount = $notifier->getUnreadCount((int) $user['id']);
renderLayoutHeader('Ajukan Cuti Kuliah (BSS)', $user, $unreadCount, 'ajukan_cuti');
?>
<div class="page-head">
  <a href="dashboard.php" class="text-link">Kembali ke Ruang Kerja</a>
  <h1>Formulir Pengajuan Cuti Kuliah (BSS)</h1>
  <p class="lead-text">Isi formulir Berhenti Studi Sementara dan unggah berkas dokumen lampiran. Sistem SIAKAD akan langsung memvalidasi 5 syarat kelayakan secara otomatis.</p>
</div>

<div class="two-col-layout">
  <section class="card" aria-labelledby="form-bss-heading">
    <h2 id="form-bss-heading">Form Digital BSS &amp; Lampiran Berkas</h2>

    <?php if ($error !== ''): ?>
      <div class="alert alert-err" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="ajukan_cuti.php" enctype="multipart/form-data" class="stack-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

      <div class="field">
        <label for="semester_cuti">Semester Rencana Cuti</label>
        <input type="text" id="semester_cuti" name="semester_cuti" value="<?= e($konfig['nama_periode_aktif']) ?>" required>
      </div>

      <div class="field">
        <label for="jumlah_semester">Durasi Cuti</label>
        <select id="jumlah_semester" name="jumlah_semester" required>
          <option value="1">1 Semester</option>
          <option value="2">2 Semester</option>
        </select>
      </div>

      <div class="field">
        <label for="email_tujuan">Email Pengiriman PDF Surat Cuti</label>
        <input type="email" id="email_tujuan" name="email_tujuan" value="<?= e($profile['email'] ?? $user['email']) ?>" required>
      </div>

      <div class="field">
        <label for="alasan_cuti">Alasan Pengajuan Cuti Kuliah</label>
        <textarea id="alasan_cuti" name="alasan_cuti" rows="4" placeholder="Tuliskan alasan akademik, kesehatan, atau keluarga secara jelas" required><?= e($_POST['alasan_cuti'] ?? '') ?></textarea>
      </div>

      <div class="field">
        <label for="berkas_dokumen">Unggah Berkas Dokumen Lampiran (PDF, JPG, atau PNG, maks 5 MB)</label>
        <input type="file" id="berkas_dokumen" name="berkas_dokumen" accept=".pdf,.jpg,.jpeg,.png" required>
        <p class="helper-text">Contoh dokumen: Surat Permohonan Cuti bermaterai, KTM, atau surat keterangan pendukung.</p>
      </div>

      <button type="submit" class="btn btn-primary">Kirim Pengajuan &amp; Jalankan Validasi SIAKAD</button>
    </form>
  </section>

  <aside class="card card-surface" aria-labelledby="syarat-preview-heading">
    <h2 id="syarat-preview-heading">5 Syarat Kelayakan Sistem SIAKAD</h2>
    <p class="helper-text">Parameter berikut diperiksa otomatis saat formulir dikirim:</p>
    <ul class="check-list">
      <li>
        <strong>1. Status Akademik Aktif:</strong>
        <span>Saat ini: <?= e($profile['status_akademik'] ?? '-') ?></span>
      </li>
      <li>
        <strong>2. Minimal Semester Berjalan (Min. <?= (int) $konfig['min_semester'] ?>):</strong>
        <span>Semester Anda: <?= (int) ($profile['semester_berjalan'] ?? 0) ?></span>
      </li>
      <li>
        <strong>3. Bebas Sanksi Skorsing:</strong>
        <span>Tidak sedang dalam status skorsing</span>
      </li>
      <li>
        <strong>4. Kuota Cuti Kumulatif (Maks. <?= (int) $konfig['maks_cuti_kumulatif'] ?> Semester):</strong>
        <span>Sudah terpakai: <?= (int) ($profile['kuota_cuti_terpakai'] ?? 0) ?> semester</span>
      </li>
      <li>
        <strong>5. Periode Pengajuan Dibuka:</strong>
        <span><?= (int) $konfig['periode_cuti_dibuka'] === 1 ? 'Dibuka (' . e($konfig['nama_periode_aktif']) . ')' : 'Sedang Ditutup' ?></span>
      </li>
    </ul>
  </aside>
</div>
<?php
renderLayoutFooter();
