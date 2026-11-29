<?php

declare(strict_types=1);

require_once __DIR__ . '/NotificationService.php';

class BpmnEngine
{
    private PDO $db;
    private NotificationService $notifier;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->notifier = new NotificationService($db);
    }

    public function getMahasiswaProfileByUserId(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT mp.*, u.nama_lengkap, u.email, dpa.nama_lengkap AS nama_dpa
             FROM mahasiswa_profiles mp
             JOIN users u ON u.id = mp.user_id
             JOIN users dpa ON dpa.id = mp.dpa_user_id
             WHERE mp.user_id = ?'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getKonfigurasiSyarat(): array
    {
        $row = $this->db->query('SELECT * FROM konfigurasi_syarat_cuti ORDER BY id ASC LIMIT 1')->fetch();
        if ($row) {
            return $row;
        }
        return [
            'min_semester' => 2,
            'maks_cuti_kumulatif' => 2,
            'periode_cuti_dibuka' => 1,
            'nama_periode_aktif' => 'Semester Genap 2026/2027',
        ];
    }

    public function getPengajuanDetail(int $pengajuanId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, mp.user_id AS mhs_user_id, mp.nim, mp.prodi, mp.fakultas,
                    mp.semester_berjalan, mp.status_akademik, mp.kuota_cuti_terpakai,
                    mp.kuota_cuti_maks, mp.dpa_user_id,
                    u.nama_lengkap AS nama_mahasiswa, u.email AS email_akun,
                    dpa.nama_lengkap AS nama_dpa
             FROM pengajuan_cuti p
             JOIN mahasiswa_profiles mp ON mp.id = p.mahasiswa_id
             JOIN users u ON u.id = mp.user_id
             JOIN users dpa ON dpa.id = mp.dpa_user_id
             WHERE p.id = ?'
        );
        $stmt->execute([$pengajuanId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function logAudit(int $pengajuanId, string $nodeBpmn, string $laneAktor, ?int $actorUserId, string $aksi, string $keterangan): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO process_audit_logs (pengajuan_id, node_bpmn, lane_aktor, actor_user_id, aksi, keterangan)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$pengajuanId, $nodeBpmn, $laneAktor, $actorUserId, $aksi, $keterangan]);
    }

    public function ajukanCuti(int $mahasiswaUserId, array $input, array $file): array
    {
        $profile = $this->getMahasiswaProfileByUserId($mahasiswaUserId);
        if (!$profile) {
            return ['ok' => false, 'error' => 'Profil mahasiswa tidak ditemukan.'];
        }

        $activeStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM pengajuan_cuti
             WHERE mahasiswa_id = ?
               AND status_proses NOT IN ('DITOLAK_SYARAT', 'DITOLAK_DPA', 'SELESAI')"
        );
        $activeStmt->execute([$profile['id']]);
        if ((int) $activeStmt->fetchColumn() > 0) {
            return ['ok' => false, 'error' => 'Anda masih memiliki pengajuan cuti yang sedang berjalan. Selesaikan proses aktif terlebih dahulu.'];
        }

        $semesterCuti = trim((string) ($input['semester_cuti'] ?? ''));
        $jumlahSemester = (int) ($input['jumlah_semester'] ?? 1);
        $alasanCuti = trim((string) ($input['alasan_cuti'] ?? ''));
        $emailTujuan = trim((string) ($input['email_tujuan'] ?? $profile['email']));

        if ($semesterCuti === '' || $alasanCuti === '' || !filter_var($emailTujuan, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Lengkapi semester cuti, alasan cuti, dan alamat email yang valid.'];
        }
        if ($jumlahSemester < 1 || $jumlahSemester > 2) {
            return ['ok' => false, 'error' => 'Lama cuti per pengajuan harus 1 atau 2 semester.'];
        }

        $upload = uploadBerkasLampiran($file, 'bss');
        if (!$upload['ok']) {
            return ['ok' => false, 'error' => $upload['error']];
        }

        $konfig = $this->getKonfigurasiSyarat();
        $limaSyarat = $this->evaluasiLimaSyarat($profile, $jumlahSemester, $konfig);
        $semuaLolos = true;
        foreach ($limaSyarat as $item) {
            if (!$item['lolos']) {
                $semuaLolos = false;
                break;
            }
        }

        $this->db->beginTransaction();
        try {
            $kode = 'CUTI-' . date('Y') . '-' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $stmt = $this->db->prepare(
                'INSERT INTO pengajuan_cuti
                 (kode_pengajuan, mahasiswa_id, semester_cuti, jumlah_semester, alasan_cuti, email_tujuan, status_proses, hasil_5_syarat_json)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $kode,
                $profile['id'],
                $semesterCuti,
                $jumlahSemester,
                $alasanCuti,
                $emailTujuan,
                'VALIDASI_AWAL',
                json_encode($limaSyarat, JSON_UNESCAPED_UNICODE),
            ]);
            $pengajuanId = (int) $this->db->lastInsertId();

            $berkasStmt = $this->db->prepare(
                'INSERT INTO berkas_pengajuan (pengajuan_id, nama_dokumen, file_path, versi, status_valid)
                 VALUES (?, ?, ?, 1, ?)'
            );
            $berkasStmt->execute([$pengajuanId, $upload['original_name'], $upload['file_path'], 'MENUNGGU']);

            $this->logAudit($pengajuanId, 'Rencana cuti kuliah', 'Mahasiswa', $mahasiswaUserId, 'Start Event', 'Mahasiswa memulai rencana pengajuan cuti.');
            $this->logAudit($pengajuanId, 'Mengajukan cuti: isi form BSS & unggah lampiran di portal SIAKAD', 'Mahasiswa', $mahasiswaUserId, 'Submit Form BSS', 'Lampiran berkas dokumen diunggah: ' . $upload['original_name']);
            $this->logAudit($pengajuanId, 'Validasi otomatis 5 syarat kelayakan (data SIAKAD)', 'Sistem SIAKAD', null, 'Validasi Otomatis', $semuaLolos ? 'Seluruh 5 syarat kelayakan terpenuhi.' : 'Ada syarat kelayakan yang tidak terpenuhi.');

            if (!$semuaLolos) {
                $this->db->prepare("UPDATE pengajuan_cuti SET status_proses = 'DITOLAK_SYARAT' WHERE id = ?")->execute([$pengajuanId]);
                $this->logAudit($pengajuanId, 'Notifikasi tidak diperbolehkan cuti', 'Sistem SIAKAD', null, 'Kirim Notifikasi', 'Sistem mengirim notifikasi penolakan otomatis.');
                $this->logAudit($pengajuanId, 'Tidak diperbolehkan cuti', 'Sistem SIAKAD', null, 'End Event', 'Proses berhenti karena tidak memenuhi 5 syarat kelayakan.');
                $this->notifier->sendPortal(
                    $mahasiswaUserId,
                    $pengajuanId,
                    "Pengajuan {$kode} Tidak Diperbolehkan Cuti",
                    'Hasil validasi otomatis 5 syarat kelayakan SIAKAD menyatakan pengajuan cuti tidak memenuhi syarat.'
                );
                $this->db->commit();
                return ['ok' => true, 'pengajuan_id' => $pengajuanId, 'lolos_syarat' => false];
            }

            // Memenuhi syarat? = Ya -> Parallel Gateway Fork menjadi 3 cabang bersamaan.
            $tanggunganStmt = $this->db->prepare(
                "SELECT COUNT(*) FROM data_lab_perpustakaan WHERE mahasiswa_id = ? AND status = 'BELUM_LUNAS'"
            );
            $tanggunganStmt->execute([$profile['id']]);
            $jumlahTanggungan = (int) $tanggunganStmt->fetchColumn();
            $statusTanggungan = $jumlahTanggungan > 0 ? 'ADA_TANGGUNGAN' : 'SELESAI';

            $this->db->prepare(
                "UPDATE pengajuan_cuti
                 SET status_proses = 'PROSES_PARALEL',
                     status_dpa = 'MENUNGGU',
                     status_tanggungan = ?,
                     status_spp = 'MENUNGGU_TAGIHAN'
                 WHERE id = ?"
            )->execute([$statusTanggungan, $pengajuanId]);

            $this->logAudit($pengajuanId, 'Memenuhi syarat? (Ya -> Parallel Fork)', 'Sistem SIAKAD', null, 'Parallel Gateway', 'Membuka 3 cabang paralel: Persetujuan DPA, Cek Tanggungan Perpus/Lab, dan Tagihan SPP Keuangan.');
            $this->logAudit(
                $pengajuanId,
                'Tarik status tanggungan otomatis + notifikasi bila ada',
                'Sistem SIAKAD',
                null,
                'Cek Data Lab & Perpus',
                $jumlahTanggungan > 0 ? "Ditemukan {$jumlahTanggungan} tanggungan aktif pada data lab dan perpustakaan." : 'Tidak ada tanggungan aktif.'
            );

            $this->notifier->sendPortal(
                (int) $profile['dpa_user_id'],
                $pengajuanId,
                "Permohonan Persetujuan DPA: {$kode}",
                "{$profile['nama_lengkap']} ({$profile['nim']}) mengajukan cuti kuliah dan menunggu persetujuan digital DPA."
            );

            if ($jumlahTanggungan > 0) {
                $this->notifier->sendPortal(
                    $mahasiswaUserId,
                    $pengajuanId,
                    "Tanggungan Ditemukan pada {$kode}",
                    "Terdapat {$jumlahTanggungan} tanggungan Perpustakaan/Laboratorium yang harus diselesaikan sebelum berkas diproses BAKK."
                );
                $this->notifier->notifyRole(
                    'perpus_lab',
                    $pengajuanId,
                    "Tanggungan Mahasiswa Cuti: {$kode}",
                    "{$profile['nama_lengkap']} memiliki tanggungan aktif yang perlu diperbarui setelah dilunasi."
                );
            } else {
                $this->logAudit($pengajuanId, 'Tanggungan udah selesai', 'Sistem SIAKAD', null, 'Bebas Tanggungan', 'Tidak ada tanggungan di perpustakaan maupun laboratorium.');
            }

            $this->notifier->notifyRole(
                'keuangan',
                $pengajuanId,
                "Permintaan Tagihan Perubahan SPP: {$kode}",
                "Terbitkan tagihan perubahan SPP untuk pengajuan cuti {$profile['nama_lengkap']} ({$profile['nim']})."
            );

            $this->db->commit();
            return ['ok' => true, 'pengajuan_id' => $pengajuanId, 'lolos_syarat' => true];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function evaluasiLimaSyarat(array $profile, int $jumlahSemester, array $konfig): array
    {
        $statusAktif = $profile['status_akademik'] === 'AKTIF';
        $minSemesterOk = (int) $profile['semester_berjalan'] >= (int) $konfig['min_semester'];
        $bebasSkorsing = $profile['status_akademik'] !== 'SKORSING';
        $kuotaOk = ((int) $profile['kuota_cuti_terpakai'] + $jumlahSemester) <= (int) $konfig['maks_cuti_kumulatif'];
        $periodeBuka = (int) $konfig['periode_cuti_dibuka'] === 1;

        return [
            [
                'kode' => 'S1',
                'judul' => 'Status akademik saat ini Aktif',
                'lolos' => $statusAktif,
                'detail' => 'Status tercatat: ' . $profile['status_akademik'],
            ],
            [
                'kode' => 'S2',
                'judul' => 'Minimal telah menempuh semester ' . $konfig['min_semester'],
                'lolos' => $minSemesterOk,
                'detail' => 'Semester berjalan mahasiswa: ' . $profile['semester_berjalan'],
            ],
            [
                'kode' => 'S3',
                'judul' => 'Tidak sedang dalam sanksi skorsing akademik',
                'lolos' => $bebasSkorsing,
                'detail' => $bebasSkorsing ? 'Bebas sanksi skorsing' : 'Tercatat skorsing',
            ],
            [
                'kode' => 'S4',
                'judul' => 'Kuota cuti kumulatif maksimal ' . $konfig['maks_cuti_kumulatif'] . ' semester',
                'lolos' => $kuotaOk,
                'detail' => 'Terpakai ' . $profile['kuota_cuti_terpakai'] . ' + diajukan ' . $jumlahSemester . ' semester',
            ],
            [
                'kode' => 'S5',
                'judul' => 'Periode pengajuan cuti sedang dibuka',
                'lolos' => $periodeBuka,
                'detail' => $periodeBuka ? 'Dibuka (' . $konfig['nama_periode_aktif'] . ')' : 'Periode pengajuan sedang ditutup',
            ],
        ];
    }

    public function keputusanDpa(int $pengajuanId, int $dpaUserId, string $keputusan, string $catatan): array
    {
        $p = $this->getPengajuanDetail($pengajuanId);
        if (!$p || $p['status_proses'] !== 'PROSES_PARALEL' || $p['status_dpa'] !== 'MENUNGGU') {
            return ['ok' => false, 'error' => 'Pengajuan tidak berada pada tahap menunggu persetujuan DPA.'];
        }
        if ((int) $p['dpa_user_id'] !== $dpaUserId) {
            return ['ok' => false, 'error' => 'Anda bukan DPA mahasiswa pada pengajuan ini.'];
        }
        if (!in_array($keputusan, ['DISETUJUI', 'DITOLAK'], true)) {
            return ['ok' => false, 'error' => 'Pilihan keputusan DPA tidak valid.'];
        }
        $catatan = trim($catatan);
        if ($keputusan === 'DITOLAK' && $catatan === '') {
            return ['ok' => false, 'error' => 'Alasan penolakan wajib diisi jika DPA menolak pengajuan.'];
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'UPDATE pengajuan_cuti SET status_dpa = ?, catatan_dpa = ?, dpa_decided_at = NOW() WHERE id = ?'
            )->execute([$keputusan, $catatan, $pengajuanId]);

            $this->logAudit(
                $pengajuanId,
                'Persetujuan DPA (digital)',
                'Jurusan/Prodi (DPA)',
                $dpaUserId,
                $keputusan === 'DISETUJUI' ? 'Disetujui DPA' : 'Ditolak DPA',
                $catatan !== '' ? $catatan : 'DPA menyetujui permohonan cuti secara digital.'
            );

            if ($keputusan === 'DITOLAK') {
                $this->db->prepare("UPDATE pengajuan_cuti SET status_proses = 'DITOLAK_DPA' WHERE id = ?")->execute([$pengajuanId]);
                $this->logAudit($pengajuanId, 'Pengajuan cuti ditolak', 'Jurusan/Prodi (DPA)', $dpaUserId, 'End Event', 'Pengajuan dihentikan karena tidak disetujui DPA.');
                $this->notifier->sendPortal(
                    (int) $p['mhs_user_id'],
                    $pengajuanId,
                    "Pengajuan {$p['kode_pengajuan']} Ditolak DPA",
                    "DPA menolak pengajuan cuti Anda. Catatan: {$catatan}"
                );
            } else {
                $this->notifier->sendPortal(
                    (int) $p['mhs_user_id'],
                    $pengajuanId,
                    "Persetujuan DPA Diterima: {$p['kode_pengajuan']}",
                    'DPA telah menyetujui pengajuan cuti Anda secara digital.'
                );
                $this->evaluasiSinkronisasiParalel($pengajuanId);
            }

            $this->db->commit();
            return ['ok' => true];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function perbaruiStatusTanggungan(int $pengajuanId, int $petugasUserId): array
    {
        $p = $this->getPengajuanDetail($pengajuanId);
        if (!$p || $p['status_proses'] !== 'PROSES_PARALEL' || $p['status_tanggungan'] !== 'ADA_TANGGUNGAN') {
            return ['ok' => false, 'error' => 'Status tanggungan pengajuan ini tidak memerlukan pembaruan.'];
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "UPDATE data_lab_perpustakaan SET status = 'LUNAS', updated_by = ? WHERE mahasiswa_id = ? AND status = 'BELUM_LUNAS'"
            )->execute([$petugasUserId, $p['mahasiswa_id']]);

            $this->db->prepare("UPDATE pengajuan_cuti SET status_tanggungan = 'SELESAI' WHERE id = ?")->execute([$pengajuanId]);

            $this->logAudit($pengajuanId, 'Memperbarui status tanggungan di database', 'Perpus, Lab & Fakultas', $petugasUserId, 'Perbarui Tanggungan', 'Denda/pinjaman mahasiswa ditandai lunas dan dikembalikan.');
            $this->logAudit($pengajuanId, 'Tanggungan udah selesai', 'Sistem SIAKAD', null, 'Sinkronisasi Tanggungan', 'Cabang tanggungan Perpus, Lab & Fakultas dinyatakan selesai.');

            $this->notifier->sendPortal(
                (int) $p['mhs_user_id'],
                $pengajuanId,
                "Status Tanggungan Selesai: {$p['kode_pengajuan']}",
                'Petugas Perpus, Lab & Fakultas telah memperbarui tanggungan Anda menjadi selesai.'
            );

            $this->evaluasiSinkronisasiParalel($pengajuanId);
            $this->db->commit();
            return ['ok' => true];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function terbitkanTagihanSpp(int $pengajuanId, int $keuanganUserId, int $nominal): array
    {
        $p = $this->getPengajuanDetail($pengajuanId);
        if (!$p || $p['status_proses'] !== 'PROSES_PARALEL' || $p['status_spp'] !== 'MENUNGGU_TAGIHAN') {
            return ['ok' => false, 'error' => 'Pengajuan tidak sedang menunggu penerbitan tagihan SPP.'];
        }
        if ($nominal < 0) {
            return ['ok' => false, 'error' => 'Nominal tagihan SPP tidak boleh bernilai negatif.'];
        }

        $this->db->beginTransaction();
        try {
            $kodeBayar = 'VA-SPP-' . str_pad((string) $pengajuanId, 4, '0', STR_PAD_LEFT) . '-' . random_int(10, 99);
            if ($nominal === 0) {
                $this->db->prepare(
                    "UPDATE pengajuan_cuti SET status_spp = 'LUNAS', nominal_tagihan_spp = 0, nominal_terbayar = 0, kode_pembayaran = ? WHERE id = ?"
                )->execute([$kodeBayar, $pengajuanId]);

                $this->logAudit($pengajuanId, 'Memberikan tagihan perubahan SPP (dari data tunggakan)', 'Keuangan', $keuanganUserId, 'Terbitkan Tagihan', 'Nominal tagihan perubahan SPP: Rp 0 (bebas tunggakan).');
                $this->logAudit($pengajuanId, 'Verifikasi pembayaran lunas otomatis (data keuangan)', 'Sistem SIAKAD', null, 'Verifikasi Lunas', 'Tagihan Rp 0 otomatis berstatus Lunas.');
                $this->evaluasiSinkronisasiParalel($pengajuanId);
            } else {
                $this->db->prepare(
                    "UPDATE pengajuan_cuti SET status_spp = 'BELUM_BAYAR', nominal_tagihan_spp = ?, nominal_terbayar = 0, kode_pembayaran = ? WHERE id = ?"
                )->execute([$nominal, $kodeBayar, $pengajuanId]);

                $this->logAudit($pengajuanId, 'Memberikan tagihan perubahan SPP (dari data tunggakan)', 'Keuangan', $keuanganUserId, 'Terbitkan Tagihan', 'Tagihan perubahan SPP diterbitkan sebesar ' . formatRupiah($nominal) . " (Kode: {$kodeBayar}).");
                $this->notifier->sendPortal(
                    (int) $p['mhs_user_id'],
                    $pengajuanId,
                    "Tagihan Perubahan SPP: {$p['kode_pengajuan']}",
                    'Keuangan menerbitkan tagihan perubahan SPP sebesar ' . formatRupiah($nominal) . " dengan kode {$kodeBayar}."
                );
            }

            $this->db->commit();
            return ['ok' => true];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function bayarTagihanSpp(int $pengajuanId, int $mahasiswaUserId, int $nominalBayar): array
    {
        $p = $this->getPengajuanDetail($pengajuanId);
        if (!$p || $p['status_proses'] !== 'PROSES_PARALEL' || $p['status_spp'] !== 'BELUM_BAYAR') {
            return ['ok' => false, 'error' => 'Tidak ada tagihan SPP yang perlu dibayar pada pengajuan ini.'];
        }
        if ((int) $p['mhs_user_id'] !== $mahasiswaUserId) {
            return ['ok' => false, 'error' => 'Anda tidak berhak membayar pengajuan mahasiswa lain.'];
        }
        if ($nominalBayar <= 0) {
            return ['ok' => false, 'error' => 'Nominal pembayaran harus lebih dari Rp 0.'];
        }

        $this->db->beginTransaction();
        try {
            $akumulasi = (int) $p['nominal_terbayar'] + $nominalBayar;
            $tagihan = (int) $p['nominal_tagihan_spp'];

            $this->logAudit($pengajuanId, 'Membayar tagihan SPP', 'Mahasiswa', $mahasiswaUserId, 'Pembayaran SPP', 'Mahasiswa membayar sebesar ' . formatRupiah($nominalBayar) . '.');

            if ($akumulasi >= $tagihan) {
                $this->db->prepare(
                    "UPDATE pengajuan_cuti SET status_spp = 'LUNAS', nominal_terbayar = ? WHERE id = ?"
                )->execute([$akumulasi, $pengajuanId]);

                $this->logAudit($pengajuanId, 'Verifikasi pembayaran lunas otomatis (data keuangan)', 'Sistem SIAKAD', null, 'Lunas? = Ya', 'Pembayaran terverifikasi lunas (' . formatRupiah($akumulasi) . ' dari ' . formatRupiah($tagihan) . ').');
                $this->notifier->sendPortal(
                    $mahasiswaUserId,
                    $pengajuanId,
                    "Pembayaran SPP Lunas: {$p['kode_pengajuan']}",
                    'Sistem SIAKAD memverifikasi pembayaran perubahan SPP Anda sudah lunas.'
                );
                $this->evaluasiSinkronisasiParalel($pengajuanId);
                $lunas = true;
            } else {
                $this->db->prepare(
                    'UPDATE pengajuan_cuti SET nominal_terbayar = ? WHERE id = ?'
                )->execute([$akumulasi, $pengajuanId]);

                $sisa = $tagihan - $akumulasi;
                $this->logAudit($pengajuanId, 'Verifikasi pembayaran lunas otomatis (data keuangan)', 'Sistem SIAKAD', null, 'Lunas? = Tidak', 'Pembayaran belum lunas. Terbayar ' . formatRupiah($akumulasi) . ', sisa ' . formatRupiah($sisa) . '. Kembali ke pembayaran SPP.');
                $this->notifier->sendPortal(
                    $mahasiswaUserId,
                    $pengajuanId,
                    "Pembayaran SPP Belum Lunas: {$p['kode_pengajuan']}",
                    'Sisa tagihan perubahan SPP Anda masih ' . formatRupiah($sisa) . '. Silakan lunasi sisa tagihan.'
                );
                $lunas = false;
            }

            $this->db->commit();
            return ['ok' => true, 'lunas' => $lunas];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function evaluasiSinkronisasiParalel(int $pengajuanId): void
    {
        $p = $this->getPengajuanDetail($pengajuanId);
        if (!$p || $p['status_proses'] !== 'PROSES_PARALEL') {
            return;
        }
        if ($p['status_dpa'] === 'DISETUJUI' && $p['status_tanggungan'] === 'SELESAI' && $p['status_spp'] === 'LUNAS') {
            $this->db->prepare("UPDATE pengajuan_cuti SET status_proses = 'MENUNGGU_BAKK' WHERE id = ?")->execute([$pengajuanId]);
            $this->logAudit($pengajuanId, 'Seluruh syarat terpenuhi', 'Sistem SIAKAD', null, 'Parallel Join', 'Persetujuan DPA, bebas tanggungan, dan SPP lunas telah terpenuhi. Diteruskan ke Petugas BAKK.');
            $this->notifier->notifyRole(
                'bakk',
                $pengajuanId,
                "Berkas Siap Diperiksa BAKK: {$p['kode_pengajuan']}",
                "Seluruh syarat paralel {$p['nama_mahasiswa']} ({$p['nim']}) terpenuhi. Lakukan pemeriksaan berkas digital."
            );
            $this->notifier->sendPortal(
                (int) $p['mhs_user_id'],
                $pengajuanId,
                "Seluruh Syarat Paralel Terpenuhi: {$p['kode_pengajuan']}",
                'Pengajuan Anda kini masuk ke tahap pemeriksaan kelengkapan berkas oleh Petugas BAKK.'
            );
        }
    }

    public function verifikasiBerkasBakk(int $pengajuanId, int $bakkUserId, string $keputusan, string $catatan): array
    {
        $p = $this->getPengajuanDetail($pengajuanId);
        if (!$p || $p['status_proses'] !== 'MENUNGGU_BAKK') {
            return ['ok' => false, 'error' => 'Pengajuan belum siap atau sudah melewati pemeriksaan BAKK.'];
        }
        if (!in_array($keputusan, ['LENGKAP', 'KURANG_BERKAS'], true)) {
            return ['ok' => false, 'error' => 'Keputusan pemeriksaan berkas tidak valid.'];
        }
        $catatan = trim($catatan);
        if ($keputusan === 'KURANG_BERKAS' && $catatan === '') {
            return ['ok' => false, 'error' => 'Tuliskan daftar kekurangan berkas agar mahasiswa dapat melengkapinya.'];
        }

        $this->db->beginTransaction();
        try {
            $this->logAudit(
                $pengajuanId,
                'Memeriksa kelengkapan berkas digital',
                'Petugas BAKK',
                $bakkUserId,
                $keputusan === 'LENGKAP' ? 'Berkas lengkap? = Ya' : 'Berkas lengkap? = Tidak',
                $catatan !== '' ? $catatan : 'Kelengkapan berkas digital dinyatakan lengkap.'
            );

            if ($keputusan === 'KURANG_BERKAS') {
                $this->db->prepare(
                    "UPDATE pengajuan_cuti SET status_proses = 'REVISI_BERKAS', status_bakk = 'KURANG_BERKAS', catatan_bakk = ?, bakk_verified_at = NOW() WHERE id = ?"
                )->execute([$catatan, $pengajuanId]);
                $this->db->prepare("UPDATE berkas_pengajuan SET status_valid = 'PERLU_REVISI' WHERE pengajuan_id = ?")->execute([$pengajuanId]);

                $this->logAudit($pengajuanId, 'Notifikasi kekurangan berkas (satu pintu)', 'Sistem SIAKAD', null, 'Kirim Notifikasi', "Catatan BAKK: {$catatan}");
                $this->notifier->sendPortal(
                    (int) $p['mhs_user_id'],
                    $pengajuanId,
                    "Kekurangan Berkas (Satu Pintu): {$p['kode_pengajuan']}",
                    "Petugas BAKK meminta Anda melengkapi berkas: {$catatan}"
                );
                $this->db->commit();
                return ['ok' => true, 'lengkap' => false];
            }

            $this->db->prepare(
                "UPDATE pengajuan_cuti SET status_proses = 'PENERBITAN_SURAT', status_bakk = 'LENGKAP', catatan_bakk = ?, bakk_verified_at = NOW() WHERE id = ?"
            )->execute([$catatan, $pengajuanId]);
            $this->db->prepare("UPDATE berkas_pengajuan SET status_valid = 'VALID' WHERE pengajuan_id = ?")->execute([$pengajuanId]);

            $this->logAudit($pengajuanId, 'Berkas Lengkap', 'Sistem SIAKAD', null, 'Parallel Fork', 'Memulai pencatatan status akademik dan pencetakan surat cuti otomatis.');

            $this->db->prepare(
                "UPDATE mahasiswa_profiles
                 SET status_akademik = 'CUTI', kuota_cuti_terpakai = kuota_cuti_terpakai + ?
                 WHERE id = ?"
            )->execute([(int) $p['jumlah_semester'], $p['mahasiswa_id']]);
            $this->logAudit($pengajuanId, 'Catat data & ubah status akademik jadi cuti (tanpa buku induk fisik)', 'Sistem SIAKAD', null, 'Ubah Status Akademik', 'Status akademik mahasiswa diubah menjadi CUTI di SIAKAD.');

            $nomorSurat = sprintf('SC/%d/BAKK/%04d', (int) date('Y'), $pengajuanId);
            $this->logAudit($pengajuanId, 'Mencetak surat cuti otomatis', 'Sistem SIAKAD', null, 'Generate Surat', "Draf surat cuti bernomor {$nomorSurat} dicetak otomatis.");

            $ttdBak = $this->db->query("SELECT id, nama_pejabat FROM data_ttd_pejabat WHERE jabatan = 'Kepala BAK' AND is_active = 1 LIMIT 1")->fetch();
            $ttdJur = $this->db->query("SELECT id, nama_pejabat FROM data_ttd_pejabat WHERE jabatan = 'Ketua Jurusan/Prodi' AND is_active = 1 LIMIT 1")->fetch();
            $tokenQr = strtoupper(bin2hex(random_bytes(8)));

            $this->db->prepare(
                'INSERT INTO surat_elektronik (pengajuan_cuti_id, jenis_surat, nomor_surat, tanggal_terbit, ttd_bak_id, ttd_jurusan_id, token_verifikasi_qr, dikirim_email_at)
                 VALUES (?, ?, ?, CURDATE(), ?, ?, ?, NOW())'
            )->execute([
                $pengajuanId,
                'SURAT_CUTI',
                $nomorSurat,
                $ttdBak['id'],
                $ttdJur['id'],
                $tokenQr,
            ]);

            $this->logAudit($pengajuanId, 'e-Sign surat cuti', 'Sistem SIAKAD', null, 'Pembubuhan e-Sign', "Ditandatangani secara digital oleh {$ttdBak['nama_pejabat']} & {$ttdJur['nama_pejabat']} (Token: {$tokenQr}).");
            $this->logAudit($pengajuanId, 'Kirim PDF surat cuti ke portal & email', 'Sistem SIAKAD', null, 'Distribusi PDF', "Surat cuti dikirim ke portal mahasiswa dan email {$p['email_tujuan']}.");

            $this->db->prepare("UPDATE pengajuan_cuti SET status_proses = 'CUTI_AKTIF' WHERE id = ?")->execute([$pengajuanId]);
            $this->logAudit($pengajuanId, 'Menerima surat cuti', 'Mahasiswa', (int) $p['mhs_user_id'], 'Masa Cuti Berlangsung', 'Surat cuti tersedia di portal. Proses menunggu selesai masa cuti (Timer Event).');

            $this->notifier->sendPortal(
                (int) $p['mhs_user_id'],
                $pengajuanId,
                "Surat Cuti Kuliah Terbit: {$nomorSurat}",
                'Surat cuti kuliah Anda sudah ditandatangani secara digital dan siap diunduh di portal.'
            );
            $this->notifier->sendSimulatedEmail(
                (int) $p['mhs_user_id'],
                $pengajuanId,
                $p['email_tujuan'],
                "[SIAKAD] Surat Keputusan Cuti Kuliah ({$nomorSurat})",
                "Lampiran PDF digital Surat Cuti Kuliah nomor {$nomorSurat} dengan kode verifikasi e-Sign {$tokenQr} telah diterbitkan dan tersedia di portal SIAKAD."
            );

            $this->db->commit();
            return ['ok' => true, 'lengkap' => true];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function lengkapiBerkasRevisi(int $pengajuanId, int $mahasiswaUserId, array $file): array
    {
        $p = $this->getPengajuanDetail($pengajuanId);
        if (!$p || $p['status_proses'] !== 'REVISI_BERKAS' || (int) $p['mhs_user_id'] !== $mahasiswaUserId) {
            return ['ok' => false, 'error' => 'Pengajuan tidak dalam status perbaikan berkas.'];
        }

        $upload = uploadBerkasLampiran($file, 'revisi');
        if (!$upload['ok']) {
            return ['ok' => false, 'error' => $upload['error']];
        }

        $this->db->beginTransaction();
        try {
            $verStmt = $this->db->prepare('SELECT COALESCE(MAX(versi), 0) + 1 FROM berkas_pengajuan WHERE pengajuan_id = ?');
            $verStmt->execute([$pengajuanId]);
            $nextVer = (int) $verStmt->fetchColumn();

            $this->db->prepare(
                "INSERT INTO berkas_pengajuan (pengajuan_id, nama_dokumen, file_path, versi, status_valid) VALUES (?, ?, ?, ?, 'MENUNGGU')"
            )->execute([$pengajuanId, $upload['original_name'], $upload['file_path'], $nextVer]);

            $this->db->prepare("UPDATE pengajuan_cuti SET status_proses = 'MENUNGGU_BAKK', status_bakk = 'MENUNGGU' WHERE id = ?")->execute([$pengajuanId]);

            $this->logAudit($pengajuanId, 'Melengkapi berkas', 'Mahasiswa', $mahasiswaUserId, 'Unggah Revisi', "Mengunggah dokumen versi {$nextVer}: {$upload['original_name']}. Kembali ke pemeriksaan BAKK.");
            $this->notifier->notifyRole(
                'bakk',
                $pengajuanId,
                "Berkas Revisi Diunggah: {$p['kode_pengajuan']}",
                "{$p['nama_mahasiswa']} telah melengkapi berkas digital versi {$nextVer}."
            );

            $this->db->commit();
            return ['ok' => true];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function simulasikanTimerSelesai(int $pengajuanId, int $actorUserId): array
    {
        $p = $this->getPengajuanDetail($pengajuanId);
        if (!$p || $p['status_proses'] !== 'CUTI_AKTIF') {
            return ['ok' => false, 'error' => 'Simulasi timer hanya berlaku saat mahasiswa berstatus Masa Cuti Berlangsung.'];
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare("UPDATE pengajuan_cuti SET status_proses = 'SIAP_AKTIF_KEMBALI' WHERE id = ?")->execute([$pengajuanId]);
            $this->logAudit($pengajuanId, 'Intermediate Timer Event (Simulasi Demo)', 'Mahasiswa', $actorUserId, 'Masa Cuti Selesai', 'Simulasi pergantian semester diaktifkan sehingga form pengajuan aktif kuliah kembali terbuka.');
            $this->notifier->sendPortal(
                (int) $p['mhs_user_id'],
                $pengajuanId,
                "Masa Cuti Berakhir: {$p['kode_pengajuan']}",
                'Anda kini dapat mengajukan aktif kuliah kembali melalui portal form digital.'
            );
            $this->db->commit();
            return ['ok' => true];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function ajukanAktifKembali(int $pengajuanId, int $mahasiswaUserId, string $semesterTujuan, string $rencanaKrs, int $jumlahSks): array
    {
        $p = $this->getPengajuanDetail($pengajuanId);
        if (!$p || (int) $p['mhs_user_id'] !== $mahasiswaUserId) {
            return ['ok' => false, 'error' => 'Pengajuan tidak ditemukan atau bukan milik Anda.'];
        }
        if (!in_array($p['status_proses'], ['SIAP_AKTIF_KEMBALI', 'REVISI_AKTIF'], true)) {
            return ['ok' => false, 'error' => 'Pengajuan belum memasuki fase aktif kuliah kembali.'];
        }

        $semesterTujuan = trim($semesterTujuan);
        $rencanaKrs = trim($rencanaKrs);
        if ($semesterTujuan === '' || $rencanaKrs === '') {
            return ['ok' => false, 'error' => 'Semester aktif tujuan dan rencana KRS wajib diisi.'];
        }

        $this->db->beginTransaction();
        try {
            $existing = $this->db->prepare('SELECT id FROM pengajuan_aktif_kembali WHERE pengajuan_cuti_id = ?');
            $existing->execute([$pengajuanId]);
            $existId = $existing->fetchColumn();

            $isKrsValid = ($p['status_akademik'] === 'CUTI') && ($jumlahSks >= 12 && $jumlahSks <= 24) && (mb_strlen($rencanaKrs) >= 10);
            $alasanTidakValid = [];
            if ($p['status_akademik'] !== 'CUTI') {
                $alasanTidakValid[] = 'Status akademik tercatat bukan CUTI.';
            }
            if ($jumlahSks < 12 || $jumlahSks > 24) {
                $alasanTidakValid[] = 'Rencana jumlah SKS KRS harus antara 12 hingga 24 SKS.';
            }
            if (mb_strlen($rencanaKrs) < 10) {
                $alasanTidakValid[] = 'Uraian rencana mata kuliah KRS minimal 10 karakter.';
            }
            $catatanValidasi = implode(' ', $alasanTidakValid);

            if ($existId) {
                $this->db->prepare(
                    'UPDATE pengajuan_aktif_kembali
                     SET semester_aktif_tujuan = ?, rencana_krs = ?, jumlah_sks_rencana = ?, catatan_perbaikan = ?, status_validasi_krs = ?
                     WHERE id = ?'
                )->execute([$semesterTujuan, $rencanaKrs, $jumlahSks, $catatanValidasi ?: null, $isKrsValid ? 'VALID' : 'TIDAK_VALID', $existId]);
            } else {
                $this->db->prepare(
                    'INSERT INTO pengajuan_aktif_kembali (pengajuan_cuti_id, mahasiswa_id, semester_aktif_tujuan, rencana_krs, jumlah_sks_rencana, catatan_perbaikan, status_validasi_krs)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                )->execute([$pengajuanId, $p['mahasiswa_id'], $semesterTujuan, $rencanaKrs, $jumlahSks, $catatanValidasi ?: null, $isKrsValid ? 'VALID' : 'TIDAK_VALID']);
            }

            $this->logAudit($pengajuanId, 'Ajukan via portal (form digital)', 'Mahasiswa', $mahasiswaUserId, 'Ajukan Aktif Kuliah', "Tujuan: {$semesterTujuan}, rencana {$jumlahSks} SKS.");

            if (!$isKrsValid) {
                $this->db->prepare("UPDATE pengajuan_cuti SET status_proses = 'REVISI_AKTIF' WHERE id = ?")->execute([$pengajuanId]);
                $this->logAudit($pengajuanId, 'Validasi otomatis KRS & status', 'Sistem SIAKAD', null, 'Valid? = Tidak', "Validasi KRS gagal: {$catatanValidasi}. Mahasiswa diarahkan ke perbaikan data.");
                $this->notifier->sendPortal(
                    $mahasiswaUserId,
                    $pengajuanId,
                    "Perbaikan Data Aktif Kuliah: {$p['kode_pengajuan']}",
                    "Validasi otomatis KRS & status menyatakan data belum valid: {$catatanValidasi}"
                );
                $this->db->commit();
                return ['ok' => true, 'valid' => false, 'catatan' => $catatanValidasi];
            }

            $this->logAudit($pengajuanId, 'Validasi otomatis KRS & status', 'Sistem SIAKAD', null, 'Valid? = Ya', 'KRS dan status akademik valid untuk aktif kuliah kembali.');

            $nomorSuratAktif = sprintf('SAK/%d/BAKK/%04d', (int) date('Y'), $pengajuanId);
            $this->logAudit($pengajuanId, 'Terbitkan surat otomatis', 'Sistem SIAKAD', null, 'Generate Surat Aktif', "Surat aktif kuliah bernomor {$nomorSuratAktif} diterbitkan otomatis.");

            $ttdBak = $this->db->query("SELECT id, nama_pejabat FROM data_ttd_pejabat WHERE jabatan = 'Kepala BAK' AND is_active = 1 LIMIT 1")->fetch();
            $ttdJur = $this->db->query("SELECT id, nama_pejabat FROM data_ttd_pejabat WHERE jabatan = 'Ketua Jurusan/Prodi' AND is_active = 1 LIMIT 1")->fetch();
            $tokenQr = strtoupper(bin2hex(random_bytes(8)));

            $this->db->prepare(
                'INSERT INTO surat_elektronik (pengajuan_cuti_id, jenis_surat, nomor_surat, tanggal_terbit, ttd_bak_id, ttd_jurusan_id, token_verifikasi_qr, dikirim_email_at)
                 VALUES (?, ?, ?, CURDATE(), ?, ?, ?, NOW())'
            )->execute([
                $pengajuanId,
                'SURAT_AKTIF_KULIAH',
                $nomorSuratAktif,
                $ttdBak['id'],
                $ttdJur['id'],
                $tokenQr,
            ]);

            $this->logAudit($pengajuanId, 'e-Sign surat aktif kuliah', 'Sistem SIAKAD', null, 'Pembubuhan e-Sign', "Ditandatangani digital oleh {$ttdBak['nama_pejabat']} & {$ttdJur['nama_pejabat']} (Token: {$tokenQr}).");
            $this->logAudit($pengajuanId, 'Kirim PDF ke portal & email', 'Sistem SIAKAD', null, 'Distribusi PDF', "Surat aktif kuliah dikirim ke portal dan email {$p['email_tujuan']}.");

            $this->db->prepare("UPDATE mahasiswa_profiles SET status_akademik = 'AKTIF' WHERE id = ?")->execute([$p['mahasiswa_id']]);
            $this->db->prepare("UPDATE pengajuan_cuti SET status_proses = 'SELESAI' WHERE id = ?")->execute([$pengajuanId]);

            $this->logAudit($pengajuanId, 'Unduh surat digital -> Selesai', 'Mahasiswa', $mahasiswaUserId, 'End Event: Selesai', 'Status akademik kembali AKTIF dan surat aktif kuliah siap diunduh.');

            $this->notifier->sendPortal(
                $mahasiswaUserId,
                $pengajuanId,
                "Surat Aktif Kuliah Terbit: {$nomorSuratAktif}",
                'Status akademik Anda kembali AKTIF. Surat aktif kuliah digital sudah siap diunduh.'
            );
            $this->notifier->sendSimulatedEmail(
                $mahasiswaUserId,
                $pengajuanId,
                $p['email_tujuan'],
                "[SIAKAD] Surat Keterangan Aktif Kuliah Kembali ({$nomorSuratAktif})",
                "Surat aktif kuliah digital nomor {$nomorSuratAktif} dengan kode verifikasi {$tokenQr} telah diterbitkan dan tersedia di portal SIAKAD."
            );

            $this->db->commit();
            return ['ok' => true, 'valid' => true];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
