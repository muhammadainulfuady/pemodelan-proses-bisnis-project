<?php

namespace Database\Seeders;

use App\Models\AktivitasLog;
use App\Models\ArsipSuratCuti;
use App\Models\MahasiswaProfile;
use App\Models\Notifikasi;
use App\Models\PengajuanCuti;
use App\Models\PersetujuanAkademik;
use App\Models\TagihanVa;
use App\Models\TanggunganUnit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestingSeeder extends Seeder
{
    /**
     * Seeder skenario uji lengkap (dipanggil via php artisan db:seed --class=TestingSeeder):
     * - Mahasiswa A: aktif, kuota cuti tersedia (0/2), bebas tanggungan (happy path).
     * - Mahasiswa B: kuota cuti sudah habis (2/2) (uji penolakan otomatis awal).
     * - Mahasiswa C: aktif, memiliki tanggungan aktif di Perpustakaan & Laboratorium (uji loop tanggungan).
     * - Mahasiswa D: sedang berstatus Cuti dengan Surat Cuti TTE terbit (uji alur Aktif Kembali & KRS).
     */
    public function run(): void
    {
        $this->call(FreshSeeder::class);

        $password = Hash::make('password');
        $pimpinan = User::where('email', 'akademik.ft@utm.ac.id')->firstOrFail();
        $bakk = User::where('email', 'bakk@utm.ac.id')->firstOrFail();
        $admin = User::where('email', 'admin@utm.ac.id')->firstOrFail();

        // Mahasiswa A: Happy Path (4 semester ditempuh, aktif, kuota 0/2, bebas tanggungan)
        $mhsA = User::updateOrCreate(
            ['email' => 'mahasiswa.a@utm.ac.id'],
            [
                'name' => 'Aulia Rahman (Mahasiswa A)',
                'password' => $password,
                'role' => User::ROLE_MAHASISWA,
                'nip_nim' => '240411100001',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'jabatan' => 'Mahasiswa S1',
            ]
        );
        MahasiswaProfile::updateOrCreate(
            ['user_id' => $mhsA->id],
            [
                'dpa_id' => $pimpinan->id,
                'nim' => '240411100001',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'angkatan' => 2024,
                'semester_studi_tempuh' => 4,
                'semester_berjalan' => '2026/2027 Ganjil',
                'status_akademik' => 'Aktif',
                'total_cuti_diambil' => 0,
                'max_kuota_cuti' => 2,
                'nominal_ukt' => 4000000,
                'akses_krs' => true,
            ]
        );

        // Mahasiswa B: Kuota Cuti Habis (2/2) -> Uji Penolakan Otomatis Awal
        $mhsB = User::updateOrCreate(
            ['email' => 'mahasiswa.b@utm.ac.id'],
            [
                'name' => 'Bima Sakti (Mahasiswa B)',
                'password' => $password,
                'role' => User::ROLE_MAHASISWA,
                'nip_nim' => '220411100002',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'jabatan' => 'Mahasiswa S1',
            ]
        );
        MahasiswaProfile::updateOrCreate(
            ['user_id' => $mhsB->id],
            [
                'dpa_id' => $pimpinan->id,
                'nim' => '220411100002',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'angkatan' => 2022,
                'semester_studi_tempuh' => 6,
                'semester_berjalan' => '2026/2027 Ganjil',
                'status_akademik' => 'Aktif',
                'total_cuti_diambil' => 2,
                'max_kuota_cuti' => 2,
                'nominal_ukt' => 4000000,
                'akses_krs' => true,
            ]
        );

        // Mahasiswa E: Baru Menempuh 1 Semester (< 2 Semester) -> Uji Penolakan Otomatis Syarat Minimal 2 Semester
        $mhsE = User::updateOrCreate(
            ['email' => 'mahasiswa.e@utm.ac.id'],
            [
                'name' => 'Eka Putra (Mahasiswa Baru)',
                'password' => $password,
                'role' => User::ROLE_MAHASISWA,
                'nip_nim' => '260411100005',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'jabatan' => 'Mahasiswa S1',
            ]
        );
        MahasiswaProfile::updateOrCreate(
            ['user_id' => $mhsE->id],
            [
                'dpa_id' => $pimpinan->id,
                'nim' => '260411100005',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'angkatan' => 2026,
                'semester_studi_tempuh' => 1,
                'semester_berjalan' => '2026/2027 Ganjil',
                'status_akademik' => 'Aktif',
                'total_cuti_diambil' => 0,
                'max_kuota_cuti' => 2,
                'nominal_ukt' => 4000000,
                'akses_krs' => true,
            ]
        );

        // Mahasiswa C: Aktif + Tanggungan Perpustakaan & Laboratorium -> Uji Upload Surat & Verifikasi Admin SIAKAD
        $mhsC = User::updateOrCreate(
            ['email' => 'mahasiswa.c@utm.ac.id'],
            [
                'name' => 'Citra Dewi Lestari (Mahasiswa C)',
                'password' => $password,
                'role' => User::ROLE_MAHASISWA,
                'nip_nim' => '240411100003',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'jabatan' => 'Mahasiswa S1',
            ]
        );
        $profileC = MahasiswaProfile::updateOrCreate(
            ['user_id' => $mhsC->id],
            [
                'dpa_id' => $pimpinan->id,
                'nim' => '240411100003',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'angkatan' => 2024,
                'semester_studi_tempuh' => 4,
                'semester_berjalan' => '2026/2027 Ganjil',
                'status_akademik' => 'Aktif',
                'total_cuti_diambil' => 0,
                'max_kuota_cuti' => 2,
                'nominal_ukt' => 4400000,
                'akses_krs' => true,
            ]
        );

        if (TanggunganUnit::where('mahasiswa_profile_id', $profileC->id)->count() === 0) {
            TanggunganUnit::create([
                'mahasiswa_profile_id' => $profileC->id,
                'unit' => TanggunganUnit::UNIT_PERPUSTAKAAN,
                'deskripsi' => 'Keterlambatan pengembalian 2 buku referensi di UPT Perpustakaan UTM',
                'nominal' => 30000,
                'status' => TanggunganUnit::STATUS_AKTIF,
                'updated_by' => $admin->id,
            ]);
            TanggunganUnit::create([
                'mahasiswa_profile_id' => $profileC->id,
                'unit' => TanggunganUnit::UNIT_LABORATORIUM,
                'deskripsi' => 'Peminjaman modul praktikum mikrokontroler Laboratorium Sistem Cerdas',
                'nominal' => 50000,
                'status' => TanggunganUnit::STATUS_AKTIF,
                'updated_by' => $admin->id,
            ]);
        }

        // Mahasiswa D: Status Cuti + Surat Cuti TTE Sudah Terbit -> Uji Alur Aktif Kembali & KRS
        $mhsD = User::updateOrCreate(
            ['email' => 'mahasiswa.d@utm.ac.id'],
            [
                'name' => 'Dimas Pratama (Mahasiswa D)',
                'password' => $password,
                'role' => User::ROLE_MAHASISWA,
                'nip_nim' => '230411100004',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'jabatan' => 'Mahasiswa S1',
            ]
        );
        $profileD = MahasiswaProfile::updateOrCreate(
            ['user_id' => $mhsD->id],
            [
                'dpa_id' => $pimpinan->id,
                'nim' => '230411100004',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'angkatan' => 2023,
                'semester_studi_tempuh' => 5,
                'semester_berjalan' => '2026/2027 Ganjil',
                'status_akademik' => 'Cuti',
                'total_cuti_diambil' => 1,
                'max_kuota_cuti' => 2,
                'nominal_ukt' => 4000000,
                'akses_krs' => false,
            ]
        );

        if (!PengajuanCuti::where('kode_pengajuan', 'CUTI-UTM-2026-0001')->exists()) {
            $now = now();
            $pengajuanD = PengajuanCuti::create([
                'kode_pengajuan' => 'CUTI-UTM-2026-0001',
                'mahasiswa_profile_id' => $profileD->id,
                'semester_target' => '2026/2027 Ganjil',
                'jumlah_semester' => 1,
                'alasan_cuti' => 'Pemulihan kesehatan pasca operasi sesuai surat keterangan medis rumah sakit selama satu semester.',
                'surat_izin_ortu_path' => 'surat_izin_ortu/sample_izin_ortu_dimas.pdf',
                'surat_izin_ortu_nama' => 'Surat_Izin_Orang_Tua_Dimas_Pratama.pdf',
                'ktm_path' => 'dokumen_ktm/sample_ktm_dimas.pdf',
                'ktm_nama' => 'KTM_Dimas_Pratama.pdf',
                'khs_path' => 'dokumen_khs/sample_khs_dimas.pdf',
                'khs_nama' => 'KHS_Dimas_Pratama.pdf',
                'status' => PengajuanCuti::STATUS_SURAT_TERBIT,
                'validasi_aktif_lolos' => true,
                'validasi_semester_lolos' => true,
                'validasi_kuota_lolos' => true,
                'cek_perpus_bebas' => true,
                'cek_lab_bebas' => true,
                'cek_fakultas_bebas' => true,
                'jumlah_cek_tanggungan' => 1,
                'masa_cuti_selesai_simulasi' => false,
            ]);

            PersetujuanAkademik::create([
                'pengajuan_cuti_id' => $pengajuanD->id,
                'role_penyetuju' => PersetujuanAkademik::ROLE_TERPADU,
                'penyetuju_id' => $pimpinan->id,
                'status' => PersetujuanAkademik::STATUS_DISETUJUI,
                'catatan' => 'Disetujui terpadu oleh Pimpinan Akademik (DPA, Koorprodi, & Dekan) Fakultas Teknik UTM.',
                'diputuskan_at' => $now->copy()->subDays(30),
            ]);

            TagihanVa::create([
                'kode_va' => '88025230411100004',
                'jenis' => TagihanVa::JENIS_SPP_CUTI_25,
                'mahasiswa_profile_id' => $profileD->id,
                'pengajuan_cuti_id' => $pengajuanD->id,
                'bank_mitra' => 'Bank Mandiri (Host-to-Host UTM)',
                'nominal' => 1000000,
                'status' => TagihanVa::STATUS_LUNAS,
                'bank_reference' => 'H2H-BMRI-20260001',
                'channel_pembayaran' => 'Host-to-Host Payment Gateway',
                'expired_at' => $now->copy()->subDays(25),
                'paid_at' => $now->copy()->subDays(28),
                'verified_by' => $admin->id,
            ]);

            ArsipSuratCuti::create([
                'pengajuan_cuti_id' => $pengajuanD->id,
                'nomor_surat' => '0001/UN46.1/KM/CUTI/2026',
                'status' => ArsipSuratCuti::STATUS_TERBIT,
                'tte_hash' => hash('sha256', '0001/UN46.1/KM/CUTI/2026|230411100004|BAKK-UTM'),
                'disahkan_oleh' => $bakk->id,
                'disahkan_at' => $now->copy()->subDays(27),
                'diarsipkan_at' => $now->copy()->subDays(27),
                'tembusan_fakultas_at' => $now->copy()->subDays(27),
                'tembusan_fakultas_penerima' => 'Fakultas Teknik - Dekan & Koordinator Prodi Teknik Informatika',
                'diterbitkan_portal_at' => $now->copy()->subDays(27),
                'diunduh_mahasiswa_at' => $now->copy()->subDays(26),
            ]);

            $logs = [
                ['Mahasiswa', 'StartEvent', 'Kebutuhan Cuti Kuliah Muncul', 'Pengajuan dimulai melalui menu cuti Portal SIAKAD UTM.', null, $mhsD->id],
                ['Sistem SIAKAD Terintegrasi', 'ParallelGateway', 'Validasi Kelayakan Awal (Status Aktif, Min. 2 Semester, & Kuota Cuti)', 'Status akademik Aktif, masa studi 5 semester (min. 2), dan kuota cuti 0/2 memenuhi syarat.', 'Memenuhi', null],
                ['Mahasiswa', 'Task', 'Mengunduh Template & Mengunggah Syarat Cuti (Surat Izin Ortu, KTM, KHS)', 'Dokumen Surat Izin Orang Tua, KTM, dan KHS berhasil diunggah.', null, $mhsD->id],
                ['Pimpinan Akademik (DPA, Koorprodi, Dekan)', 'Task', 'Memverifikasi & Menyetujui Cuti (DPA, Koorprodi, Dekan)', 'Pimpinan akademik menyetujui pengajuan cuti secara terpadu.', 'Disetujui', $pimpinan->id],
                ['Sistem SIAKAD Terintegrasi', 'ParallelGateway', 'Pemeriksaan Bebas Tanggungan Unit (Perpus, Lab, Fakultas)', 'Seluruh unit terintegrasi menyatakan bebas tanggungan.', 'Bebas', null],
                ['Bank Mitra (Payment Gateway)', 'Task', 'Memverifikasi Pembayaran VA SPP (25%)', 'Pembayaran VA 88025230411100004 sebesar Rp 1.000.000 terverifikasi Host-to-Host.', 'Lunas', $admin->id],
                ['Sistem SIAKAD Terintegrasi', 'ParallelGateway', 'Mengubah Status Menjadi Cuti & Membuat Draf Surat Cuti Digital', 'Status akademik diperbarui menjadi Cuti dan draf nomor 0001/UN46.1/KM/CUTI/2026 dibuat.', 'Selesai', null],
                ['Kepala BAKK', 'Task', 'Mengesahkan Surat Cuti dengan TTE', 'Surat cuti disahkan dengan TTE SHA-256 dan QR Code verifikasi.', 'Terbit', $bakk->id],
                ['Sistem SIAKAD Terintegrasi', 'ParallelGateway', 'Arsip Digital, Tembusan Fakultas, & Terbit Portal', 'Surat cuti resmi diarsipkan, dikirim tembusan ke Fakultas Teknik, dan diterbitkan di portal.', 'Selesai', null],
            ];

            foreach ($logs as [$lane, $tipe, $akt, $ket, $hasil, $actorId]) {
                AktivitasLog::create([
                    'pengajuan_cuti_id' => $pengajuanD->id,
                    'actor_id' => $actorId,
                    'lane' => $lane,
                    'tipe_elemen' => $tipe,
                    'aktivitas' => $akt,
                    'keterangan' => $ket,
                    'hasil' => $hasil,
                ]);
            }

            Notifikasi::create([
                'user_id' => $mhsD->id,
                'pengajuan_cuti_id' => $pengajuanD->id,
                'judul' => 'Surat Cuti Resmi (TTE) Telah Terbit',
                'pesan' => 'Surat Cuti nomor 0001/UN46.1/KM/CUTI/2026 telah disahkan Kepala BAKK dan dapat diunduh pada portal.',
                'kategori' => 'sukses',
                'dibaca' => false,
            ]);
        }
    }
}
