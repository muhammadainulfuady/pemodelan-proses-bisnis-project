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

$pengajuanId = (int) ($_GET['id'] ?? $_POST['pengajuan_id'] ?? 0);
$p = $engine->getPengajuanDetail($pengajuanId);

if (!$p) {
    setFlash('error', 'Data pengajuan cuti tidak ditemukan.');
    header('Location: dashboard.php');
    exit;
}

if ($user['role'] === 'mahasiswa' && (int) $p['mhs_user_id'] !== (int) $user['id']) {
    http_response_code(403);
    exit('Akses ditolak: Anda hanya dapat melihat pengajuan milik Anda sendiri.');
}
if ($user['role'] === 'dpa' && (int) $p['dpa_user_id'] !== (int) $user['id']) {
    http_response_code(403);
    exit('Akses ditolak: mahasiswa ini bukan bimbingan DPA Anda.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');
    $res = ['ok' => false, 'error' => 'Aksi tidak dikenal.'];

    if ($action === 'keputusan_dpa' && $user['role'] === 'dpa') {
        $res = $engine->keputusanDpa(
            $pengajuanId,
            (int) $user['id'],
            (string) ($_POST['keputusan'] ?? ''),
            (string) ($_POST['catatan_dpa'] ?? '')
        );
        if ($res['ok']) {
            setFlash('ok', 'Keputusan persetujuan DPA berhasil dicatat.');
        }
    } elseif ($action === 'update_tanggungan' && $user['role'] === 'perpus_lab') {
        $res = $engine->perbaruiStatusTanggungan($pengajuanId, (int) $user['id']);
        if ($res['ok']) {
            setFlash('ok', 'Status tanggungan Perpus, Lab & Fakultas diperbarui menjadi selesai.');
        }
    } elseif ($action === 'terbitkan_spp' && $user['role'] === 'keuangan') {
        $res = $engine->terbitkanTagihanSpp($pengajuanId, (int) $user['id'], (int) ($_POST['nominal_spp'] ?? 0));
        if ($res['ok']) {
            setFlash('ok', 'Tagihan perubahan SPP berhasil diterbitkan.');
        }
    } elseif ($action === 'bayar_spp' && $user['role'] === 'mahasiswa') {
        $res = $engine->bayarTagihanSpp($pengajuanId, (int) $user['id'], (int) ($_POST['nominal_bayar'] ?? 0));
        if ($res['ok']) {
            if (!empty($res['lunas'])) {
                setFlash('ok', 'Pembayaran SPP terverifikasi lunas otomatis oleh Sistem SIAKAD.');
            } else {
                setFlash('warn', 'Pembayaran dicatat, tetapi total belum melunasi tagihan SPP (Gateway Lunas? = Tidak).');
            }
        }
    } elseif ($action === 'verifikasi_bakk' && $user['role'] === 'bakk') {
        $res = $engine->verifikasiBerkasBakk(
            $pengajuanId,
            (int) $user['id'],
            (string) ($_POST['keputusan_bakk'] ?? ''),
            (string) ($_POST['catatan_bakk'] ?? '')
        );
        if ($res['ok']) {
            if (!empty($res['lengkap'])) {
                setFlash('ok', 'Berkas lengkap. Status akademik diubah menjadi CUTI, surat dicetak, diberi e-Sign, dan dikirim ke portal & email.');
            } else {
                setFlash('warn', 'Notifikasi kekurangan berkas satu pintu dikirim ke mahasiswa.');
            }
        }
    } elseif ($action === 'lengkapi_berkas' && $user['role'] === 'mahasiswa') {
        $res = $engine->lengkapiBerkasRevisi($pengajuanId, (int) $user['id'], $_FILES['berkas_revisi'] ?? []);
        if ($res['ok']) {
            setFlash('ok', 'Berkas revisi berhasil diunggah dan dikembalikan ke antrean Petugas BAKK.');
        }
    } elseif ($action === 'simulasi_timer' && in_array($user['role'], ['mahasiswa', 'admin_siakad'], true)) {
        $res = $engine->simulasikanTimerSelesai($pengajuanId, (int) $user['id']);
        if ($res['ok']) {
            setFlash('ok', 'Simulasi masa cuti selesai diaktifkan. Silakan isi form Pengajuan Aktif Kuliah Kembali.');
        }
    }

    if (!$res['ok']) {
        setFlash('error', $res['error'] ?? 'Gagal memproses tindakan.');
    }
    header('Location: detail_pengajuan.php?id=' . $pengajuanId);
    exit;
}

