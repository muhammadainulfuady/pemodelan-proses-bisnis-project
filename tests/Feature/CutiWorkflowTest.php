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

    public function test_quota_exhausted_student_is_automatically_rejected(): void
    {
        $mhsB = User::where('email', 'mahasiswa.b@utm.ac.id')->firstOrFail();

        $this->actingAs($mhsB)
            ->get(route('mahasiswa.pengajuan.create'))
            ->assertStatus(200)
            ->assertSee('Pengajuan Cuti Ditolak Otomatis');

        $pdf = UploadedFile::fake()->create('izin_ortu.pdf', 120, 'application/pdf');

        $this->actingAs($mhsB)->post(route('mahasiswa.pengajuan.store'), [
            'semester_target' => '2026/2027 Ganjil',
            'jumlah_semester' => 1,
            'alasan_cuti' => 'Alasan cuti untuk pengujian kuota habis di sistem.',
            'surat_izin_ortu' => $pdf,
        ])->assertRedirect(route('mahasiswa.pengajuan.create'))
          ->assertSessionHas('error');

        $this->assertEquals(0, PengajuanCuti::where('mahasiswa_profile_id', $mhsB->mahasiswaProfile->id)->count());
    }

    public function test_non_pdf_parent_permission_upload_is_rejected(): void
    {
        $mhsA = User::where('email', 'mahasiswa.a@utm.ac.id')->firstOrFail();
        $fakeImage = UploadedFile::fake()->create('bukan_pdf.jpg', 100, 'image/jpeg');

        $this->actingAs($mhsA)->post(route('mahasiswa.pengajuan.store'), [
            'semester_target' => '2026/2027 Ganjil',
            'jumlah_semester' => 1,
            'alasan_cuti' => 'Alasan cuti akademik yang cukup panjang dan valid.',
            'surat_izin_ortu' => $fakeImage,
        ])->assertSessionHasErrors('surat_izin_ortu');
    }

    public function test_happy_path_parallel_approval_va_payment_and_bakk_tte(): void
    {
        $mhsA = User::where('email', 'mahasiswa.a@utm.ac.id')->firstOrFail();
        $dpa = User::where('email', 'dpa.tif@utm.ac.id')->firstOrFail();
        $kaprodi = User::where('email', 'kaprodi.tif@utm.ac.id')->firstOrFail();
        $dekan = User::where('email', 'dekan.ft@utm.ac.id')->firstOrFail();
        $bakk = User::where('email', 'bakk@utm.ac.id')->firstOrFail();
        $admin = User::where('email', 'admin@utm.ac.id')->firstOrFail();

        $pdf = UploadedFile::fake()->create('izin_ortu_a.pdf', 200, 'application/pdf');

        // 1. Mahasiswa A mengajukan cuti
        $this->actingAs($mhsA)->post(route('mahasiswa.pengajuan.store'), [
            'semester_target' => '2026/2027 Ganjil',
            'jumlah_semester' => 1,
            'alasan_cuti' => 'Keperluan pemulihan kesehatan dan pendampingan keluarga selama satu semester.',
            'surat_izin_ortu' => $pdf,
        ])->assertRedirect();

        $pengajuan = PengajuanCuti::where('mahasiswa_profile_id', $mhsA->mahasiswaProfile->id)->firstOrFail();
        $this->assertEquals(PengajuanCuti::STATUS_MENUNGGU_AKADEMIK, $pengajuan->status);
        $this->assertEquals(3, $pengajuan->persetujuanAkademiks()->count());

        // 2. Persetujuan paralel: DPA -> tetap menunggu, Kaprodi -> tetap menunggu, Dekan -> otomatis cek tanggungan & terbit VA SPP 25%
        $this->actingAs($dpa)->post(route('akademik.putuskan', $pengajuan), [
            'keputusan' => 'disetujui',
            'catatan' => 'Disetujui DPA.',
        ])->assertRedirect(route('akademik.dashboard'));
        $this->assertEquals(PengajuanCuti::STATUS_MENUNGGU_AKADEMIK, $pengajuan->fresh()->status);

        $this->actingAs($kaprodi)->post(route('akademik.putuskan', $pengajuan), [
            'keputusan' => 'disetujui',
            'catatan' => 'Disetujui Kaprodi.',
        ])->assertRedirect(route('akademik.dashboard'));
        $this->assertEquals(PengajuanCuti::STATUS_MENUNGGU_AKADEMIK, $pengajuan->fresh()->status);

        $this->actingAs($dekan)->post(route('akademik.putuskan', $pengajuan), [
            'keputusan' => 'disetujui',
            'catatan' => 'Disetujui Dekan.',
        ])->assertRedirect(route('akademik.dashboard'));

        $pengajuan->refresh();
        $this->assertEquals(PengajuanCuti::STATUS_MENUNGGU_VA_CUTI, $pengajuan->status);
        $this->assertTrue($pengajuan->cek_perpus_bebas);
        $this->assertTrue($pengajuan->cek_lab_bebas);
        $this->assertTrue($pengajuan->cek_fakultas_bebas);

        $va = $pengajuan->tagihanVaCuti;
        $this->assertNotNull($va);
        $this->assertEquals(1000000, $va->nominal); // 25% dari 4.000.000

        // 3. Simulasi Callback Bank Mitra (Host-to-Host) via Admin Simulator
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

        // 4. Pengesahan TTE oleh Kepala BAKK -> Arsip Digital + Tembusan Fakultas + Terbit Portal
        $this->actingAs($bakk)->post(route('bakk.sahkan-tte', $pengajuan))
            ->assertRedirect(route('bakk.show', $pengajuan));

        $pengajuan->refresh();
        $arsip = $pengajuan->arsipSuratCuti->fresh();

        $this->assertEquals(PengajuanCuti::STATUS_SURAT_TERBIT, $pengajuan->status);
        $this->assertEquals(ArsipSuratCuti::STATUS_TERBIT, $arsip->status);
        $this->assertNotNull($arsip->tte_hash);
        $this->assertNotNull($arsip->diarsipkan_at);
        $this->assertNotNull($arsip->tembusan_fakultas_at);
        $this->assertNotNull($arsip->diterbitkan_portal_at);
        Storage::disk('public')->assertExists($arsip->file_pdf_path);

        // 5. Unduh PDF Surat Cuti Resmi & Halaman Publik Verifikasi TTE
        $download = $this->actingAs($mhsA)->get(route('mahasiswa.pengajuan.unduh-surat', $pengajuan));
        $download->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $download->headers->get('content-type'));

        $this->get(route('verifikasi.tte', ['hash' => $arsip->tte_hash]))
            ->assertStatus(200)
            ->assertSee($arsip->nomor_surat);
    }

    public function test_single_rejection_in_parallel_approval_rejects_application(): void
    {
        $mhsA = User::where('email', 'mahasiswa.a@utm.ac.id')->firstOrFail();
        $kaprodi = User::where('email', 'kaprodi.tif@utm.ac.id')->firstOrFail();

        $pdf = UploadedFile::fake()->create('izin_ortu.pdf', 150, 'application/pdf');
        $this->actingAs($mhsA)->post(route('mahasiswa.pengajuan.store'), [
            'semester_target' => '2026/2027 Ganjil',
            'jumlah_semester' => 1,
            'alasan_cuti' => 'Pengajuan cuti untuk pengujian penolakan oleh Kaprodi.',
            'surat_izin_ortu' => $pdf,
        ])->assertRedirect();

        $pengajuan = PengajuanCuti::where('mahasiswa_profile_id', $mhsA->mahasiswaProfile->id)->firstOrFail();

        $this->actingAs($kaprodi)->post(route('akademik.putuskan', $pengajuan), [
            'keputusan' => 'ditolak',
            'catatan' => 'Alasan cuti belum sesuai ketentuan akademik prodi.',
        ])->assertRedirect(route('akademik.dashboard'));

        $pengajuan->refresh();
        $this->assertEquals(PengajuanCuti::STATUS_DITOLAK_FAKULTAS, $pengajuan->status);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $mhsA->id,
            'pengajuan_cuti_id' => $pengajuan->id,
            'kategori' => 'penolakan',
        ]);
    }

    public function test_unit_clearance_loop_with_student_c(): void
    {
        $mhsC = User::where('email', 'mahasiswa.c@utm.ac.id')->firstOrFail();
        $dpa = User::where('email', 'dpa.tif@utm.ac.id')->firstOrFail();
        $kaprodi = User::where('email', 'kaprodi.tif@utm.ac.id')->firstOrFail();
        $dekan = User::where('email', 'dekan.ft@utm.ac.id')->firstOrFail();
        $admin = User::where('email', 'admin@utm.ac.id')->firstOrFail();

        $pdf = UploadedFile::fake()->create('izin_ortu_c.pdf', 150, 'application/pdf');
        $this->actingAs($mhsC)->post(route('mahasiswa.pengajuan.store'), [
            'semester_target' => '2026/2027 Ganjil',
            'jumlah_semester' => 1,
            'alasan_cuti' => 'Keperluan keluarga mendesak selama satu semester di luar kota.',
            'surat_izin_ortu' => $pdf,
        ])->assertRedirect();

        $pengajuan = PengajuanCuti::where('mahasiswa_profile_id', $mhsC->mahasiswaProfile->id)->firstOrFail();

        // Ketiga pimpinan akademik menyetujui
        $this->actingAs($dpa)->post(route('akademik.putuskan', $pengajuan), ['keputusan' => 'disetujui']);
        $this->actingAs($kaprodi)->post(route('akademik.putuskan', $pengajuan), ['keputusan' => 'disetujui']);
        $this->actingAs($dekan)->post(route('akademik.putuskan', $pengajuan), ['keputusan' => 'disetujui']);

        // Karena punya tanggungan Perpus & Lab -> status menunggu_bebas_tanggungan
        $pengajuan->refresh();
        $this->assertEquals(PengajuanCuti::STATUS_MENUNGGU_TANGGUNGAN, $pengajuan->status);
        $this->assertFalse($pengajuan->cek_perpus_bebas);
        $this->assertFalse($pengajuan->cek_lab_bebas);
        $this->assertTrue($pengajuan->cek_fakultas_bebas);
        $this->assertEquals(1, $pengajuan->jumlah_cek_tanggungan);

        // Cek ulang saat tanggungan belum bebas -> tetap menunggu, iterasi naik ke 2
        $this->actingAs($mhsC)->post(route('mahasiswa.pengajuan.cek-ulang', $pengajuan))->assertRedirect();
        $pengajuan->refresh();
        $this->assertEquals(PengajuanCuti::STATUS_MENUNGGU_TANGGUNGAN, $pengajuan->status);
        $this->assertEquals(2, $pengajuan->jumlah_cek_tanggungan);

        // Admin SIAKAD membebaskan seluruh tanggungan Mahasiswa C
        foreach (TanggunganUnit::where('mahasiswa_profile_id', $mhsC->mahasiswaProfile->id)->get() as $t) {
            $this->actingAs($admin)->patch(route('admin.tanggungan.toggle', $t))->assertRedirect();
        }

        // Cek ulang -> lolos bebas tanggungan -> VA SPP 25% otomatis terbit
        $this->actingAs($mhsC)->post(route('mahasiswa.pengajuan.cek-ulang', $pengajuan))->assertRedirect();
        $pengajuan->refresh();
        $this->assertEquals(PengajuanCuti::STATUS_MENUNGGU_VA_CUTI, $pengajuan->status);
        $this->assertEquals(3, $pengajuan->jumlah_cek_tanggungan);
        $this->assertNotNull($pengajuan->tagihanVaCuti);
    }

    public function test_reactivation_va_callback_and_krs_online_flow_with_student_d(): void
    {
        $mhsD = User::where('email', 'mahasiswa.d@utm.ac.id')->firstOrFail();
        $admin = User::where('email', 'admin@utm.ac.id')->firstOrFail();
        $pengajuanD = PengajuanCuti::where('mahasiswa_profile_id', $mhsD->mahasiswaProfile->id)->firstOrFail();

        // Saat masih Cuti, menu KRS terkunci
        $this->actingAs($mhsD)->get(route('mahasiswa.krs.index'))
            ->assertStatus(200)
            ->assertSee('Akses KRS Online Terkunci');

        // 1. Toggle simulasi Masa Cuti Selesai
        $this->actingAs($mhsD)->post(route('mahasiswa.pengajuan.toggle-masa-cuti', $pengajuanD), [
            'selesai' => '1',
        ])->assertRedirect();

        // 2. Ajukan Aktif Kembali Online -> terbit VA SPP Semester Aktif
        $this->actingAs($mhsD)->post(route('mahasiswa.aktif-kembali.store', $pengajuanD), [
            'semester_aktif_target' => '2026/2027 Genap',
            'catatan' => 'Siap mengikuti perkuliahan semester genap.',
        ])->assertRedirect(route('mahasiswa.aktif-kembali.index'));

        $aktif = PengajuanAktifKembali::where('pengajuan_cuti_id', $pengajuanD->id)->firstOrFail();
        $vaAktif = $aktif->tagihanVaAktif;
        $this->assertNotNull($vaAktif);
        $this->assertEquals(TagihanVa::JENIS_SPP_AKTIF, $vaAktif->jenis);

        // 3. Verifikasi VA via JSON API Callback Payment Gateway Bank Mitra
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

        // 4. Isi KRS Online -> proses selesai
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
