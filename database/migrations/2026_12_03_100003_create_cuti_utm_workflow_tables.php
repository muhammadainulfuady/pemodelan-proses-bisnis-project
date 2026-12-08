<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_cutis', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pengajuan', 40)->unique();
            $table->foreignId('mahasiswa_profile_id')->constrained('mahasiswa_profiles')->cascadeOnDelete();
            $table->string('semester_target', 50);
            $table->unsignedTinyInteger('jumlah_semester')->default(1);
            $table->text('alasan_cuti');
            $table->string('surat_izin_ortu_path');
            $table->string('surat_izin_ortu_nama');
            $table->string('ktm_path')->nullable();
            $table->string('ktm_nama')->nullable();
            $table->string('khs_path')->nullable();
            $table->string('khs_nama')->nullable();

            $table->enum('status', [
                'ditolak_awal',
                'menunggu_persetujuan_akademik',
                'ditolak_fakultas',
                'menunggu_bebas_tanggungan',
                'menunggu_pembayaran_va_cuti',
                'menunggu_tte_bakk',
                'surat_cuti_terbit',
                'menunggu_aktif_kembali',
                'selesai_aktif_kembali',
            ])->default('menunggu_persetujuan_akademik')->index();

            // Validasi Kelayakan Awal Paralel (3 Cabang AND: Status Aktif, Min. 2 Semester, Kuota Cuti)
            $table->boolean('validasi_aktif_lolos')->default(true);
            $table->boolean('validasi_semester_lolos')->default(true);
            $table->boolean('validasi_kuota_lolos')->default(true);

            // Pengecekan Bebas Tanggungan Paralel (3 Unit + Loop)
            $table->boolean('cek_perpus_bebas')->nullable();
            $table->boolean('cek_lab_bebas')->nullable();
            $table->boolean('cek_fakultas_bebas')->nullable();
            $table->unsignedSmallInteger('jumlah_cek_tanggungan')->default(0);

            $table->text('alasan_penolakan')->nullable();
            $table->boolean('masa_cuti_selesai_simulasi')->default(false);
            $table->timestamps();
        });

        // Persetujuan Digital Terpadu Pimpinan Akademik (DPA, Koorprodi, Dekan)
        Schema::create('persetujuan_akademiks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_cuti_id')->constrained('pengajuan_cutis')->cascadeOnDelete();
            $table->enum('role_penyetuju', ['pimpinan_akademik', 'dpa', 'kaprodi', 'dekan']);
            $table->foreignId('penyetuju_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->text('catatan')->nullable();
            $table->timestamp('diputuskan_at')->nullable();
            $table->timestamps();

            $table->unique(['pengajuan_cuti_id', 'role_penyetuju']);
        });

        // Data Store 4: Repositori Arsip Digital & SIAKAD (Draf & Surat Cuti Resmi TTE)
        Schema::create('arsip_surat_cutis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_cuti_id')->unique()->constrained('pengajuan_cutis')->cascadeOnDelete();
            $table->string('nomor_surat', 80)->unique();
            $table->enum('status', ['draf', 'terbit'])->default('draf');
            $table->string('tte_hash', 128)->nullable()->unique();
            $table->string('file_pdf_path')->nullable();
            $table->foreignId('disahkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disahkan_at')->nullable();
            $table->timestamp('diarsipkan_at')->nullable();
            $table->timestamp('tembusan_fakultas_at')->nullable();
            $table->string('tembusan_fakultas_penerima')->nullable();
            $table->timestamp('diterbitkan_portal_at')->nullable();
            $table->timestamp('diunduh_mahasiswa_at')->nullable();
            $table->timestamps();
        });

        // Alur Pengaktifan Kembali Pasca-Cuti
        Schema::create('pengajuan_aktif_kembalis', function (Blueprint $table) {
            $table->id();
            $table->string('kode_aktif', 40)->unique();
            $table->foreignId('pengajuan_cuti_id')->constrained('pengajuan_cutis')->cascadeOnDelete();
            $table->foreignId('mahasiswa_profile_id')->constrained('mahasiswa_profiles')->cascadeOnDelete();
            $table->string('semester_aktif_target', 50);
            $table->text('catatan')->nullable();
            $table->enum('status', [
                'menunggu_pembayaran_va_aktif',
                'siap_krs',
                'selesai',
            ])->default('menunggu_pembayaran_va_aktif');
            $table->timestamp('diajukan_at')->nullable();
            $table->timestamp('diaktifkan_at')->nullable();
            $table->timestamp('krs_selesai_at')->nullable();
            $table->timestamps();
        });

        // Data Store 3: Basis Data Pembayaran (Host-to-Host Bank Mitra)
        Schema::create('tagihan_vas', function (Blueprint $table) {
            $table->id();
            $table->string('kode_va', 40)->unique();
            $table->enum('jenis', ['spp_cuti_25', 'spp_aktif']);
            $table->foreignId('mahasiswa_profile_id')->constrained('mahasiswa_profiles')->cascadeOnDelete();
            $table->foreignId('pengajuan_cuti_id')->nullable()->constrained('pengajuan_cutis')->cascadeOnDelete();
            $table->foreignId('pengajuan_aktif_kembali_id')->nullable()->constrained('pengajuan_aktif_kembalis')->cascadeOnDelete();
            $table->string('bank_mitra', 60)->default('Bank Mandiri (Host-to-Host UTM)');
            $table->unsignedBigInteger('nominal');
            $table->enum('status', ['belum_bayar', 'lunas'])->default('belum_bayar')->index();
            $table->string('bank_reference', 80)->nullable();
            $table->string('channel_pembayaran', 60)->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Master Mata Kuliah & KRS Online
        Schema::create('mata_kuliahs', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->unsignedTinyInteger('sks');
            $table->string('prodi')->default('Teknik Informatika');
            $table->unsignedTinyInteger('semester_paket')->default(5);
            $table->string('dosen');
            $table->string('jadwal');
            $table->timestamps();
        });

        Schema::create('krs_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_profile_id')->constrained('mahasiswa_profiles')->cascadeOnDelete();
            $table->foreignId('pengajuan_aktif_kembali_id')->nullable()->constrained('pengajuan_aktif_kembalis')->nullOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliahs')->cascadeOnDelete();
            $table->string('semester', 50);
            $table->enum('status', ['terdaftar', 'disetujui'])->default('terdaftar');
            $table->timestamps();

            $table->unique(['mahasiswa_profile_id', 'mata_kuliah_id', 'semester'], 'krs_unique_mhs_mk_sem');
        });

        // Notifikasi & Log Proses BPMN
        Schema::create('notifikasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pengajuan_cuti_id')->nullable()->constrained('pengajuan_cutis')->cascadeOnDelete();
            $table->string('judul');
            $table->text('pesan');
            $table->enum('kategori', ['info', 'peringatan', 'sukses', 'penolakan'])->default('info');
            $table->boolean('dibaca')->default(false);
            $table->timestamps();
        });

        Schema::create('aktivitas_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_cuti_id')->constrained('pengajuan_cutis')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('lane', 80);
            $table->string('tipe_elemen', 40);
            $table->string('aktivitas');
            $table->text('keterangan')->nullable();
            $table->string('hasil', 40)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aktivitas_logs');
        Schema::dropIfExists('notifikasis');
        Schema::dropIfExists('krs_records');
        Schema::dropIfExists('mata_kuliahs');
        Schema::dropIfExists('tagihan_vas');
        Schema::dropIfExists('pengajuan_aktif_kembalis');
        Schema::dropIfExists('arsip_surat_cutis');
        Schema::dropIfExists('persetujuan_akademiks');
        Schema::dropIfExists('pengajuan_cutis');
    }
};