$limaSyarat = json_decode((string) ($p['hasil_5_syarat_json'] ?? '[]'), true) ?: [];

$berkasStmt = $db->prepare('SELECT * FROM berkas_pengajuan WHERE pengajuan_id = ? ORDER BY versi DESC, id DESC');
$berkasStmt->execute([$pengajuanId]);
$daftarBerkas = $berkasStmt->fetchAll();

$tanggunganStmt = $db->prepare('SELECT * FROM data_lab_perpustakaan WHERE mahasiswa_id = ? ORDER BY id ASC');
$tanggunganStmt->execute([$p['mahasiswa_id']]);
$daftarTanggungan = $tanggunganStmt->fetchAll();

$suratStmt = $db->prepare(
    'SELECT s.*, tb.nama_pejabat AS nama_bak, tj.nama_pejabat AS nama_jurusan
     FROM surat_elektronik s
     JOIN data_ttd_pejabat tb ON tb.id = s.ttd_bak_id
     JOIN data_ttd_pejabat tj ON tj.id = s.ttd_jurusan_id
     WHERE s.pengajuan_cuti_id = ?
     ORDER BY s.id ASC'
);
$suratStmt->execute([$pengajuanId]);
$daftarSurat = $suratStmt->fetchAll();

$auditStmt = $db->prepare(
    'SELECT a.*, u.nama_lengkap AS actor_name
     FROM process_audit_logs a
     LEFT JOIN users u ON u.id = a.actor_user_id
     WHERE a.pengajuan_id = ?
     ORDER BY a.id ASC'
);
$auditStmt->execute([$pengajuanId]);
$auditLogs = $auditStmt->fetchAll();

$statusInfo = statusProsesInfo($p['status_proses']);
$unreadCount = $notifier->getUnreadCount((int) $user['id']);

// Compute BPMN visual tracker stage states for clarity across the 2-phase workflow.
$st = $p['status_proses'];
$passedSyarat = !in_array($st, ['VALIDASI_AWAL', 'DITOLAK_SYARAT'], true);
$passedParalel = in_array($st, ['MENUNGGU_BAKK', 'REVISI_BERKAS', 'PENERBITAN_SURAT', 'CUTI_AKTIF', 'SIAP_AKTIF_KEMBALI', 'PENGAJUAN_AKTIF', 'REVISI_AKTIF', 'SELESAI'], true);
$passedBakk = in_array($st, ['PENERBITAN_SURAT', 'CUTI_AKTIF', 'SIAP_AKTIF_KEMBALI', 'PENGAJUAN_AKTIF', 'REVISI_AKTIF', 'SELESAI'], true);
$passedTimer = in_array($st, ['SIAP_AKTIF_KEMBALI', 'PENGAJUAN_AKTIF', 'REVISI_AKTIF', 'SELESAI'], true);
$passedSelesai = ($st === 'SELESAI');

