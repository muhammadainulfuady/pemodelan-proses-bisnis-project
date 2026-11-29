<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/services/BpmnEngine.php';
require_once __DIR__ . '/services/NotificationService.php';

$user = requireLogin();
$db = getDb();
$engine = new BpmnEngine($db);
$notifier = new NotificationService($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_notifications_read') {
    verifyCsrf();
    $notifier->markAllRead((int) $user['id']);
    setFlash('ok', 'Seluruh notifikasi ditandai sudah dibaca.');
    header('Location: dashboard.php#notifikasi-panel');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_tanggungan_demo' && $user['role'] === 'perpus_lab') {
    verifyCsrf();
    $mhsId = (int) ($_POST['mahasiswa_id'] ?? 0);
    $unit = (string) ($_POST['sumber_unit'] ?? 'Perpustakaan');
    $jenis = trim((string) ($_POST['jenis_tanggungan'] ?? ''));
    $denda = max(0, (int) ($_POST['nominal_denda'] ?? 0));

    if ($mhsId > 0 && $jenis !== '' && in_array($unit, ['Perpustakaan', 'Laboratorium', 'Fakultas'], true)) {
        $db->prepare(
            "INSERT INTO data_lab_perpustakaan (mahasiswa_id, sumber_unit, jenis_tanggungan, nominal_denda, status, updated_by)
             VALUES (?, ?, ?, ?, 'BELUM_LUNAS', ?)"
        )->execute([$mhsId, $unit, $jenis, $denda, $user['id']]);
        setFlash('ok', 'Data tanggungan berhasil ditambahkan ke database Perpus, Lab & Fakultas.');
    } else {
        setFlash('error', 'Lengkapi pilihan mahasiswa dan uraian tanggungan.');
    }
    header('Location: dashboard.php');
    exit;
}

$unreadCount = $notifier->getUnreadCount((int) $user['id']);
$notifikasi = $notifier->getPortalNotifications((int) $user['id']);

$mhsProfile = null;
$tanggunganMhs = [];
$daftarPengajuan = [];
$allMahasiswa = [];

