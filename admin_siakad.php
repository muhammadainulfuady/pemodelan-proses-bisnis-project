<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/services/BpmnEngine.php';
require_once __DIR__ . '/services/NotificationService.php';

$user = requireRole(['admin_siakad']);
$db = getDb();
$engine = new BpmnEngine($db);
$notifier = new NotificationService($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_konfig') {
        $minSem = max(1, (int) ($_POST['min_semester'] ?? 2));
        $maksCuti = max(1, (int) ($_POST['maks_cuti_kumulatif'] ?? 2));
        $buka = isset($_POST['periode_cuti_dibuka']) ? 1 : 0;
        $namaPeriode = trim((string) ($_POST['nama_periode_aktif'] ?? 'Semester Genap 2026/2027'));

        $db->prepare(
            'UPDATE konfigurasi_syarat_cuti SET min_semester = ?, maks_cuti_kumulatif = ?, periode_cuti_dibuka = ?, nama_periode_aktif = ? WHERE id = 1'
        )->execute([$minSem, $maksCuti, $buka, $namaPeriode]);
        setFlash('ok', 'Parameter 5 syarat kelayakan Sistem SIAKAD berhasil diperbarui.');
        header('Location: admin_siakad.php');
        exit;
    }

    if ($action === 'update_ttd') {
        $ttdId = (int) ($_POST['ttd_id'] ?? 0);
        $namaPejabat = trim((string) ($_POST['nama_pejabat'] ?? ''));
        $nip = trim((string) ($_POST['nip'] ?? ''));
        $kodeTte = trim((string) ($_POST['kode_tte'] ?? ''));
        if ($ttdId > 0 && $namaPejabat !== '' && $nip !== '' && $kodeTte !== '') {
            $db->prepare('UPDATE data_ttd_pejabat SET nama_pejabat = ?, nip = ?, kode_tte = ? WHERE id = ?')
               ->execute([$namaPejabat, $nip, $kodeTte, $ttdId]);
            setFlash('ok', 'Data tanda tangan elektronik pejabat berhasil diperbarui.');
        } else {
            setFlash('error', 'Lengkapi seluruh data pejabat penanda tangan.');
        }
        header('Location: admin_siakad.php');
        exit;
    }
}

$konfig = $engine->getKonfigurasiSyarat();
$daftarTtd = $db->query('SELECT * FROM data_ttd_pejabat ORDER BY id ASC')->fetchAll();
$emailLogs = $db->query(
    "SELECT n.*, u.nama_lengkap, p.kode_pengajuan
     FROM notifikasi_dan_email n
     JOIN users u ON u.id = n.user_id
     LEFT JOIN pengajuan_cuti p ON p.id = n.pengajuan_id
     WHERE n.kanal = 'EMAIL_SIMULASI'
     ORDER BY n.created_at DESC, n.id DESC
     LIMIT 30"
)->fetchAll();

$unreadCount = $notifier->getUnreadCount((int) $user['id']);
renderLayoutHeader('Konfigurasi SIAKAD & Log Email', $user, $unreadCount, 'admin');
?>
<div class="page-head">
  <a href="dashboard.php" class="text-link">Kembali ke Ruang Kerja</a>
  <h1>Konfigurasi Sistem SIAKAD &amp; Log Simulasi Email</h1>
  <p class="lead-text">Kelola aturan 5 syarat kelayakan cuti, data tanda tangan kepala BAK dan jurusan, serta pantau log distribusi PDF email.</p>
</div>

<div class="two-col-layout">
  <section class="card" aria-labelledby="konfig-heading">
    <h2 id="konfig-heading">Parameter 5 Syarat Kelayakan (SIAKAD)</h2>
    <form method="post" action="admin_siakad.php" class="stack-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="action" value="update_konfig">

      <div class="field">
        <label for="nama_periode_aktif">Nama Periode Akademik Aktif</label>
        <input type="text" id="nama_periode_aktif" name="nama_periode_aktif" value="<?= e($konfig['nama_periode_aktif']) ?>" required>
      </div>

      <div class="field">
        <label for="min_semester">Minimal Semester Tempuh</label>
        <input type="number" id="min_semester" name="min_semester" min="1" max="14" value="<?= (int) $konfig['min_semester'] ?>" required>
      </div>

      <div class="field">
        <label for="maks_cuti_kumulatif">Maksimal Kuota Cuti Kumulatif (Semester)</label>
        <input type="number" id="maks_cuti_kumulatif" name="maks_cuti_kumulatif" min="1" max="6" value="<?= (int) $konfig['maks_cuti_kumulatif'] ?>" required>
      </div>

      <div class="field field-checkbox">
        <label>
          <input type="checkbox" name="periode_cuti_dibuka" value="1" <?= (int) $konfig['periode_cuti_dibuka'] === 1 ? 'checked' : '' ?>>
          Periode pengajuan cuti sedang dibuka
        </label>
      </div>

      <button type="submit" class="btn btn-primary">Simpan Parameter SIAKAD</button>
    </form>
  </section>

  <section class="card" aria-labelledby="ttd-heading">
    <h2 id="ttd-heading">Data Store: Tanda Tangan Kepala BAK &amp; Jurusan</h2>
    <div class="stack-list">
      <?php foreach ($daftarTtd as $ttd): ?>
        <form method="post" action="admin_siakad.php" class="sub-box stack-form">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="action" value="update_ttd">
          <input type="hidden" name="ttd_id" value="<?= (int) $ttd['id'] ?>">
          <h3><?= e($ttd['jabatan']) ?></h3>
          <div class="field">
            <label for="nama_<?= (int) $ttd['id'] ?>">Nama &amp; Gelar Pejabat</label>
            <input type="text" id="nama_<?= (int) $ttd['id'] ?>" name="nama_pejabat" value="<?= e($ttd['nama_pejabat']) ?>" required>
          </div>
          <div class="field">
            <label for="nip_<?= (int) $ttd['id'] ?>">NIP</label>
            <input type="text" id="nip_<?= (int) $ttd['id'] ?>" name="nip" value="<?= e($ttd['nip']) ?>" required>
          </div>
          <div class="field">
            <label for="tte_<?= (int) $ttd['id'] ?>">Kode Sertifikat e-Sign</label>
            <input type="text" id="tte_<?= (int) $ttd['id'] ?>" name="kode_tte" value="<?= e($ttd['kode_tte']) ?>" required>
          </div>
          <button type="submit" class="btn btn-sm btn-secondary">Perbarui TTD <?= e($ttd['jabatan']) ?></button>
        </form>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<section class="card" aria-labelledby="email-log-heading">
  <h2 id="email-log-heading">Log Outbox Email Simulasi (Kirim PDF ke Portal &amp; Email)</h2>
  <?php if (count($emailLogs) === 0): ?>
    <p class="helper-text">Belum ada surat digital yang dikirim ke email. Log muncul otomatis setelah surat cuti atau surat aktif kuliah diterbitkan.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Waktu Kirim</th>
            <th>Kode Pengajuan</th>
            <th>Penerima</th>
            <th>Subjek &amp; Ringkasan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($emailLogs as $log): ?>
            <tr>
              <td><?= e(formatTanggal($log['created_at'])) ?></td>
              <td><code class="code-id"><?= e($log['kode_pengajuan'] ?? '-') ?></code></td>
              <td><?= e($log['nama_lengkap']) ?></td>
              <td>
                <strong><?= e($log['judul']) ?></strong><br>
                <span class="helper-text"><?= nl2br(e($log['pesan'])) ?></span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php
renderLayoutFooter();