renderLayoutHeader('Detail ' . $p['kode_pengajuan'], $user, $unreadCount);
?>
<div class="page-head">
  <a href="dashboard.php" class="text-link">Kembali ke Ruang Kerja</a>
  <div class="head-row">
    <div>
      <h1>Pengajuan <code class="code-id"><?= e($p['kode_pengajuan']) ?></code></h1>
      <p class="lead-text">
        <?= e($p['nama_mahasiswa']) ?> (NIM <?= e($p['nim']) ?>) | <?= e($p['prodi']) ?> | DPA: <?= e($p['nama_dpa']) ?>
      </p>
    </div>
    <span class="badge badge-lg badge-<?= e($statusInfo['tone']) ?>"><?= e($statusInfo['label']) ?></span>
  </div>
</div>

<section class="card" aria-labelledby="tracker-heading">
  <div class="section-head">
    <h2 id="tracker-heading">BPMN Live Process Tracker (Alur To-Be 6 Lane)</h2>
    <span class="helper-text">Menunjukkan posisi alur kerja saat ini secara langsung dari database</span>
  </div>

  <div class="bpmn-flow">
    <div class="bpmn-row">
      <div class="bpmn-node is-done">
        <span class="bpmn-lane">Mahasiswa</span>
        <strong>1. Form BSS &amp; Unggah Berkas</strong>
        <span class="bpmn-state">Selesai dikirim</span>
      </div>

      <div class="bpmn-node <?= $st === 'DITOLAK_SYARAT' ? 'is-err' : ($passedSyarat ? 'is-done' : 'is-active') ?>">
        <span class="bpmn-lane">Sistem SIAKAD (Otomatis)</span>
        <strong>2. Validasi 5 Syarat Kelayakan</strong>
        <span class="bpmn-state"><?= $st === 'DITOLAK_SYARAT' ? 'Tidak memenuhi syarat' : ($passedSyarat ? 'Memenuhi syarat (Ya)' : 'Memeriksa') ?></span>
      </div>
    </div>

    <?php if ($st !== 'DITOLAK_SYARAT'): ?>
      <div class="bpmn-parallel-box" aria-label="Parallel Gateway 3 Cabang">
        <div class="parallel-title">3. Parallel Gateway (+): 3 Cabang Berjalan Bersamaan</div>
        <div class="parallel-grid">
          <div class="bpmn-node <?= $p['status_dpa'] === 'DITOLAK' ? 'is-err' : ($p['status_dpa'] === 'DISETUJUI' ? 'is-done' : 'is-active') ?>">
            <span class="bpmn-lane">Jurusan/Prodi (DPA)</span>
            <strong>Cabang A: Persetujuan DPA (Digital)</strong>
            <span class="bpmn-state">Status: <?= e($p['status_dpa']) ?></span>
          </div>

          <div class="bpmn-node <?= $p['status_tanggungan'] === 'SELESAI' ? 'is-done' : 'is-active' ?>">
            <span class="bpmn-lane">SIAKAD + Perpus, Lab &amp; Fakultas</span>
            <strong>Cabang B: Cek &amp; Pelunasan Tanggungan</strong>
            <span class="bpmn-state">Status: <?= e($p['status_tanggungan']) ?></span>
          </div>

          <div class="bpmn-node <?= $p['status_spp'] === 'LUNAS' ? 'is-done' : 'is-active' ?>">
            <span class="bpmn-lane">Keuangan + Mahasiswa + SIAKAD</span>
            <strong>Cabang C: Perubahan SPP &amp; Verifikasi</strong>
            <span class="bpmn-state">Status: <?= e($p['status_spp']) ?></span>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($st !== 'DITOLAK_SYARAT' && $st !== 'DITOLAK_DPA'): ?>
      <div class="bpmn-row">
        <div class="bpmn-node <?= $passedBakk ? 'is-done' : ($st === 'MENUNGGU_BAKK' || $st === 'REVISI_BERKAS' ? 'is-active' : 'is-pending') ?>">
          <span class="bpmn-lane">Petugas BAKK &amp; Mahasiswa</span>
          <strong>4. Pemeriksaan Berkas Digital (Satu Pintu)</strong>
          <span class="bpmn-state">
            <?= $passedBakk ? 'Berkas Lengkap' : ($st === 'REVISI_BERKAS' ? 'Menunggu Mahasiswa Melengkapi Berkas' : ($st === 'MENUNGGU_BAKK' ? 'Menunggu Pemeriksaan BAKK' : 'Menunggu 3 Syarat Paralel')) ?>
          </span>
        </div>

        <div class="bpmn-node <?= $passedBakk ? 'is-done' : 'is-pending' ?>">
          <span class="bpmn-lane">Sistem SIAKAD (Otomatis)</span>
          <strong>5. Ubah Status Cuti, Cetak, e-Sign &amp; Kirim PDF</strong>
          <span class="bpmn-state"><?= $passedBakk ? 'Surat Cuti Terbit &amp; Terkirim' : 'Menunggu Berkas Lengkap' ?></span>
        </div>

        <div class="bpmn-node <?= $passedTimer ? 'is-done' : ($st === 'CUTI_AKTIF' ? 'is-active' : 'is-pending') ?>">
          <span class="bpmn-lane">Mahasiswa (Timer Event)</span>
          <strong>6. Masa Cuti Berlangsung</strong>
          <span class="bpmn-state"><?= $passedTimer ? 'Masa Cuti Selesai' : ($st === 'CUTI_AKTIF' ? 'Menunggu Akhir Semester Cuti' : 'Belum Memasuki Masa Cuti') ?></span>
        </div>

        <div class="bpmn-node <?= $passedSelesai ? 'is-done' : (in_array($st, ['SIAP_AKTIF_KEMBALI', 'PENGAJUAN_AKTIF', 'REVISI_AKTIF'], true) ? 'is-active' : 'is-pending') ?>">
          <span class="bpmn-lane">Mahasiswa &amp; Sistem SIAKAD</span>
          <strong>7. Aktif Kuliah Kembali, e-Sign &amp; Selesai</strong>
          <span class="bpmn-state">
            <?= $passedSelesai ? 'Selesai (Status AKTIF)' : ($st === 'REVISI_AKTIF' ? 'Perbaikan Data KRS' : ($st === 'SIAP_AKTIF_KEMBALI' ? 'Siap Ajukan Aktif via Portal' : 'Menunggu Fase 2')) ?>
          </span>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php
