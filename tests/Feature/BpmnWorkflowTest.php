<?php

namespace Tests\Feature;

use App\Mail\SuratAkademikMail;
use App\Models\BerkasCuti;
use App\Models\Mahasiswa;
use App\Models\NotifikasiPortal;
use App\Models\PengajuanCuti;
use App\Models\PengaturanBakk;
use App\Models\PengaturanJurusan;
use App\Models\TunggakanUnit;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BpmnWorkflowTest extends TestCase
{
    private User $mahasiswaUser;

    private User $mahasiswa2User;

    private User $unitUser;

    private User $keuanganUser;

    private User $jurusanUser;

    private User $bakkUser;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.connections.mysql_unit', Config::get('database.connections.sqlite'));
        DB::purge('mysql_unit');

        Schema::create('mahasiswa', function (Blueprint $table): void {
            $table->id();
            $table->string('nim')->unique();
            $table->string('nama');
            $table->string('email')->default('raka.pratama@student.univ.ac.id');
            $table->string('prodi')->default('Teknik Informatika');
            $table->string('fakultas')->default('Fakultas Teknik');
            $table->unsignedTinyInteger('semester')->default(4);
            $table->string('status_akademik')->default('aktif');
            $table->unsignedInteger('total_sks')->default(72);
            $table->boolean('is_pelanggaran')->default(false);
            $table->unsignedTinyInteger('jumlah_cuti')->default(0);
            $table->boolean('is_ukt_lunas')->default(true);
            $table->boolean('is_krs_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('mahasiswa');
            $table->unsignedBigInteger('mahasiswa_id')->nullable();
            $table->timestamps();
        });

        Schema::create('pengajuan_cuti', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('mahasiswa_id');
            $table->string('semester_cuti')->nullable();
            $table->unsignedTinyInteger('lama_cuti_semester')->default(1);
            $table->text('alasan');
            $table->string('status')->default('PROSES_PARALEL');
            $table->string('dpa_status')->default('menunggu');
            $table->string('unit_status')->default('menunggu');
            $table->string('keuangan_status')->default('menunggu_tagihan');
            $table->unsignedInteger('nominal_tagihan_spp')->default(0);
            $table->boolean('simulasi_gagal_bayar')->default(false);
            $table->string('bukti_bayar_path')->nullable();
            $table->text('catatan_keuangan')->nullable();
            $table->text('catatan_dpa')->nullable();
            $table->text('catatan_bakk')->nullable();
            $table->text('catatan_aktif')->nullable();
            $table->timestamp('cuti_berakhir_at')->nullable();
            $table->string('nomor_surat_cuti')->nullable();
            $table->string('nomor_surat_aktif')->nullable();
            $table->timestamps();
        });

        Schema::create('berkas_cuti', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pengajuan_cuti_id');
            $table->string('jenis_berkas');
            $table->string('file_path');
            $table->string('status_verifikasi')->default('menunggu');
            $table->timestamps();
        });

        Schema::create('pengaturan_jurusan', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_pejabat');
            $table->string('nip');
            $table->string('jabatan');
            $table->longText('ttd_digital')->nullable();
            $table->timestamps();
        });

        Schema::create('pengaturan_bakk', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_pejabat');
            $table->string('nip');
            $table->string('jabatan');
            $table->longText('ttd_digital')->nullable();
            $table->timestamps();
        });

        Schema::create('notifikasi_portal', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('mahasiswa_id');
            $table->unsignedBigInteger('pengajuan_cuti_id')->nullable();
            $table->string('judul');
            $table->text('pesan');
            $table->string('tipe')->default('info');
            $table->string('channel')->default('portal');
            $table->string('email_tujuan')->nullable();
            $table->string('lampiran_jenis')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        Schema::connection('mysql_unit')->create('tunggakan_unit', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('mahasiswa_id')->unique();
            $table->boolean('tunggakan_perpus')->default(false);
            $table->boolean('tunggakan_lab')->default(false);
            $table->boolean('tunggakan_fakultas')->default(false);
            $table->timestamps();
        });

        Mahasiswa::create([
            'id' => 1,
            'nim' => '240411100101',
            'nama' => 'Raka Pratama',
            'email' => 'raka.pratama@student.univ.ac.id',
            'prodi' => 'Teknik Informatika',
            'fakultas' => 'Fakultas Teknik',
            'semester' => 4,
            'status_akademik' => 'aktif',
            'total_sks' => 72,
            'is_pelanggaran' => false,
            'jumlah_cuti' => 0,
            'is_ukt_lunas' => true,
            'is_krs_aktif' => true,
        ]);

        Mahasiswa::create([
            'id' => 2,
            'nim' => '240411100102',
            'nama' => 'Siti Aisyah',
            'email' => 'siti.aisyah@student.univ.ac.id',
            'prodi' => 'Sistem Informasi',
            'fakultas' => 'Fakultas Teknik',
            'semester' => 6,
            'status_akademik' => 'aktif',
            'total_sks' => 98,
            'is_pelanggaran' => false,
            'jumlah_cuti' => 0,
            'is_ukt_lunas' => true,
            'is_krs_aktif' => true,
        ]);

        $this->mahasiswaUser = User::create([
            'name' => 'Raka Pratama',
            'email' => 'raka.pratama@student.univ.ac.id',
            'password' => 'password',
            'role' => 'mahasiswa',
            'mahasiswa_id' => 1,
        ]);

        $this->mahasiswa2User = User::create([
            'name' => 'Siti Aisyah',
            'email' => 'siti.aisyah@student.univ.ac.id',
            'password' => 'password',
            'role' => 'mahasiswa',
            'mahasiswa_id' => 2,
        ]);

        $this->unitUser = User::create(['name' => 'Unit', 'email' => 'unit@siakad.ac.id', 'password' => 'password', 'role' => 'unit']);
        $this->keuanganUser = User::create(['name' => 'Keuangan', 'email' => 'keuangan@siakad.ac.id', 'password' => 'password', 'role' => 'keuangan']);
        $this->jurusanUser = User::create(['name' => 'Jurusan', 'email' => 'jurusan@siakad.ac.id', 'password' => 'password', 'role' => 'jurusan']);
        $this->bakkUser = User::create(['name' => 'BAKK', 'email' => 'bakk@siakad.ac.id', 'password' => 'password', 'role' => 'bakk']);

        PengaturanJurusan::create([
            'id' => 1,
            'nama_pejabat' => 'Dr. Hendra Wijaya, S.Kom., M.T.',
            'nip' => '198204152008121002',
            'jabatan' => 'Ketua Program Studi Teknik Informatika',
        ]);

        PengaturanBakk::create([
            'id' => 1,
            'nama_pejabat' => 'Dra. Siti Rahmawati, M.Si.',
            'nip' => '197908212005012001',
            'jabatan' => 'Kepala BAKK',
        ]);

        TunggakanUnit::create([
            'mahasiswa_id' => 1,
            'tunggakan_perpus' => true,
            'tunggakan_lab' => false,
            'tunggakan_fakultas' => false,
        ]);
    }

    public function test_protected_dashboards_require_authentication_and_register_works(): void
    {
        $this->get('/')->assertOk()->assertSee('Keuangan');
        $this->get(route('login'))->assertOk();
        $this->get(route('mahasiswa'))->assertRedirect();
        $this->get(route('keuangan'))->assertRedirect();
        $this->get(route('bakk'))->assertRedirect();

        $this->post(route('register.submit'), [
            'nama' => 'Budi Santoso',
            'nim' => '240411100199',
            'email' => 'budi@student.univ.ac.id',
            'prodi' => 'Teknik Elektro',
            'fakultas' => 'Fakultas Teknik',
            'semester' => 4,
            'total_sks' => 70,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('mahasiswa'));

        $this->get(route('mahasiswa'))->assertOk()->assertSee('Budi Santoso');
    }

    public function test_role_dashboards_render_when_authenticated(): void
    {
        $this->actingAs($this->mahasiswaUser)->get(route('mahasiswa'))->assertOk()->assertSee('Raka Pratama');
        $this->actingAs($this->unitUser)->get(route('unit'))->assertOk()->assertSee('Siti Aisyah');
        $this->actingAs($this->keuanganUser)->get(route('keuangan'))->assertOk();
        $this->actingAs($this->jurusanUser)->get(route('jurusan'))->assertOk();
        $this->actingAs($this->bakkUser)->get(route('bakk'))->assertOk();
        $this->actingAs($this->bakkUser)->get(route('bakk.tanda-tangan.page'))->assertOk()->assertSee('Identitas Pejabat Penandatangan');
    }

    public function test_failed_five_eligibility_checks_logs_notification_and_blocks_submission(): void
    {
        Storage::fake('local');
        Mahasiswa::find(1)->update(['total_sks' => 20]);

        $response = $this->actingAs($this->mahasiswaUser)->postJson(route('mahasiswa.cek-cuti'), [
            'semester_cuti' => 'Genap 2026/2027',
            'lama_cuti_semester' => 1,
            'alasan' => 'Alasan cuti kuliah yang cukup panjang untuk validasi.',
            'berkas' => [
                UploadedFile::fake()->create('ortu.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('ktm.png', 100, 'image/png'),
                UploadedFile::fake()->create('khs.pdf', 100, 'application/pdf'),
            ],
        ]);

        $response->assertStatus(422);
        $this->assertSame(0, PengajuanCuti::count());
        $this->assertDatabaseHas('notifikasi_portal', [
            'mahasiswa_id' => 1,
            'judul' => 'Notifikasi Tidak Diperbolehkan Cuti',
        ]);
    }

    public function test_full_to_be_bpmn_workflow_with_private_storage_proof_preview_pejabat_edit_and_multi_student(): void
    {
        Storage::fake('local');
        Mail::fake();

        // 1. Mahasiswa 1 (Raka) isi Form BSS + unggah 3 berkas awal ke disk local privat
        $submit = $this->actingAs($this->mahasiswaUser)->postJson(route('mahasiswa.cek-cuti'), [
            'semester_cuti' => 'Genap 2026/2027',
            'lama_cuti_semester' => 1,
            'alasan' => 'Mengalami kendala kesehatan keluarga sehingga perlu istirahat satu semester.',
            'berkas' => [
                UploadedFile::fake()->create('ortu.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('ktm.png', 100, 'image/png'),
                UploadedFile::fake()->create('khs.pdf', 100, 'application/pdf'),
            ],
        ]);
        $submit->assertOk()->assertJsonPath('unit_status', 'ada_tunggakan');

        $pengajuan = PengajuanCuti::firstOrFail();
        $this->assertSame('PROSES_PARALEL', $pengajuan->status);
        foreach ($pengajuan->berkas as $file) {
            Storage::disk('local')->assertExists($file->file_path);
        }

        // Mahasiswa 2 (Siti) tidak dapat mengakses / melihat pengajuan Mahasiswa 1
        $this->actingAs($this->mahasiswa2User)
            ->post(route('mahasiswa.tarik-unit', $pengajuan))
            ->assertNotFound();

        // 2. Jalur Unit: Perpus melunasi tunggakan Mahasiswa 1
        $this->actingAs($this->unitUser)->postJson(route('unit.toggle'), [
            'mahasiswa_id' => 1,
            'field' => 'tunggakan_perpus',
            'value' => false,
        ])->assertOk()->assertJsonPath('unit_status', 'selesai');
        $this->assertSame('selesai', $pengajuan->fresh()->unit_status);

        // 3. Jalur Keuangan: Keuangan kirim tagihan SPP -> loop gagal bayar -> upload bukti bayar privat -> pratinjau bukti di Keuangan
        $this->actingAs($this->keuanganUser)->post(route('keuangan.tagihan', $pengajuan), [
            'nominal_tagihan_spp' => 250000,
            'catatan_keuangan' => 'Biaya perubahan SPP',
            'simulasi_gagal_bayar' => 1,
        ])->assertRedirect();

        $this->actingAs($this->mahasiswaUser)->post(route('mahasiswa.bayar-spp', $pengajuan))->assertRedirect();
        $this->assertSame('perlu_bayar_ulang', $pengajuan->fresh()->keuangan_status);

        $this->actingAs($this->mahasiswaUser)->post(route('mahasiswa.bayar-spp', $pengajuan), [
            'bukti_bayar' => UploadedFile::fake()->image('bukti.png', 100, 50),
        ])->assertRedirect();
        $pengajuan->refresh();
        $this->assertSame('lunas', $pengajuan->keuangan_status);
        Storage::disk('local')->assertExists($pengajuan->bukti_bayar_path);

        $this->actingAs($this->keuanganUser)
            ->get(route('keuangan.bukti.preview', $pengajuan))
            ->assertOk();

        // 4. Jalur DPA: Jurusan menyetujui -> otomatis MENUNGGU_BAKK
        $this->actingAs($this->jurusanUser)->post(route('jurusan.aksi', $pengajuan), ['aksi' => 'setujui'])->assertRedirect();
        $this->assertSame('MENUNGGU_BAKK', $pengajuan->fresh()->status);

        // 5. BAKK verifikasi berkas + revisi + mahasiswa unggah ulang
        $ktm = $pengajuan->berkas()->where('jenis_berkas', 'Scan KTM')->firstOrFail();
        $this->actingAs($this->bakkUser)->post(route('bakk.berkas.verifikasi', $ktm), ['status_verifikasi' => 'perlu_revisi'])->assertRedirect();
        $this->actingAs($this->bakkUser)->get(route('mahasiswa'))->assertRedirect();
        $this->actingAs($this->mahasiswaUser)->get(route('mahasiswa'))->assertOk()->assertSee('Scan KTM: PERLU REVISI');

        $this->actingAs($this->bakkUser)->post(route('bakk.aksi', $pengajuan), [
            'aksi' => 'revisi',
            'catatan_bakk' => 'Scan KTM buram, mohon unggah ulang.',
        ])->assertRedirect();
        $this->assertSame('REVISI_BERKAS', $pengajuan->fresh()->status);

        $this->actingAs($this->mahasiswaUser)->postJson(route('mahasiswa.berkas', $pengajuan), [
            'berkas' => [
                1 => UploadedFile::fake()->image('ktm-baru.png', 100, 50),
            ],
        ])->assertOk();
        $this->assertSame('MENUNGGU_BAKK', $pengajuan->fresh()->status);

        // 6. Edit Identitas & TTD Digital Pejabat Jurusan & Kepala BAKK + Setujui Cuti
        $this->actingAs($this->jurusanUser)->post(route('jurusan.profil'), [
            'nama_pejabat' => 'Prof. Dr. Hendra Wijaya',
            'nip' => '198204152008121999',
            'jabatan' => 'Kaprodi Teknik Informatika',
        ])->assertRedirect();
        $this->assertSame('Prof. Dr. Hendra Wijaya', PengaturanJurusan::find(1)->nama_pejabat);

        $this->actingAs($this->bakkUser)->post(route('bakk.profil'), [
            'nama_pejabat' => 'Dra. Siti Rahmawati, M.M.',
            'nip' => '197908212005012999',
            'jabatan' => 'Kepala BAKK',
        ])->assertRedirect();
        $this->assertSame('Dra. Siti Rahmawati, M.M.', PengaturanBakk::find(1)->nama_pejabat);

        $this->actingAs($this->jurusanUser)->post(route('jurusan.tanda-tangan.upload'), ['ttd_file' => UploadedFile::fake()->image('ttd.png', 100, 40)])->assertRedirect();
        $this->actingAs($this->bakkUser)->post(route('bakk.tanda-tangan.upload'), ['ttd_file' => UploadedFile::fake()->image('ttd-bakk.png', 100, 40)])->assertRedirect();

        $this->actingAs($this->bakkUser)->post(route('bakk.aksi', $pengajuan), ['aksi' => 'setujui'])->assertRedirect();
        $pengajuan->refresh();
        $m = Mahasiswa::findOrFail(1);
        $this->assertSame('DISETUJUI_CUTI', $pengajuan->status);
        $this->assertSame('cuti', $m->status_akademik);
        Mail::assertSent(SuratAkademikMail::class, fn (SuratAkademikMail $mail): bool => $mail->jenis === 'cuti');

        $this->actingAs($this->mahasiswaUser)->get(route('surat.cuti', $pengajuan))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // 7. Timer masa cuti + Aktif Kuliah
        $this->actingAs($this->mahasiswaUser)->postJson(route('mahasiswa.aktif'), ['nama' => $m->nama, 'nim' => $m->nim])->assertStatus(422);
        $this->actingAs($this->mahasiswaUser)->post(route('mahasiswa.selesai-timer', $pengajuan))->assertRedirect();

        $this->actingAs($this->mahasiswaUser)->postJson(route('mahasiswa.aktif'), ['nama' => $m->nama, 'nim' => $m->nim])->assertOk();
        $this->assertSame('SELESAI_AKTIF', $pengajuan->fresh()->status);
        $this->assertSame('aktif', $m->fresh()->status_akademik);
        Mail::assertSent(SuratAkademikMail::class, fn (SuratAkademikMail $mail): bool => $mail->jenis === 'aktif');
        $this->assertTrue(NotifikasiPortal::where('channel', 'portal_email')->count() >= 2);
    }
}
