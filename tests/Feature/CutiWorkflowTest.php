<?php

namespace Tests\Feature;

use App\Models\ArsipSuratCuti;
use App\Models\MataKuliah;
use App\Models\PengajuanAktifKembali;
use App\Models\PengajuanCuti;
use App\Models\TagihanVa;
use App\Models\TanggunganUnit;
use App\Models\User;
use Database\Seeders\TestingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CutiWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(TestingSeeder::class);
    }

    public function test_under_two_semesters_student_is_automatically_rejected(): void
    {
        $mhsE = User::where('email', 'mahasiswa.e@utm.ac.id')->firstOrFail();

        $this->actingAs($mhsE)
            ->get(route('mahasiswa.pengajuan.create'))
            ->assertStatus(200)
            ->assertSee('Pengajuan Cuti Ditolak Otomatis')
            ->assertSee('minimal telah menempuh 2 semester');

        $this->actingAs($mhsE)->post(route('mahasiswa.pengajuan.store'), [
            'semester_target' => '2026/2027 Ganjil',
            'jumlah_semester' => 1,
            'alasan_cuti' => 'Alasan cuti mahasiswa baru semester 1.',
            'surat_izin_ortu' => UploadedFile::fake()->create('izin.pdf', 100, 'application/pdf'),
            'ktm' => UploadedFile::fake()->create('ktm.pdf', 100, 'application/pdf'),
            'khs' => UploadedFile::fake()->create('khs.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('mahasiswa.pengajuan.create'))
          ->assertSessionHas('error');

        $this->assertEquals(0, PengajuanCuti::where('mahasiswa_profile_id', $mhsE->mahasiswaProfile->id)->count());
    }

    public function test_quota_exhausted_student_is_automatically_rejected(): void
    {
        $mhsB = User::where('email', 'mahasiswa.b@utm.ac.id')->firstOrFail();

        $this->actingAs($mhsB)
            ->get(route('mahasiswa.pengajuan.create'))
            ->assertStatus(200)
            ->assertSee('Pengajuan Cuti Ditolak Otomatis');

        $this->actingAs($mhsB)->post(route('mahasiswa.pengajuan.store'), [
            'semester_target' => '2026/2027 Ganjil',
            'jumlah_semester' => 1,
            'alasan_cuti' => 'Alasan cuti untuk pengujian kuota habis di sistem.',
            'surat_izin_ortu' => UploadedFile::fake()->create('izin_ortu.pdf', 120, 'application/pdf'),
            'ktm' => UploadedFile::fake()->create('ktm.pdf', 100, 'application/pdf'),
            'khs' => UploadedFile::fake()->create('khs.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('mahasiswa.pengajuan.create'))
          ->assertSessionHas('error');

        $this->assertEquals(0, PengajuanCuti::where('mahasiswa_profile_id', $mhsB->mahasiswaProfile->id)->count());
    }

    public function test_downloadable_parent_letter_template_has_only_two_signatures(): void
    {
        $mhsA = User::where('email', 'mahasiswa.a@utm.ac.id')->firstOrFail();

        $html = view('pdf.template-surat-izin', [
            'user' => $mhsA,
            'profile' => $mhsA->mahasiswaProfile,
        ])->render();

        $this->assertStringContainsString('Orang Tua / Wali', $html);
        $this->assertStringContainsString('Pemohon,', $html);
        $this->assertStringNotContainsString('Ketua Program Studi', $html);

        $res = $this->actingAs($mhsA)->get(route('mahasiswa.pengajuan.template-izin'));
        $res->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $res->headers->get('content-type'));
    }

    public function test_missing_ktm_or_khs_or_non_pdf_parent_letter_is_rejected(): void
    {
        $mhsA = User::where('email', 'mahasiswa.a@utm.ac.id')->firstOrFail();
        $fakeImage = UploadedFile::fake()->create('bukan_pdf.jpg', 100, 'image/jpeg');

        $this->actingAs($mhsA)->post(route('mahasiswa.pengajuan.store'), [
            'semester_target' => '2026/2027 Ganjil',
            'jumlah_semester' => 1,
            'alasan_cuti' => 'Alasan cuti akademik yang cukup panjang dan valid.',
            'surat_izin_ortu' => $fakeImage,
        ])->assertSessionHasErrors(['surat_izin_ortu', 'ktm', 'khs']);
    }

    public function test_happy_path_unified_approval_va_payment_and_bakk_tte(): void
    {
        $mhsA = User::where('email', 'mahasiswa.a@utm.ac.id')->firstOrFail();
        $pimpinan = User::where('email', 'akademik.ft@utm.ac.id')->firstOrFail();
        $bakk = User::where('email', 'bakk@utm.ac.id')->firstOrFail();
        $admin = User::where('email', 'admin@utm.ac.id')->firstOrFail();

        // 1. Mahasiswa A mengajukan cuti dengan Surat Izin Ortu + KTM + KHS
        $this->actingAs($mhsA)->post(route('mahasiswa.pengajuan.store'), [
            'semester_target' => '2026/2027 Ganjil',
            'jumlah_semester' => 1,
            'alasan_cuti' => 'Keperluan pemulihan kesehatan dan pendampingan keluarga selama satu semester.',
            'surat_izin_ortu' => UploadedFile::fake()->create('izin_ortu_a.pdf', 200, 'application/pdf'),
            'ktm' => UploadedFile::fake()->create('ktm_a.pdf', 150, 'application/pdf'),
            'khs' => UploadedFile::fake()->create('khs_a.pdf', 180, 'application/pdf'),
        ])->assertRedirect();

        $pengajuan = PengajuanCuti::where('mahasiswa_profile_id', $mhsA->mahasiswaProfile->id)->firstOrFail();
        $this->assertEquals(PengajuanCuti::STATUS_MENUNGGU_AKADEMIK, $pengajuan->status);
        $this->assertNotNull($pengajuan->ktm_path);
        $this->assertNotNull($pengajuan->khs_path);
        // Revisi 3: Cukup 1 baris persetujuan terpadu (DPA, Koorprodi, Dekan)
        $this->assertEquals(1, $pengajuan->persetujuanAkademiks()->count());

        // 2. Persetujuan terpadu 1 pintu -> langsung cek tanggungan & terbit VA SPP 25%
        $this->actingAs($pimpinan)->post(route('akademik.putuskan', $pengajuan), [
            'keputusan' => 'disetujui',
            'catatan' => 'Disetujui terpadu oleh DPA, Koorprodi, dan Dekan.',
        ])->assertRedirect(route('akademik.dashboard'));

        $pengajuan->refresh();
        $this->assertEquals(PengajuanCuti::STATUS_MENUNGGU_VA_CUTI, $pengajuan->status);
        $this->assertTrue($pengajuan->cek_perpus_bebas);
        $this->assertTrue($pengajuan->cek_lab_bebas);
        $this->assertTrue($pengajuan->cek_fakultas_bebas);

        $va = $pengajuan->tagihanVaCuti;
        $this->assertNotNull($va);
        $this->assertEquals(1000000, $va->nominal);

        // 3. Simulasi Callback Bank Mitra (Host-to-Host)
        $this->actingAs($admin)->post(route('admin.payment-simulator.callback', $va))
            ->assertRedirect();

        $va->refresh();
        $pengajuan->refresh();
        $mhsA->mahasiswaProfile->refresh();

        $this->assertEquals(TagihanVa::STATUS_LUNAS, $va->status);
        $this->assertEquals('Cuti', $mhsA->mahasiswaProfile->status_akademik);
        $this->assertFalse($mhsA->mahasiswaProfile->akses_krs);
        $this->assertEquals(1, $mhsA->mahasiswaProfile->total_cuti_diambil);
        $this->assertEquals(PengajuanCuti::STATUS_MENUNGGU_TTE, $pengajuan->status);
        $this->assertEquals(ArsipSuratCuti::STATUS_DRAF, $pengajuan->arsipSuratCuti->status);

        // 4. Pengesahan TTE oleh Kepala BAKK
        $this->actingAs($bakk)->post(route('bakk.sahkan-tte', $pengajuan))
            ->assertRedirect(route('bakk.show', $pengajuan));

        $pengajuan->refresh();
        $arsip = $pengajuan->arsipSuratCuti->fresh();

        $this->assertEquals(PengajuanCuti::STATUS_SURAT_TERBIT, $pengajuan->status);
        $this->assertEquals(ArsipSuratCuti::STATUS_TERBIT, $arsip->status);
        $this->assertNotNull($arsip->tte_hash);
        Storage::disk('public')->assertExists($arsip->file_pdf_path);

        // 5. Unduh PDF Surat Cuti Resmi & Halaman Publik Verifikasi TTE
        $download = $this->actingAs($mhsA)->get(route('mahasiswa.pengajuan.unduh-surat', $pengajuan));
        $download->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $download->headers->get('content-type'));

        $this->get(route('verifikasi.tte', ['hash' => $arsip->tte_hash]))
            ->assertStatus(200)
            ->assertSee($arsip->nomor_surat);
    }

    public function test_unified_rejection_rejects_application(): void
    {
        $mhsA = User::where('email', 'mahasiswa.a@utm.ac.id')->firstOrFail();
        $pimpinan = User::where('email', 'akademik.ft@utm.ac.id')->firstOrFail();

        $this->actingAs($mhsA)->post(route('mahasiswa.pengajuan.store'), [
            'semester_target' => '2026/2027 Ganjil',
            'jumlah_semester' => 1,
            'alasan_cuti' => 'Pengajuan cuti untuk pengujian penolakan pimpinan akademik.',
            'surat_izin_ortu' => UploadedFile::fake()->create('izin_ortu.pdf', 150, 'application/pdf'),
            'ktm' => UploadedFile::fake()->create('ktm.pdf', 100, 'application/pdf'),
            'khs' => UploadedFile::fake()->create('khs.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $pengajuan = PengajuanCuti::where('mahasiswa_profile_id', $mhsA->mahasiswaProfile->id)->firstOrFail();

        $this->actingAs($pimpinan)->post(route('akademik.putuskan', $pengajuan), [
            'keputusan' => 'ditolak',
            'catatan' => 'Berkas KHS dan alasan cuti belum sesuai ketentuan akademik.',
        ])->assertRedirect(route('akademik.dashboard'));

        $pengajuan->refresh();
        $this->assertEquals(PengajuanCuti::STATUS_DITOLAK_FAKULTAS, $pengajuan->status);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $mhsA->id,
            'pengajuan_cuti_id' => $pengajuan->id,
            'kategori' => 'penolakan',
        ]);
    }

    public function test_unit_clearance_requires_student_letter_upload_before_admin_verification(): void
    {
        $mhsC = User::where('email', 'mahasiswa.c@utm.ac.id')->firstOrFail();
        $pimpinan = User::where('email', 'akademik.ft@utm.ac.id')->firstOrFail();
        $admin = User::where('email', 'admin@utm.ac.id')->firstOrFail();

        $this->actingAs($mhsC)->post(route('mahasiswa.pengajuan.store'), [
            'semester_target' => '2026/2027 Ganjil',
            'jumlah_semester' => 1,
            'alasan_cuti' => 'Keperluan keluarga mendesak selama satu semester di luar kota.',
            'surat_izin_ortu' => UploadedFile::fake()->create('izin_ortu_c.pdf', 150, 'application/pdf'),
            'ktm' => UploadedFile::fake()->create('ktm_c.pdf', 100, 'application/pdf'),
            'khs' => UploadedFile::fake()->create('khs_c.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $pengajuan = PengajuanCuti::where('mahasiswa_profile_id', $mhsC->mahasiswaProfile->id)->firstOrFail();

        // Pimpinan akademik menyetujui (1 persetujuan terpadu)
        $this->actingAs($pimpinan)->post(route('akademik.putuskan', $pengajuan), ['keputusan' => 'disetujui']);

        // Karena punya tanggungan Perpus & Lab -> status menunggu_bebas_tanggungan
        $pengajuan->refresh();
        $this->assertEquals(PengajuanCuti::STATUS_MENUNGGU_TANGGUNGAN, $pengajuan->status);
        $this->assertFalse($pengajuan->cek_perpus_bebas);
        $this->assertFalse($pengajuan->cek_lab_bebas);
        $this->assertTrue($pengajuan->cek_fakultas_bebas);

        $tanggunganList = TanggunganUnit::where('mahasiswa_profile_id', $mhsC->mahasiswaProfile->id)->get();
        $firstTanggungan = $tanggunganList->first();

        // Admin mencoba mengubah status menjadi Bebas SEBELUM mahasiswa upload surat -> ditolak!
        $this->actingAs($admin)
            ->patch(route('admin.tanggungan.toggle', $firstTanggungan))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertEquals(TanggunganUnit::STATUS_AKTIF, $firstTanggungan->fresh()->status);

        // Mahasiswa C mengunggah Surat Bebas Tanggungan (PDF) untuk tiap unit, lalu Admin SIAKAD memverifikasi & mengubah status
        foreach ($tanggunganList as $t) {
            $suratPdf = UploadedFile::fake()->create("bebas_{$t->unit}.pdf", 120, 'application/pdf');
            $this->actingAs($mhsC)
                ->post(route('mahasiswa.pengajuan.unggah-bebas', [$pengajuan, $t]), [
                    'surat_bebas' => $suratPdf,
                ])
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->assertTrue($t->fresh()->sudahUnggahSurat());

            $this->actingAs($admin)
                ->patch(route('admin.tanggungan.toggle', $t))
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->assertEquals(TanggunganUnit::STATUS_BEBAS, $t->fresh()->status);
        }

        // Begitu seluruh tanggungan diverifikasi Admin SIAKAD -> otomatis lolos bebas tanggungan & VA SPP 25% terbit
        $pengajuan->refresh();
        $this->assertEquals(PengajuanCuti::STATUS_MENUNGGU_VA_CUTI, $pengajuan->status);
        $this->assertNotNull($pengajuan->tagihanVaCuti);
    }

    public function test_reactivation_va_callback_and_krs_online_flow_with_student_d(): void
    {
        $mhsD = User::where('email', 'mahasiswa.d@utm.ac.id')->firstOrFail();
        $admin = User::where('email', 'admin@utm.ac.id')->firstOrFail();
        $pengajuanD = PengajuanCuti::where('mahasiswa_profile_id', $mhsD->mahasiswaProfile->id)->firstOrFail();

        $this->actingAs($mhsD)->get(route('mahasiswa.krs.index'))
            ->assertStatus(200)
            ->assertSee('Akses KRS Online Terkunci');

        $this->actingAs($mhsD)->post(route('mahasiswa.pengajuan.toggle-masa-cuti', $pengajuanD), [
            'selesai' => '1',
        ])->assertRedirect();

        $this->actingAs($mhsD)->post(route('mahasiswa.aktif-kembali.store', $pengajuanD), [
            'semester_aktif_target' => '2026/2027 Genap',
            'catatan' => 'Siap mengikuti perkuliahan semester genap.',
        ])->assertRedirect(route('mahasiswa.aktif-kembali.index'));

        $aktif = PengajuanAktifKembali::where('pengajuan_cuti_id', $pengajuanD->id)->firstOrFail();
        $vaAktif = $aktif->tagihanVaAktif;
        $this->assertNotNull($vaAktif);

        $this->actingAs($admin)->postJson(route('admin.payment-gateway.api-callback'), [
            'kode_va' => $vaAktif->kode_va,
            'channel' => 'Bank Mandiri Host-to-Host',
        ])->assertStatus(200)
          ->assertJsonPath('status', 'success')
          ->assertJsonPath('data.status', 'lunas');

        $mhsD->mahasiswaProfile->refresh();
        $aktif->refresh();
        $this->assertEquals('Aktif', $mhsD->mahasiswaProfile->status_akademik);
        $this->assertTrue($mhsD->mahasiswaProfile->akses_krs);
        $this->assertEquals(PengajuanAktifKembali::STATUS_SIAP_KRS, $aktif->status);

        $mkIds = MataKuliah::limit(3)->pluck('id')->all();
        $this->actingAs($mhsD)->post(route('mahasiswa.krs.store'), [
            'mata_kuliah_ids' => $mkIds,
        ])->assertRedirect(route('mahasiswa.krs.index'));

        $aktif->refresh();
        $pengajuanD->refresh();
        $this->assertEquals(PengajuanAktifKembali::STATUS_SELESAI, $aktif->status);
        $this->assertEquals(PengajuanCuti::STATUS_SELESAI, $pengajuanD->status);
        $this->assertEquals(3, $mhsD->mahasiswaProfile->krsRecords()->count());
    }
}