if ($user['role'] === 'mahasiswa') {
    $mhsProfile = $engine->getMahasiswaProfileByUserId((int) $user['id']);
    if ($mhsProfile) {
        $stmt = $db->prepare(
            'SELECT * FROM pengajuan_cuti WHERE mahasiswa_id = ? ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute([$mhsProfile['id']]);
        $daftarPengajuan = $stmt->fetchAll();

        $tStmt = $db->prepare('SELECT * FROM data_lab_perpustakaan WHERE mahasiswa_id = ? ORDER BY id DESC');
        $tStmt->execute([$mhsProfile['id']]);
        $tanggunganMhs = $tStmt->fetchAll();
    }
} elseif ($user['role'] === 'dpa') {
    $stmt = $db->prepare(
        'SELECT p.*, mp.nim, mp.prodi, u.nama_lengkap AS nama_mahasiswa
         FROM pengajuan_cuti p
         JOIN mahasiswa_profiles mp ON mp.id = p.mahasiswa_id
         JOIN users u ON u.id = mp.user_id
         WHERE mp.dpa_user_id = ?
         ORDER BY (p.status_proses = "PROSES_PARALEL" AND p.status_dpa = "MENUNGGU") DESC, p.updated_at DESC'
    );
    $stmt->execute([$user['id']]);
    $daftarPengajuan = $stmt->fetchAll();
} elseif ($user['role'] === 'perpus_lab') {
    $daftarPengajuan = $db->query(
        'SELECT p.*, mp.nim, mp.prodi, u.nama_lengkap AS nama_mahasiswa
         FROM pengajuan_cuti p
         JOIN mahasiswa_profiles mp ON mp.id = p.mahasiswa_id
         JOIN users u ON u.id = mp.user_id
         ORDER BY (p.status_proses = "PROSES_PARALEL" AND p.status_tanggungan = "ADA_TANGGUNGAN") DESC, p.updated_at DESC'
    )->fetchAll();

    $allMahasiswa = $db->query(
        'SELECT mp.id, mp.nim, u.nama_lengkap FROM mahasiswa_profiles mp JOIN users u ON u.id = mp.user_id ORDER BY mp.nim ASC'
    )->fetchAll();
} elseif ($user['role'] === 'keuangan') {
    $daftarPengajuan = $db->query(
        'SELECT p.*, mp.nim, mp.prodi, u.nama_lengkap AS nama_mahasiswa
         FROM pengajuan_cuti p
         JOIN mahasiswa_profiles mp ON mp.id = p.mahasiswa_id
         JOIN users u ON u.id = mp.user_id
         ORDER BY (p.status_proses = "PROSES_PARALEL" AND p.status_spp = "MENUNGGU_TAGIHAN") DESC, p.updated_at DESC'
    )->fetchAll();
} elseif ($user['role'] === 'bakk') {
    $daftarPengajuan = $db->query(
        'SELECT p.*, mp.nim, mp.prodi, u.nama_lengkap AS nama_mahasiswa
         FROM pengajuan_cuti p
         JOIN mahasiswa_profiles mp ON mp.id = p.mahasiswa_id
         JOIN users u ON u.id = mp.user_id
         ORDER BY (p.status_proses = "MENUNGGU_BAKK") DESC, p.updated_at DESC'
    )->fetchAll();
} else {
    $daftarPengajuan = $db->query(
        'SELECT p.*, mp.nim, mp.prodi, u.nama_lengkap AS nama_mahasiswa
         FROM pengajuan_cuti p
         JOIN mahasiswa_profiles mp ON mp.id = p.mahasiswa_id
         JOIN users u ON u.id = mp.user_id
         ORDER BY p.updated_at DESC'
    )->fetchAll();
}

renderLayoutHeader('Ruang Kerja ' . roleLabel($user['role']), $user, $unreadCount, 'dashboard');
?>
<section class="workspace-header">
  <div>
    <h1>Ruang Kerja <?= e(roleLabel($user['role'])) ?></h1>
    <?php if ($mhsProfile): ?>
      <p class="lead-text">
        NIM <strong><?= e($mhsProfile['nim']) ?></strong>, <?= e($mhsProfile['prodi']) ?>,
        Semester <?= (int) $mhsProfile['semester_berjalan'] ?>,
        Status Akademik: <span class="badge <?= $mhsProfile['status_akademik'] === 'AKTIF' ? 'badge-auto' : 'badge-warn' ?>"><?= e($mhsProfile['status_akademik']) ?></span>
      </p>
    <?php else: ?>
      <p class="lead-text">Daftar pengajuan cuti dan tugas aktif yang memerlukan tindak lanjut peran Anda.</p>
    <?php endif; ?>
  </div>

  <?php if ($user['role'] === 'mahasiswa'): ?>
    <div class="header-actions">
      <a href="ajukan_cuti.php" class="btn btn-primary">Ajukan Cuti Kuliah (BSS)</a>
    </div>
  <?php elseif ($user['role'] === 'admin_siakad'): ?>
    <div class="header-actions">
      <a href="admin_siakad.php" class="btn btn-primary">Kelola Syarat &amp; Log Email</a>
    </div>
  <?php endif; ?>
</section>

<section class="card" aria-labelledby="antrean-heading">
  <div class="section-head">
    <h2 id="antrean-heading">
      <?= $user['role'] === 'mahasiswa' ? 'Riwayat & Status Pengajuan Cuti Anda' : 'Daftar Pengajuan Layanan Cuti Kuliah' ?>
    </h2>
    <span class="helper-text">Total tercatat: <?= count($daftarPengajuan) ?> pengajuan</span>
  </div>

  <?php if (count($daftarPengajuan) === 0): ?>
    <div class="empty-state">
      <?php if ($user['role'] === 'mahasiswa'): ?>
        <p>Anda belum memiliki pengajuan cuti kuliah. Mulai pengajuan dengan mengisi formulir BSS dan mengunggah berkas lampiran.</p>
        <a href="ajukan_cuti.php" class="btn btn-primary">Isi Form Pengajuan Cuti (BSS)</a>
      <?php else: ?>
        <p>Belum ada pengajuan cuti dari mahasiswa pada sistem. Masuk sebagai akun mahasiswa (misalnya <code>mhs01</code>) untuk membuat pengajuan pertama.</p>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Kode</th>
            <?php if ($user['role'] !== 'mahasiswa'): ?>
              <th>Mahasiswa</th>
            <?php endif; ?>
            <th>Semester &amp; Durasi</th>
            <th>Status Proses BPMN</th>
            <th>Cabang Paralel</th>
            <th>Diperbarui</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($daftarPengajuan as $row): ?>
            <?php
              $info = statusProsesInfo($row['status_proses']);
              $perluAksi = (
                  ($user['role'] === 'dpa' && $row['status_proses'] === 'PROSES_PARALEL' && $row['status_dpa'] === 'MENUNGGU') ||
                  ($user['role'] === 'perpus_lab' && $row['status_proses'] === 'PROSES_PARALEL' && $row['status_tanggungan'] === 'ADA_TANGGUNGAN') ||
                  ($user['role'] === 'keuangan' && $row['status_proses'] === 'PROSES_PARALEL' && $row['status_spp'] === 'MENUNGGU_TAGIHAN') ||
                  ($user['role'] === 'bakk' && $row['status_proses'] === 'MENUNGGU_BAKK') ||
                  ($user['role'] === 'mahasiswa' && in_array($row['status_proses'], ['PROSES_PARALEL', 'REVISI_BERKAS', 'CUTI_AKTIF', 'SIAP_AKTIF_KEMBALI', 'REVISI_AKTIF'], true))
              );
            ?>
            <tr class="<?= $perluAksi ? 'row-priority' : '' ?>">
              <td><code class="code-id"><?= e($row['kode_pengajuan']) ?></code></td>
              <?php if ($user['role'] !== 'mahasiswa'): ?>
                <td>
                  <strong><?= e($row['nama_mahasiswa']) ?></strong><br>
                  <span class="helper-text"><?= e($row['nim']) ?> | <?= e($row['prodi']) ?></span>
                </td>
              <?php endif; ?>
              <td>
                <?= e($row['semester_cuti']) ?><br>
                <span class="helper-text"><?= (int) $row['jumlah_semester'] ?> semester</span>
              </td>
              <td>
                <span class="badge badge-<?= e($info['tone']) ?>"><?= e($info['label']) ?></span>
              </td>
              <td>
                <div class="mini-status-list">
                  <span>DPA: <strong><?= e($row['status_dpa']) ?></strong></span>
                  <span>Perpus/Lab: <strong><?= e($row['status_tanggungan']) ?></strong></span>
                  <span>SPP: <strong><?= e($row['status_spp']) ?></strong></span>
                </div>
              </td>
              <td><?= e(formatTanggal($row['updated_at'])) ?></td>
              <td>
                <a href="detail_pengajuan.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm <?= $perluAksi ? 'btn-primary' : 'btn-secondary' ?>">
                  <?= $perluAksi ? 'Tindak Lanjuti' : 'Lihat Detail' ?>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php if ($user['role'] === 'mahasiswa' && $mhsProfile): ?>
  <section class="card card-surface" aria-labelledby="tanggungan-mhs-heading">
    <h2 id="tanggungan-mhs-heading">Data Lab &amp; Perpustakaan Tercatat</h2>
    <?php if (count($tanggunganMhs) === 0): ?>
      <p class="helper-text">Tidak ada catatan denda atau pinjaman aktif pada Perpustakaan, Laboratorium, dan Fakultas.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Unit</th>
              <th>Keterangan Tanggungan</th>
              <th>Nominal Denda</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tanggunganMhs as $t): ?>
              <tr>
                <td><?= e($t['sumber_unit']) ?></td>
                <td><?= e($t['jenis_tanggungan']) ?></td>
                <td><?= e(formatRupiah((int) $t['nominal_denda'])) ?></td>
                <td>
                  <span class="badge <?= $t['status'] === 'LUNAS' ? 'badge-auto' : 'badge-warn' ?>">
                    <?= $t['status'] === 'LUNAS' ? 'Lunas / Dikembalikan' : 'Belum Selesai' ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php if ($user['role'] === 'perpus_lab' && count($allMahasiswa) > 0): ?>
  <section class="card card-surface" aria-labelledby="tambah-tanggungan-heading">
    <h2 id="tambah-tanggungan-heading">Tambah Catatan Tanggungan (Untuk Simulasi Database Perpus &amp; Lab)</h2>
    <form method="post" action="dashboard.php" class="inline-grid-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="action" value="add_tanggungan_demo">
      <div class="field">
        <label for="mhs_select">Mahasiswa</label>
        <select id="mhs_select" name="mahasiswa_id" required>
          <?php foreach ($allMahasiswa as $m): ?>
            <option value="<?= (int) $m['id'] ?>"><?= e($m['nim'] . ' - ' . $m['nama_lengkap']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="sumber_unit">Unit</label>
        <select id="sumber_unit" name="sumber_unit" required>
          <option value="Perpustakaan">Perpustakaan</option>
          <option value="Laboratorium">Laboratorium</option>
          <option value="Fakultas">Fakultas</option>
        </select>
      </div>
      <div class="field">
        <label for="jenis_tanggungan">Jenis Tanggungan</label>
        <input type="text" id="jenis_tanggungan" name="jenis_tanggungan" placeholder="Contoh: Pinjaman buku algoritma" required>
      </div>
      <div class="field">
        <label for="nominal_denda">Nominal Denda (Rp)</label>
        <input type="number" id="nominal_denda" name="nominal_denda" min="0" value="0" required>
      </div>
      <div class="field field-submit">
        <button type="submit" class="btn btn-secondary">Simpan Tanggungan</button>
      </div>
    </form>
  </section>
<?php endif; ?>

<section id="notifikasi-panel" class="card" aria-labelledby="notif-heading">
  <div class="section-head">
    <h2 id="notif-heading">Kotak Notifikasi Portal (Satu Pintu)</h2>
    <?php if ($unreadCount > 0): ?>
      <form method="post" action="dashboard.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="mark_notifications_read">
        <button type="submit" class="btn btn-sm btn-secondary">Tandai Semua Sudah Dibaca</button>
      </form>
    <?php endif; ?>
  </div>

  <?php if (count($notifikasi) === 0): ?>
    <p class="helper-text">Belum ada notifikasi masuk untuk akun Anda.</p>
  <?php else: ?>
    <ul class="notif-list">
      <?php foreach ($notifikasi as $n): ?>
        <li class="notif-item <?= (int) $n['is_read'] === 0 ? 'is-unread' : '' ?>">
          <div class="notif-meta">
            <strong><?= e($n['judul']) ?></strong>
            <span class="helper-text"><?= e(formatTanggal($n['created_at'])) ?></span>
          </div>
          <p><?= e($n['pesan']) ?></p>
          <?php if (!empty($n['pengajuan_id'])): ?>
            <a href="detail_pengajuan.php?id=<?= (int) $n['pengajuan_id'] ?>" class="text-link">Buka Pengajuan <?= e($n['kode_pengajuan']) ?></a>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php
renderLayoutFooter();
