<?php

namespace App\Services;

use App\Models\AktivitasLog;
use App\Models\ArsipSuratCuti;
use App\Models\KrsRecord;
use App\Models\MahasiswaProfile;
use App\Models\Notifikasi;
use App\Models\PengajuanAktifKembali;
use App\Models\PengajuanCuti;
use App\Models\PersetujuanAkademik;
use App\Models\TagihanVa;
use App\Models\TanggunganUnit;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CutiWorkflowService
{
    public const LANE_MAHASISWA = 'Mahasiswa';
    public const LANE_SIAKAD = 'Sistem SIAKAD Terintegrasi';
    public const LANE_PIMPINAN = 'Pimpinan Akademik (DPA, Kaprodi, Dekan)';
    public const LANE_BANK = 'Bank Mitra (Payment Gateway)';
    public const LANE_BAKK = 'Kepala BAKK';

    public function __construct(private readonly QrCodeService $qrCodeService) {}

    /**
     * Tahap 1: Validasi Kelayakan Otomatis (Real-time) - 2 cabang paralel dari Basis Data SIAKAD.
     *
     * @return array{
     *     aktif_lolos: bool,
     *     kuota_lolos: bool,
     *     ada_pengajuan_berjalan: bool,
     *     eligible: bool,
     *     sisa_kuota: int,
     *     alasan: array<int, string>
     * }
     */
    public function cekKelayakanAwal(MahasiswaProfile $profile): array
    {
        $aktifLolos = $profile->status_akademik === 'Aktif';
        $kuotaLolos = $profile->total_cuti_diambil < $profile->max_kuota_cuti;
        $adaBerjalan = $profile->pengajuanCutis()
            ->whereNotIn('status', [
                PengajuanCuti::STATUS_DITOLAK_AWAL,
                PengajuanCuti::STATUS_DITOLAK_FAKULTAS,
                PengajuanCuti::STATUS_SELESAI,
            ])
            ->exists();

        $alasan = [];
        if (!$aktifLolos) {
            $alasan[] = "Status akademik semester berjalan adalah '{$profile->status_akademik}' (wajib berstatus 'Aktif').";
        }
        if (!$kuotaLolos) {
            $alasan[] = "Riwayat cuti telah mencapai batas maksimal ({$profile->total_cuti_diambil} dari {$profile->max_kuota_cuti} semester).";
        }
        if ($adaBerjalan) {
            $alasan[] = 'Masih terdapat pengajuan cuti yang sedang aktif atau diproses.';
        }

        return [
            'aktif_lolos' => $aktifLolos,
            'kuota_lolos' => $kuotaLolos,
            'ada_pengajuan_berjalan' => $adaBerjalan,
            'eligible' => $aktifLolos && $kuotaLolos && !$adaBerjalan,
            'sisa_kuota' => $profile->sisaKuotaCuti(),
            'alasan' => $alasan,
        ];
    }

    /**
     * Tahap 2: Pengajuan Online & Unggah Dokumen Izin Orang Tua (PDF)
     * -> otomatis membuat 3 record Persetujuan Digital Paralel (DPA, Kaprodi, Dekan).
     */
    public function ajukanCuti(
        MahasiswaProfile $profile,
        string $semesterTarget,
        int $jumlahSemester,
        string $alasanCuti,
        string $suratIzinPath,
        string $suratIzinNama
    ): PengajuanCuti {
        $kelayakan = $this->cekKelayakanAwal($profile);
        if (!$kelayakan['eligible']) {
            throw new DomainException('Pengajuan ditolak otomatis: ' . implode(' ', $kelayakan['alasan']));
        }

        if ($jumlahSemester < 1 || $jumlahSemester > $profile->sisaKuotaCuti()) {
            throw new DomainException("Jumlah semester cuti ({$jumlahSemester}) melebihi sisa kuota cuti Anda ({$profile->sisaKuotaCuti()} semester).");
        }

        return DB::transaction(function () use ($profile, $semesterTarget, $jumlahSemester, $alasanCuti, $suratIzinPath, $suratIzinNama) {
            $kode = $this->generateKodePengajuan();

            $pengajuan = PengajuanCuti::create([
                'kode_pengajuan' => $kode,
                'mahasiswa_profile_id' => $profile->id,
                'semester_target' => $semesterTarget,
                'jumlah_semester' => $jumlahSemester,
                'alasan_cuti' => $alasanCuti,
                'surat_izin_ortu_path' => $suratIzinPath,
                'surat_izin_ortu_nama' => $suratIzinNama,
                'status' => PengajuanCuti::STATUS_MENUNGGU_AKADEMIK,
                'validasi_aktif_lolos' => true,
                'validasi_kuota_lolos' => true,
            ]);

            // Buat 3 baris persetujuan paralel: DPA, Kaprodi, Dekan
            foreach (['dpa', 'kaprodi', 'dekan'] as $rolePenyetuju) {
                PersetujuanAkademik::create([
                    'pengajuan_cuti_id' => $pengajuan->id,
                    'role_penyetuju' => $rolePenyetuju,
                    'status' => PersetujuanAkademik::STATUS_MENUNGGU,
                ]);
            }

            $userMhs = $profile->user;
            $this->log($pengajuan, self::LANE_MAHASISWA, 'StartEvent', 'Kebutuhan Cuti Kuliah Muncul', "Mahasiswa {$userMhs->name} ({$profile->nim}) mengakses menu cuti Portal SIAKAD UTM.", null, $userMhs->id);
            $this->log($pengajuan, self::LANE_SIAKAD, 'ParallelGateway', 'Validasi Status Aktif & Kuota Maksimal Riwayat Cuti', "Status akademik Aktif; riwayat cuti {$profile->total_cuti_diambil}/{$profile->max_kuota_cuti} semester.", 'Memenuhi');
            $this->log($pengajuan, self::LANE_MAHASISWA, 'Task', 'Mengisi Formulir Cuti Online & Mengunggah Surat Izin Orang Tua', "Semester target: {$semesterTarget} ({$jumlahSemester} semester). Dokumen: {$suratIzinNama}.", null, $userMhs->id);
            $this->log($pengajuan, self::LANE_PIMPINAN, 'ParallelGateway', 'Distribusi Persetujuan Digital Paralel (DPA, Kaprodi, Dekan)', 'Pengajuan dikirim secara bersamaan kepada DPA, Kaprodi, dan Dekan.');

            // Notifikasi ke DPA, Kaprodi, Dekan
            if ($profile->dpa) {
                $this->notify($profile->dpa, $pengajuan, 'Persetujuan Cuti Menunggu (DPA)', "Pengajuan {$kode} dari {$userMhs->name} ({$profile->nim}) menunggu persetujuan DPA.", 'info');
            }
            User::where('role', User::ROLE_KAPRODI)->where('prodi', $profile->prodi)->get()->each(function (User $u) use ($pengajuan, $kode, $userMhs, $profile) {
                $this->notify($u, $pengajuan, 'Persetujuan Cuti Menunggu (Kaprodi)', "Pengajuan {$kode} dari {$userMhs->name} ({$profile->nim}) menunggu persetujuan Kaprodi.", 'info');
            });
            User::where('role', User::ROLE_DEKAN)->where('fakultas', $profile->fakultas)->get()->each(function (User $u) use ($pengajuan, $kode, $userMhs, $profile) {
                $this->notify($u, $pengajuan, 'Persetujuan Cuti Menunggu (Dekan)', "Pengajuan {$kode} dari {$userMhs->name} ({$profile->nim}) menunggu persetujuan Dekan.", 'info');
            });

            return $pengajuan->fresh(['persetujuanAkademiks']);
        });
    }

    /**
     * Tahap 3: Persetujuan Digital Paralel (DPA, Kaprodi, Dekan).
     * - Jika salah satu menolak -> status 'ditolak_fakultas' + notifikasi penolakan.
     * - Jika ketiganya menyetujui -> otomatis lanjut ke pengecekan bebas tanggungan 3 unit.
     */
    public function prosesPersetujuanAkademik(
        PengajuanCuti $pengajuan,
        User $pimpinan,
        string $keputusan,
        ?string $catatan = null
    ): PengajuanCuti {
        if ($pengajuan->status !== PengajuanCuti::STATUS_MENUNGGU_AKADEMIK) {
            throw new DomainException('Pengajuan tidak berada pada tahap persetujuan pimpinan akademik.');
        }

        if (!in_array($pimpinan->role, [User::ROLE_DPA, User::ROLE_KAPRODI, User::ROLE_DEKAN], true)) {
            throw new DomainException('Peran pengguna tidak berwenang melakukan persetujuan akademik.');
        }

        if ($pimpinan->role === User::ROLE_DPA && $pengajuan->mahasiswaProfile->dpa_id !== $pimpinan->id) {
            throw new DomainException('Anda bukan DPA dari mahasiswa ini.');
        }

        if (!in_array($keputusan, [PersetujuanAkademik::STATUS_DISETUJUI, PersetujuanAkademik::STATUS_DITOLAK], true)) {
            throw new DomainException('Keputusan persetujuan tidak valid.');
        }

        return DB::transaction(function () use ($pengajuan, $pimpinan, $keputusan, $catatan) {
            $persetujuan = $pengajuan->persetujuanAkademiks()
                ->where('role_penyetuju', $pimpinan->role)
                ->lockForUpdate()
                ->firstOrFail();

            if ($persetujuan->status !== PersetujuanAkademik::STATUS_MENUNGGU) {
                throw new DomainException("Persetujuan untuk peran {$persetujuan->roleLabel()} telah diputuskan sebelumnya.");
            }

            $persetujuan->update([
                'penyetuju_id' => $pimpinan->id,
                'status' => $keputusan,
                'catatan' => $catatan,
                'diputuskan_at' => now(),
            ]);

            $namaAktivitas = match ($pimpinan->role) {
                User::ROLE_DPA => 'Menyetujui Cuti secara Digital (DPA)',
                User::ROLE_KAPRODI => 'Menyetujui Cuti secara Digital (Kaprodi)',
                User::ROLE_DEKAN => 'Menyetujui Cuti secara Digital (Dekan)',
            };

            $this->log(
                $pengajuan,
                self::LANE_PIMPINAN,
                'Task',
                $namaAktivitas,
                $catatan ?: ($keputusan === PersetujuanAkademik::STATUS_DISETUJUI ? 'Disetujui secara digital.' : 'Ditolak oleh pimpinan akademik.'),
                $keputusan === PersetujuanAkademik::STATUS_DISETUJUI ? 'Disetujui' : 'Ditolak',
                $pimpinan->id
            );

            $userMhs = $pengajuan->mahasiswaProfile->user;

            if ($keputusan === PersetujuanAkademik::STATUS_DITOLAK) {
                $alasan = "Ditolak oleh {$persetujuan->roleLabel()} ({$pimpinan->name})" . ($catatan ? ": {$catatan}" : '.');
                $pengajuan->update([
                    'status' => PengajuanCuti::STATUS_DITOLAK_FAKULTAS,
                    'alasan_penolakan' => $alasan,
                ]);

                $this->log($pengajuan, self::LANE_PIMPINAN, 'ExclusiveGateway', 'Disetujui Fakultas?', $alasan, 'Tidak', $pimpinan->id);
                $this->log($pengajuan, self::LANE_PIMPINAN, 'Task', 'Mengirim Notifikasi Penolakan Fakultas', 'Notifikasi penolakan dikirim kepada mahasiswa.', null, $pimpinan->id);
                $this->log($pengajuan, self::LANE_PIMPINAN, 'EndEvent', 'Pengajuan Cuti Ditolak Fakultas', 'Proses berakhir pada End Event: Pengajuan Cuti Ditolak Fakultas.');

                $this->notify($userMhs, $pengajuan, 'Pengajuan Cuti Ditolak Fakultas', $alasan, 'penolakan');

                return $pengajuan->fresh(['persetujuanAkademiks']);
            }

            // Cek apakah ketiga persetujuan (DPA, Kaprodi, Dekan) sudah disetujui
            $semuaDisetujui = $pengajuan->persetujuanAkademiks()
                ->where('status', PersetujuanAkademik::STATUS_DISETUJUI)
                ->count() === 3;

            if ($semuaDisetujui) {
                $this->log($pengajuan, self::LANE_PIMPINAN, 'ExclusiveGateway', 'Disetujui Fakultas?', 'Seluruh pimpinan akademik (DPA, Kaprodi, Dekan) menyetujui pengajuan cuti.', 'Ya');

                return $this->periksaBebasTanggungan($pengajuan, $pimpinan);
            }

            return $pengajuan->fresh(['persetujuanAkademiks']);
        });
    }

    /**
     * Tahap 4: Pengecekan Bebas Tanggungan Otomatis Paralel (Perpustakaan, Laboratorium, Fakultas).
     * Dapat dipanggil ulang (loop) melalui tombol "Cek Ulang Tanggungan".
     */
    public function periksaBebasTanggungan(PengajuanCuti $pengajuan, ?User $actor = null): PengajuanCuti
    {
        if (!in_array($pengajuan->status, [PengajuanCuti::STATUS_MENUNGGU_AKADEMIK, PengajuanCuti::STATUS_MENUNGGU_TANGGUNGAN], true)) {
            throw new DomainException('Pengajuan tidak berada pada tahap pengecekan bebas tanggungan.');
        }

        return DB::transaction(function () use ($pengajuan, $actor) {
            $profile = $pengajuan->mahasiswaProfile;
            $tanggunganAktif = TanggunganUnit::where('mahasiswa_profile_id', $profile->id)
                ->where('status', TanggunganUnit::STATUS_AKTIF)
                ->get();

            $perpusBebas = $tanggunganAktif->where('unit', TanggunganUnit::UNIT_PERPUSTAKAAN)->isEmpty();
            $labBebas = $tanggunganAktif->where('unit', TanggunganUnit::UNIT_LABORATORIUM)->isEmpty();
            $fakultasBebas = $tanggunganAktif->where('unit', TanggunganUnit::UNIT_FAKULTAS)->isEmpty();

            $iterasi = $pengajuan->jumlah_cek_tanggungan + 1;

            $this->log($pengajuan, self::LANE_SIAKAD, 'ParallelGateway', "Pemeriksaan Bebas Tanggungan Unit (Iterasi ke-{$iterasi})", 'Pengecekan otomatis paralel ke Perpustakaan, Laboratorium, dan Fakultas.', null, $actor?->id);
            $this->log($pengajuan, self::LANE_SIAKAD, 'Task', 'Memeriksa Bebas Perpustakaan Otomatis', $perpusBebas ? 'Tidak ada tanggungan Perpustakaan.' : 'Ditemukan tanggungan aktif pada Perpustakaan.', $perpusBebas ? 'Bebas' : 'Ada Tanggungan');
            $this->log($pengajuan, self::LANE_SIAKAD, 'Task', 'Memeriksa Bebas Laboratorium Otomatis', $labBebas ? 'Tidak ada tanggungan Laboratorium.' : 'Ditemukan tanggungan aktif pada Laboratorium.', $labBebas ? 'Bebas' : 'Ada Tanggungan');
            $this->log($pengajuan, self::LANE_SIAKAD, 'Task', 'Memeriksa Bebas Tanggungan Fakultas Otomatis', $fakultasBebas ? 'Tidak ada tanggungan Fakultas.' : 'Ditemukan tanggungan aktif pada Fakultas.', $fakultasBebas ? 'Bebas' : 'Ada Tanggungan');

            $pengajuan->update([
                'cek_perpus_bebas' => $perpusBebas,
                'cek_lab_bebas' => $labBebas,
                'cek_fakultas_bebas' => $fakultasBebas,
                'jumlah_cek_tanggungan' => $iterasi,
            ]);

            if (!$perpusBebas || !$labBebas || !$fakultasBebas) {
                $pengajuan->update(['status' => PengajuanCuti::STATUS_MENUNGGU_TANGGUNGAN]);

                $unitList = collect([
                    !$perpusBebas ? 'Perpustakaan' : null,
                    !$labBebas ? 'Laboratorium' : null,
                    !$fakultasBebas ? 'Fakultas' : null,
                ])->filter()->implode(', ');

                $this->log($pengajuan, self::LANE_SIAKAD, 'ExclusiveGateway', 'Ada Tanggungan?', "Masih terdapat tanggungan aktif pada: {$unitList}. Menunggu mahasiswa menyelesaikan tanggungan.", 'Ya');

                $this->notify(
                    $profile->user,
                    $pengajuan,
                    'Tanggungan Unit Perlu Diselesaikan',
                    "Pengecekan ke-{$iterasi} menemukan tanggungan aktif pada: {$unitList}. Selesaikan tanggungan tersebut lalu tekan tombol Cek Ulang Tanggungan.",
                    'peringatan'
                );

                return $pengajuan->fresh();
            }

            // Semua bebas tanggungan -> terbitkan VA SPP 25%
            $this->log($pengajuan, self::LANE_SIAKAD, 'ExclusiveGateway', 'Ada Tanggungan?', 'Ketiga unit (Perpustakaan, Laboratorium, Fakultas) menyatakan bebas tanggungan.', 'Tidak');

            $va = $pengajuan->tagihanVaCuti;
            if (!$va) {
                $nominal25 = $profile->nominalSppCuti25() * $pengajuan->jumlah_semester;
                $va = TagihanVa::create([
                    'kode_va' => $this->generateKodeVa('88025', $profile->nim),
                    'jenis' => TagihanVa::JENIS_SPP_CUTI_25,
                    'mahasiswa_profile_id' => $profile->id,
                    'pengajuan_cuti_id' => $pengajuan->id,
                    'bank_mitra' => 'Bank Mandiri (Host-to-Host UTM)',
                    'nominal' => $nominal25,
                    'status' => TagihanVa::STATUS_BELUM_BAYAR,
                    'expired_at' => now()->addDays(7),
                ]);
            }

            $pengajuan->update(['status' => PengajuanCuti::STATUS_MENUNGGU_VA_CUTI]);

            $this->log($pengajuan, self::LANE_SIAKAD, 'Task', 'Menerbitkan Virtual Account SPP (25%)', "VA {$va->kode_va} sebesar Rp " . number_format($va->nominal, 0, ',', '.') . ' diterbitkan.');

            $this->notify(
                $profile->user,
                $pengajuan,
                'Virtual Account SPP Cuti (25%) Diterbitkan',
                "Bebas tanggungan terverifikasi. Silakan lunasi VA {$va->kode_va} sebesar Rp " . number_format($va->nominal, 0, ',', '.') . '.',
                'info'
            );

            return $pengajuan->fresh(['tagihanVaCuti']);
        });
    }

    /**
     * Tahap 5 & 7: Verifikasi Pembayaran VA Host-to-Host oleh Bank Mitra (Payment Gateway).
     * Menangani jenis 'spp_cuti_25' dan 'spp_aktif'.
     */
    public function verifikasiPembayaranVa(
        TagihanVa $tagihan,
        ?User $verifier = null,
        string $channel = 'Host-to-Host Payment Gateway'
    ): TagihanVa {
        if ($tagihan->status === TagihanVa::STATUS_LUNAS) {
            throw new DomainException("Tagihan VA {$tagihan->kode_va} sudah berstatus lunas.");
        }

        return DB::transaction(function () use ($tagihan, $verifier, $channel) {
            $now = now();
            $bankRef = 'H2H-UTM-' . $now->format('YmdHis') . '-' . strtoupper(Str::random(4));

            $tagihan->update([
                'status' => TagihanVa::STATUS_LUNAS,
                'bank_reference' => $bankRef,
                'channel_pembayaran' => $channel,
                'paid_at' => $now,
                'verified_by' => $verifier?->id,
            ]);

            $profile = $tagihan->mahasiswaProfile()->lockForUpdate()->firstOrFail();

            if ($tagihan->jenis === TagihanVa::JENIS_SPP_CUTI_25) {
                $pengajuan = $tagihan->pengajuanCuti()->firstOrFail();

                $this->log($pengajuan, self::LANE_MAHASISWA, 'Task', 'Membayar Virtual Account SPP (25%)', "Pembayaran VA {$tagihan->kode_va} sebesar Rp " . number_format($tagihan->nominal, 0, ',', '.') . ' diterima.');
                $this->log($pengajuan, self::LANE_BANK, 'Task', 'Memverifikasi Pembayaran VA SPP (25%)', "Terverifikasi Host-to-Host (Ref: {$bankRef}, Channel: {$channel}).", 'Lunas', $verifier?->id);

                // Parallel 1: Mengubah Status Menjadi Cuti Otomatis
                $profile->update([
                    'status_akademik' => 'Cuti',
                    'akses_krs' => false,
                    'total_cuti_diambil' => $profile->total_cuti_diambil + $pengajuan->jumlah_semester,
                ]);

                // Parallel 2: Membuat Draf Surat Cuti Digital
                $nomorSurat = sprintf('%04d/UN46.1/KM/CUTI/%s', $pengajuan->id, $now->format('Y'));
                $arsip = ArsipSuratCuti::updateOrCreate(
                    ['pengajuan_cuti_id' => $pengajuan->id],
                    [
                        'nomor_surat' => $nomorSurat,
                        'status' => ArsipSuratCuti::STATUS_DRAF,
                    ]
                );

                $pengajuan->update(['status' => PengajuanCuti::STATUS_MENUNGGU_TTE]);

                $this->log($pengajuan, self::LANE_SIAKAD, 'ParallelGateway', 'Mengubah Status Menjadi Cuti Otomatis', "Status akademik pada SIAKAD diperbarui menjadi 'Cuti' dan akses KRS dinonaktifkan.", 'Cabang 1/2');
                $this->log($pengajuan, self::LANE_SIAKAD, 'ParallelGateway', 'Membuat Draf Surat Cuti Digital', "Draf Surat Cuti nomor {$arsip->nomor_surat} dibuat dan dikirim ke Kepala BAKK untuk pengesahan TTE.", 'Cabang 2/2');

                $this->notify($profile->user, $pengajuan, 'Pembayaran VA SPP 25% Terverifikasi', "VA {$tagihan->kode_va} lunas (Ref: {$bankRef}). Status Anda kini Cuti dan Draf Surat Cuti sedang menunggu pengesahan TTE Kepala BAKK.", 'sukses');

                User::where('role', User::ROLE_KEPALA_BAKK)->get()->each(function (User $bakk) use ($pengajuan, $arsip, $profile) {
                    $this->notify($bakk, $pengajuan, 'Draf Surat Cuti Menunggu TTE', "Draf Surat Cuti {$arsip->nomor_surat} untuk {$profile->user->name} ({$profile->nim}) siap disahkan dengan TTE.", 'info');
                });
            } elseif ($tagihan->jenis === TagihanVa::JENIS_SPP_AKTIF) {
                $aktif = $tagihan->pengajuanAktifKembali()->firstOrFail();
                $pengajuan = $aktif->pengajuanCuti;

                $this->log($pengajuan, self::LANE_MAHASISWA, 'Task', 'Membayar VA SPP Semester Aktif', "Pembayaran VA {$tagihan->kode_va} sebesar Rp " . number_format($tagihan->nominal, 0, ',', '.') . ' diterima.');
                $this->log($pengajuan, self::LANE_BANK, 'Task', 'Memverifikasi Pembayaran VA Semester Aktif', "Terverifikasi Host-to-Host (Ref: {$bankRef}, Channel: {$channel}).", 'Lunas', $verifier?->id);

                // Otomatis mengaktifkan status mahasiswa & membuka KRS Online
                $profile->update([
                    'status_akademik' => 'Aktif',
                    'akses_krs' => true,
                    'semester_berjalan' => $aktif->semester_aktif_target,
                ]);

                $aktif->update([
                    'status' => PengajuanAktifKembali::STATUS_SIAP_KRS,
                    'diaktifkan_at' => $now,
                ]);

                $this->log($pengajuan, self::LANE_SIAKAD, 'Task', 'Mengaktifkan Status Mahasiswa Otomatis', "Status akademik diubah menjadi 'Aktif' untuk semester {$aktif->semester_aktif_target} dan akses KRS Online dibuka.");

                $this->notify($profile->user, $pengajuan, 'Status Mahasiswa Aktif & Akses KRS Dibuka', "Pembayaran VA {$tagihan->kode_va} terverifikasi. Status Anda kini Aktif dan menu KRS Online telah terbuka.", 'sukses');
            }

            return $tagihan->fresh();
        });
    }

    /**
     * Tahap 6: Pengesahan TTE Kepala BAKK & 3 Distribusi Digital Paralel:
     * a. Menyimpan dokumen ke Repositori Arsip Digital
     * b. Mencatat tembusan digital untuk fakultas
     * c. Menerbitkan Surat Cuti Resmi (PDF + TTE) di portal mahasiswa
     */
    public function sahkanTteKepalaBakk(PengajuanCuti $pengajuan, User $kepalaBakk): ArsipSuratCuti
    {
        if ($pengajuan->status !== PengajuanCuti::STATUS_MENUNGGU_TTE) {
            throw new DomainException('Pengajuan tidak berada pada tahap pengesahan TTE Kepala BAKK.');
        }

        $arsip = $pengajuan->arsipSuratCuti;
        if (!$arsip) {
            throw new DomainException('Draf Surat Cuti tidak ditemukan.');
        }

        return DB::transaction(function () use ($pengajuan, $kepalaBakk, $arsip) {
            $now = now();
            $profile = $pengajuan->mahasiswaProfile;
            $hash = hash('sha256', implode('|', [
                $arsip->nomor_surat,
                $profile->nim,
                $kepalaBakk->nip_nim,
                $now->toIso8601String(),
                Str::random(12),
            ]));

            $arsip->update([
                'status' => ArsipSuratCuti::STATUS_TERBIT,
                'tte_hash' => $hash,
                'disahkan_oleh' => $kepalaBakk->id,
                'disahkan_at' => $now,
                'diarsipkan_at' => $now,
                'tembusan_fakultas_at' => $now,
                'tembusan_fakultas_penerima' => "{$profile->fakultas} - Dekan & Koordinator Prodi {$profile->prodi}",
                'diterbitkan_portal_at' => $now,
            ]);

            // Render & simpan PDF resmi ke Repositori Arsip Digital
            $arsip->load(['pengajuanCuti.mahasiswaProfile.user', 'pengajuanCuti.persetujuanAkademiks.penyetuju', 'pengesah']);
            $qrDataUri = $this->qrCodeService->toDataUri(route('verifikasi.tte', ['hash' => $hash]), 120);
            $isDraf = false;
            $pdfOutput = Pdf::loadView('pdf.surat-cuti', compact('arsip', 'qrDataUri', 'isDraf'))
                ->setPaper('a4', 'portrait')
                ->output();

            $filePath = "arsip_surat_cuti/{$pengajuan->kode_pengajuan}.pdf";
            Storage::disk('public')->put($filePath, $pdfOutput);
            $arsip->update(['file_pdf_path' => $filePath]);

            $pengajuan->update(['status' => PengajuanCuti::STATUS_SURAT_TERBIT]);

            $this->log($pengajuan, self::LANE_BAKK, 'Task', 'Mengesahkan Surat Cuti dengan TTE', "Kepala BAKK {$kepalaBakk->name} mengesahkan {$arsip->nomor_surat} dengan TTE (SHA-256: " . substr($hash, 0, 16) . '...).', 'Disahkan', $kepalaBakk->id);
            $this->log($pengajuan, self::LANE_SIAKAD, 'ParallelGateway', 'Mengarsipkan Surat Cuti Digital', "Dokumen disimpan ke Repositori Arsip Digital ({$filePath}).", 'Cabang 1/3');
            $this->log($pengajuan, self::LANE_SIAKAD, 'ParallelGateway', 'Mengirim Tembusan Digital ke Fakultas', "Tembusan digital dikirim ke {$arsip->tembusan_fakultas_penerima}.", 'Cabang 2/3');
            $this->log($pengajuan, self::LANE_SIAKAD, 'ParallelGateway', 'Menerbitkan Surat Cuti di Portal', 'Surat Cuti Resmi (PDF + TTE) tersedia untuk diunduh mahasiswa di portal.', 'Cabang 3/3');

            $this->notify($profile->user, $pengajuan, 'Surat Cuti Resmi (PDF + TTE) Terbit', "Surat Cuti nomor {$arsip->nomor_surat} telah disahkan Kepala BAKK dan dapat diunduh melalui Portal SIAKAD.", 'sukses');

            // Tembusan notifikasi ke Dekan & Kaprodi
            User::where(function ($q) use ($profile) {
                $q->where(fn ($q2) => $q2->where('role', User::ROLE_DEKAN)->where('fakultas', $profile->fakultas))
                  ->orWhere(fn ($q2) => $q2->where('role', User::ROLE_KAPRODI)->where('prodi', $profile->prodi));
            })->get()->each(function (User $u) use ($pengajuan, $arsip, $profile) {
                $this->notify($u, $pengajuan, 'Tembusan Digital Surat Cuti Resmi', "Tembusan Surat Cuti {$arsip->nomor_surat} atas nama {$profile->user->name} ({$profile->nim}) telah diterbitkan BAKK.", 'info');
            });

            return $arsip->fresh();
        });
    }

    /**
     * Toggle simulasi Intermediate Timer Event "Masa Cuti Selesai".
     */
    public function toggleMasaCutiSelesai(PengajuanCuti $pengajuan, bool $selesai, ?User $actor = null): PengajuanCuti
    {
        if ($pengajuan->status !== PengajuanCuti::STATUS_SURAT_TERBIT) {
            throw new DomainException('Simulasi Masa Cuti Selesai hanya tersedia untuk mahasiswa yang surat cutinya telah terbit.');
        }

        $pengajuan->update(['masa_cuti_selesai_simulasi' => $selesai]);

        if ($selesai) {
            $this->log($pengajuan, self::LANE_MAHASISWA, 'IntermediateTimerEvent', 'Masa Cuti Selesai', 'Simulasi timer masa cuti selesai diaktifkan. Mahasiswa dapat mengajukan Aktif Kembali Online.', 'Aktif', $actor?->id);
        }

        return $pengajuan->fresh();
    }

    /**
     * Tahap 7a: Mahasiswa mengajukan Aktif Kembali Online -> SIAKAD menerbitkan VA SPP Semester Aktif.
     */
    public function ajukanAktifKembali(
        PengajuanCuti $pengajuan,
        string $semesterAktifTarget,
        ?string $catatan = null
    ): PengajuanAktifKembali {
        $profile = $pengajuan->mahasiswaProfile;

        if ($profile->status_akademik !== 'Cuti' || $pengajuan->status !== PengajuanCuti::STATUS_SURAT_TERBIT) {
            throw new DomainException('Pengajuan aktif kembali hanya tersedia bagi mahasiswa berstatus Cuti dengan Surat Cuti resmi.');
        }

        if (!$pengajuan->masa_cuti_selesai_simulasi) {
            throw new DomainException('Masa cuti belum ditandai selesai. Aktifkan simulasi Masa Cuti Selesai terlebih dahulu.');
        }

        return DB::transaction(function () use ($pengajuan, $profile, $semesterAktifTarget, $catatan) {
            $kodeAktif = sprintf('AKTIF-UTM-%s-%04d', now()->format('Y'), PengajuanAktifKembali::count() + 1);
            while (PengajuanAktifKembali::where('kode_aktif', $kodeAktif)->exists()) {
                $kodeAktif = sprintf('AKTIF-UTM-%s-%s', now()->format('Y'), strtoupper(Str::random(4)));
            }

            $aktif = PengajuanAktifKembali::create([
                'kode_aktif' => $kodeAktif,
                'pengajuan_cuti_id' => $pengajuan->id,
                'mahasiswa_profile_id' => $profile->id,
                'semester_aktif_target' => $semesterAktifTarget,
                'catatan' => $catatan,
                'status' => PengajuanAktifKembali::STATUS_MENUNGGU_VA,
                'diajukan_at' => now(),
            ]);

            $vaAktif = TagihanVa::create([
                'kode_va' => $this->generateKodeVa('88100', $profile->nim),
                'jenis' => TagihanVa::JENIS_SPP_AKTIF,
                'mahasiswa_profile_id' => $profile->id,
                'pengajuan_cuti_id' => $pengajuan->id,
                'pengajuan_aktif_kembali_id' => $aktif->id,
                'bank_mitra' => 'Bank Mandiri (Host-to-Host UTM)',
                'nominal' => $profile->nominal_ukt,
                'status' => TagihanVa::STATUS_BELUM_BAYAR,
                'expired_at' => now()->addDays(7),
            ]);

            $pengajuan->update(['status' => PengajuanCuti::STATUS_MENUNGGU_AKTIF]);

            $this->log($pengajuan, self::LANE_MAHASISWA, 'Task', 'Mengajukan Aktif Kembali Online', "Permohonan aktif kembali {$kodeAktif} untuk semester {$semesterAktifTarget} diajukan.", null, $profile->user_id);
            $this->log($pengajuan, self::LANE_SIAKAD, 'Task', 'Menerbitkan VA SPP Semester Aktif', "VA {$vaAktif->kode_va} sebesar Rp " . number_format($vaAktif->nominal, 0, ',', '.') . ' diterbitkan.');

            $this->notify($profile->user, $pengajuan, 'VA SPP Semester Aktif Diterbitkan', "Silakan selesaikan pembayaran VA {$vaAktif->kode_va} sebesar Rp " . number_format($vaAktif->nominal, 0, ',', '.') . ' agar status aktif dan akses KRS terbuka.', 'info');

            return $aktif->fresh(['tagihanVaAktif']);
        });
    }

    /**
     * Tahap 7b: Melakukan KRS Online -> End Event: Status Mahasiswa Aktif Kembali.
     *
     * @param array<int, int> $mataKuliahIds
     */
    public function simpanKrsOnline(MahasiswaProfile $profile, array $mataKuliahIds, ?PengajuanAktifKembali $aktif = null): int
    {
        if ($profile->status_akademik !== 'Aktif' || !$profile->akses_krs) {
            throw new DomainException('Akses KRS Online belum terbuka. Status akademik Anda harus Aktif.');
        }

        if (empty($mataKuliahIds)) {
            throw new DomainException('Pilih minimal satu mata kuliah untuk menyimpan KRS.');
        }

        return DB::transaction(function () use ($profile, $mataKuliahIds, $aktif) {
            $aktif = $aktif ?? $profile->pengajuanAktifKembalis()
                ->where('status', PengajuanAktifKembali::STATUS_SIAP_KRS)
                ->latest()
                ->first();

            $semester = $aktif?->semester_aktif_target ?? $profile->semester_berjalan;

            KrsRecord::where('mahasiswa_profile_id', $profile->id)
                ->where('semester', $semester)
                ->delete();

            foreach (array_unique($mataKuliahIds) as $mkId) {
                KrsRecord::create([
                    'mahasiswa_profile_id' => $profile->id,
                    'pengajuan_aktif_kembali_id' => $aktif?->id,
                    'mata_kuliah_id' => $mkId,
                    'semester' => $semester,
                    'status' => 'terdaftar',
                ]);
            }

            $totalSks = KrsRecord::where('mahasiswa_profile_id', $profile->id)
                ->where('semester', $semester)
                ->with('mataKuliah')
                ->get()
                ->sum(fn (KrsRecord $r) => $r->mataKuliah?->sks ?? 0);

            if ($aktif && $aktif->status === PengajuanAktifKembali::STATUS_SIAP_KRS) {
                $aktif->update([
                    'status' => PengajuanAktifKembali::STATUS_SELESAI,
                    'krs_selesai_at' => now(),
                ]);

                $pengajuan = $aktif->pengajuanCuti;
                $pengajuan->update(['status' => PengajuanCuti::STATUS_SELESAI]);

                $this->log($pengajuan, self::LANE_MAHASISWA, 'Task', 'Melakukan KRS Online', "Mahasiswa mengambil " . count(array_unique($mataKuliahIds)) . " mata kuliah ({$totalSks} SKS) pada semester {$semester}.", null, $profile->user_id);
                $this->log($pengajuan, self::LANE_MAHASISWA, 'EndEvent', 'Status Mahasiswa Aktif Kembali', 'Seluruh siklus cuti kuliah dan pengaktifan kembali selesai.');

                $this->notify($profile->user, $pengajuan, 'KRS Tersimpan - Status Aktif Kembali Selesai', "KRS semester {$semester} ({$totalSks} SKS) berhasil disimpan. Seluruh proses aktif kembali telah selesai.", 'sukses');
            }

            return $totalSks;
        });
    }

    private function generateKodePengajuan(): string
    {
        $seq = PengajuanCuti::count() + 1;
        $kode = sprintf('CUTI-UTM-%s-%04d', now()->format('Y'), $seq);
        while (PengajuanCuti::where('kode_pengajuan', $kode)->exists()) {
            $seq++;
            $kode = sprintf('CUTI-UTM-%s-%04d', now()->format('Y'), $seq);
        }

        return $kode;
    }

    private function generateKodeVa(string $prefix, string $nim): string
    {
        $digits = preg_replace('/\D/', '', $nim);
        $va = $prefix . substr($digits, -9) . random_int(10, 99);
        while (TagihanVa::where('kode_va', $va)->exists()) {
            $va = $prefix . substr($digits, -9) . random_int(10, 99);
        }

        return $va;
    }

    private function log(
        PengajuanCuti $pengajuan,
        string $lane,
        string $tipeElemen,
        string $aktivitas,
        ?string $keterangan = null,
        ?string $hasil = null,
        ?int $actorId = null
    ): void {
        AktivitasLog::create([
            'pengajuan_cuti_id' => $pengajuan->id,
            'actor_id' => $actorId,
            'lane' => $lane,
            'tipe_elemen' => $tipeElemen,
            'aktivitas' => $aktivitas,
            'keterangan' => $keterangan,
            'hasil' => $hasil,
        ]);
    }

    private function notify(
        User $user,
        PengajuanCuti $pengajuan,
        string $judul,
        string $pesan,
        string $kategori = 'info'
    ): void {
        Notifikasi::create([
            'user_id' => $user->id,
            'pengajuan_cuti_id' => $pengajuan->id,
            'judul' => $judul,
            'pesan' => $pesan,
            'kategori' => $kategori,
            'dibaca' => false,
        ]);
    }
}