$showActionPanel = false;
if ($user['role'] === 'dpa' && $st === 'PROSES_PARALEL' && $p['status_dpa'] === 'MENUNGGU') {
    $showActionPanel = true;
} elseif ($user['role'] === 'perpus_lab' && $st === 'PROSES_PARALEL' && $p['status_tanggungan'] === 'ADA_TANGGUNGAN') {
    $showActionPanel = true;
} elseif ($user['role'] === 'keuangan' && $st === 'PROSES_PARALEL' && $p['status_spp'] === 'MENUNGGU_TAGIHAN') {
    $showActionPanel = true;
} elseif ($user['role'] === 'bakk' && $st === 'MENUNGGU_BAKK') {
    $showActionPanel = true;
} elseif ($user['role'] === 'mahasiswa' && (
    ($st === 'PROSES_PARALEL' && $p['status_spp'] === 'BELUM_BAYAR') ||
    $st === 'REVISI_BERKAS' ||
    $st === 'CUTI_AKTIF' ||
    in_array($st, ['SIAP_AKTIF_KEMBALI', 'REVISI_AKTIF'], true)
)) {
    $showActionPanel = true;
} elseif ($user['role'] === 'admin_siakad' && $st === 'CUTI_AKTIF') {
    $showActionPanel = true;
}
?>

<?php if ($showActionPanel): ?>
  <section class="card card-action-focus" aria-labelledby="aksi-role-heading">
    <h2 id="aksi-role-heading">Tindakan Diperlukan: <?= e(roleLabel($user['role'])) ?></h2>

    <?php if ($user['role'] === 'dpa' && $st === 'PROSES_PARALEL' && $p['status_dpa'] === 'MENUNGGU'): ?>
      <form method="post" action="detail_pengajuan.php?id=<?= $pengajuanId ?>" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="keputusan_dpa">
        <div class="field">
          <label for="catatan_dpa">Catatan DPA (wajib diisi jika menolak)</label>
          <textarea id="catatan_dpa" name="catatan_dpa" rows="3" placeholder="Tuliskan pertimbangan akademik atau alasan keputusan"></textarea>
        </div>
        <div class="btn-row">
          <button type="submit" name="keputusan" value="DISETUJUI" class="btn btn-primary">Setujui Pengajuan Cuti (Digital)</button>
          <button type="submit" name="keputusan" value="DITOLAK" class="btn btn-danger">Tolak Pengajuan Cuti</button>
        </div>
      </form>
    <?php endif; ?>

    <?php if ($user['role'] === 'perpus_lab' && $st === 'PROSES_PARALEL' && $p['status_tanggungan'] === 'ADA_TANGGUNGAN'): ?>
      <p>Mahasiswa memiliki tanggungan berikut di database Perpus, Lab &amp; Fakultas. Setelah mahasiswa melunasi denda atau mengembalikan pinjaman, perbarui statusnya:</p>
      <ul class="plain-list">
        <?php foreach ($daftarTanggungan as $t): ?>
          <?php if ($t['status'] === 'BELUM_LUNAS'): ?>
            <li><strong><?= e($t['sumber_unit']) ?>:</strong> <?= e($t['jenis_tanggungan']) ?> (<?= e(formatRupiah((int) $t['nominal_denda'])) ?>)</li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>
      <form method="post" action="detail_pengajuan.php?id=<?= $pengajuanId ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="update_tanggungan">
        <button type="submit" class="btn btn-primary">Perbarui Status Tanggungan Menjadi Selesai</button>
      </form>
    <?php endif; ?>

    <?php if ($user['role'] === 'keuangan' && $st === 'PROSES_PARALEL' && $p['status_spp'] === 'MENUNGGU_TAGIHAN'): ?>
      <form method="post" action="detail_pengajuan.php?id=<?= $pengajuanId ?>" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="terbitkan_spp">
        <div class="field">
          <label for="nominal_spp">Nominal Tagihan Perubahan SPP (Rp)</label>
          <input type="number" id="nominal_spp" name="nominal_spp" min="0" value="250000" required>
          <p class="helper-text">Isi 0 apabila mahasiswa tidak memiliki tunggakan/biaya perubahan SPP.</p>
        </div>
        <button type="submit" class="btn btn-primary">Terbitkan Tagihan Perubahan SPP</button>
      </form>
    <?php endif; ?>

    <?php if ($user['role'] === 'mahasiswa' && $st === 'PROSES_PARALEL' && $p['status_spp'] === 'BELUM_BAYAR'): ?>
      <?php $sisa = (int) $p['nominal_tagihan_spp'] - (int) $p['nominal_terbayar']; ?>
      <p>
        Kode Pembayaran: <code class="code-id"><?= e($p['kode_pembayaran']) ?></code> |
        Total Tagihan: <strong><?= e(formatRupiah((int) $p['nominal_tagihan_spp'])) ?></strong> |
        Terbayar: <strong><?= e(formatRupiah((int) $p['nominal_terbayar'])) ?></strong> |
        Sisa: <strong><?= e(formatRupiah($sisa)) ?></strong>
      </p>
      <form method="post" action="detail_pengajuan.php?id=<?= $pengajuanId ?>" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="bayar_spp">
        <div class="field">
          <label for="nominal_bayar">Nominal Pembayaran SPP (Rp)</label>
          <input type="number" id="nominal_bayar" name="nominal_bayar" min="1" value="<?= $sisa ?>" required>
          <p class="helper-text">Anda dapat membayar penuh (<?= e(formatRupiah($sisa)) ?>) atau membayar sebagian untuk menguji loop "Lunas? = Tidak".</p>
        </div>
        <button type="submit" class="btn btn-primary">Bayar Tagihan SPP &amp; Verifikasi Otomatis</button>
      </form>
    <?php endif; ?>

    <?php if ($user['role'] === 'bakk' && $st === 'MENUNGGU_BAKK'): ?>
      <form method="post" action="detail_pengajuan.php?id=<?= $pengajuanId ?>" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="verifikasi_bakk">
        <div class="field">
          <label for="catatan_bakk">Catatan Pemeriksaan Berkas Digital (wajib jika berkas kurang)</label>
          <textarea id="catatan_bakk" name="catatan_bakk" rows="3" placeholder="Tuliskan kelengkapan atau berkas yang masih kurang"></textarea>
        </div>
        <div class="btn-row">
          <button type="submit" name="keputusan_bakk" value="LENGKAP" class="btn btn-primary">Berkas Lengkap &amp; Terbitkan Surat Cuti</button>
          <button type="submit" name="keputusan_bakk" value="KURANG_BERKAS" class="btn btn-danger">Berkas Belum Lengkap (Satu Pintu)</button>
        </div>
      </form>
    <?php endif; ?>

    <?php if ($user['role'] === 'mahasiswa' && $st === 'REVISI_BERKAS'): ?>
      <div class="alert alert-warn">
        <strong>Notifikasi Kekurangan Berkas (Satu Pintu):</strong> <?= e($p['catatan_bakk']) ?>
      </div>
      <form method="post" action="detail_pengajuan.php?id=<?= $pengajuanId ?>" enctype="multipart/form-data" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="lengkapi_berkas">
        <div class="field">
          <label for="berkas_revisi">Unggah Berkas Perbaikan / Pelengkap (PDF, JPG, PNG, maks 5 MB)</label>
          <input type="file" id="berkas_revisi" name="berkas_revisi" accept=".pdf,.jpg,.jpeg,.png" required>
        </div>
        <button type="submit" class="btn btn-primary">Kirim Berkas Pelengkap ke BAKK</button>
      </form>
    <?php endif; ?>

    <?php if ($st === 'CUTI_AKTIF' && in_array($user['role'], ['mahasiswa', 'admin_siakad'], true)): ?>
      <p>Surat Cuti Kuliah telah terbit dan status akademik mahasiswa kini <strong>CUTI</strong>. Pada diagram BPMN, alur saat ini berhenti pada <em>Intermediate Timer Event</em> menunggu masa cuti selesai.</p>
      <form method="post" action="detail_pengajuan.php?id=<?= $pengajuanId ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="simulasi_timer">
        <button type="submit" class="btn btn-primary">Simulasikan Masa Cuti Berakhir (Buka Fase Aktif Kuliah)</button>
      </form>
    <?php endif; ?>

    <?php if ($user['role'] === 'mahasiswa' && in_array($st, ['SIAP_AKTIF_KEMBALI', 'REVISI_AKTIF'], true)): ?>
      <p>Masa cuti telah selesai. Lanjutkan ke Fase 2 untuk mengajukan aktif kuliah kembali melalui form digital portal.</p>
      <a href="ajukan_aktif.php?id=<?= $pengajuanId ?>" class="btn btn-primary">
        <?= $st === 'REVISI_AKTIF' ? 'Perbaiki Data Aktif Kuliah Kembali' : 'Ajukan Aktif Kuliah Kembali via Portal' ?>
      </a>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php if (count($daftarSurat) > 0): ?>
  <section class="card" aria-labelledby="surat-heading">
    <h2 id="surat-heading">Surat Digital Resmi &amp; e-Sign</h2>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Jenis Surat</th>
            <th>Nomor Surat</th>
            <th>Tanggal Terbit</th>
            <th>Pejabat e-Sign</th>
            <th>Kode Verifikasi</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($daftarSurat as $s): ?>
            <tr>
              <td><?= $s['jenis_surat'] === 'SURAT_CUTI' ? 'Surat Keputusan Cuti Kuliah' : 'Surat Keterangan Aktif Kuliah' ?></td>
              <td><code class="code-id"><?= e($s['nomor_surat']) ?></code></td>
              <td><?= e($s['tanggal_terbit']) ?></td>
              <td><?= e($s['nama_bak']) ?> &amp; <?= e($s['nama_jurusan']) ?></td>
              <td><code><?= e($s['token_verifikasi_qr']) ?></code></td>
              <td>
                <a href="surat.php?id=<?= (int) $s['id'] ?>" class="btn btn-sm btn-primary" target="_blank" rel="noopener noreferrer">
                  Buka / Unduh PDF
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<div class="two-col-layout">
  <section class="card" aria-labelledby="detail-info-heading">
    <h2 id="detail-info-heading">Ringkasan Pengajuan &amp; 5 Syarat Kelayakan</h2>
    <dl class="detail-dl">
      <dt>Semester Rencana Cuti</dt>
      <dd><?= e($p['semester_cuti']) ?> (<?= (int) $p['jumlah_semester'] ?> semester)</dd>
      <dt>Email Tujuan PDF</dt>
      <dd><?= e($p['email_tujuan']) ?></dd>
      <dt>Alasan Cuti</dt>
      <dd><?= nl2br(e($p['alasan_cuti'])) ?></dd>
    </dl>

    <?php if (count($limaSyarat) > 0): ?>
      <h3>Hasil Validasi Otomatis 5 Syarat SIAKAD</h3>
      <ul class="check-list">
        <?php foreach ($limaSyarat as $syarat): ?>
          <li>
            <strong><?= e($syarat['kode'] . ': ' . $syarat['judul']) ?></strong>
            <span class="badge <?= !empty($syarat['lolos']) ? 'badge-auto' : 'badge-err' ?>">
              <?= !empty($syarat['lolos']) ? 'Memenuhi' : 'Tidak Memenuhi' ?>
            </span>
            <div class="helper-text"><?= e($syarat['detail']) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="card" aria-labelledby="berkas-heading">
    <h2 id="berkas-heading">Data Object: Berkas Dokumen Lampiran</h2>
    <?php if (count($daftarBerkas) === 0): ?>
      <p class="helper-text">Belum ada berkas yang diunggah.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Versi</th>
              <th>Nama Berkas</th>
              <th>Status</th>
              <th>Lihat</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftarBerkas as $b): ?>
              <tr>
                <td>v<?= (int) $b['versi'] ?></td>
                <td><?= e($b['nama_dokumen']) ?></td>
                <td>
                  <span class="badge <?= $b['status_valid'] === 'VALID' ? 'badge-auto' : ($b['status_valid'] === 'PERLU_REVISI' ? 'badge-err' : 'badge-warn') ?>">
                    <?= e($b['status_valid']) ?>
                  </span>
                </td>
                <td>
                  <a href="download_berkas.php?id=<?= (int) $b['id'] ?>" class="text-link" target="_blank" rel="noopener noreferrer">Buka Berkas</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<section class="card" aria-labelledby="audit-heading">
  <h2 id="audit-heading">Jejak Audit Proses Bisnis (Audit Trail Lintas Lane)</h2>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>Lane Aktor</th>
          <th>Node BPMN</th>
          <th>Aksi</th>
          <th>Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($auditLogs as $log): ?>
          <tr>
            <td><?= e(formatTanggal($log['created_at'])) ?></td>
            <td><strong><?= e($log['lane_aktor']) ?></strong></td>
            <td><?= e($log['node_bpmn']) ?></td>
            <td><?= e($log['aksi']) ?></td>
            <td><?= e($log['keterangan']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php
renderLayoutFooter();
