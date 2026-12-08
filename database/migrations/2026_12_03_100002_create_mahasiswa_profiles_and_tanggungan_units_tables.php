<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Data Store 1: Basis Data SIAKAD Terintegrasi
        Schema::create('mahasiswa_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('dpa_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nim', 32)->unique();
            $table->string('prodi');
            $table->string('fakultas');
            $table->unsignedSmallInteger('angkatan')->default(2024);
            $table->unsignedTinyInteger('semester_studi_tempuh')->default(4);
            $table->string('semester_berjalan', 50)->default('2026/2027 Ganjil');
            $table->enum('status_akademik', ['Aktif', 'Cuti', 'Nonaktif'])->default('Aktif');
            $table->unsignedTinyInteger('total_cuti_diambil')->default(0);
            $table->unsignedTinyInteger('max_kuota_cuti')->default(2);
            $table->unsignedBigInteger('nominal_ukt')->default(4000000);
            $table->boolean('akses_krs')->default(true);
            $table->timestamps();
        });

        // Data Store 2: Basis Data Unit Terintegrasi (Perpus, Lab, Fakultas)
        Schema::create('tanggungan_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_profile_id')->constrained('mahasiswa_profiles')->cascadeOnDelete();
            $table->enum('unit', ['perpustakaan', 'laboratorium', 'fakultas']);
            $table->string('deskripsi');
            $table->unsignedBigInteger('nominal')->default(0);
            $table->enum('status', ['aktif', 'bebas'])->default('aktif');
            $table->string('surat_bebas_path')->nullable();
            $table->string('surat_bebas_nama')->nullable();
            $table->timestamp('surat_diunggah_at')->nullable();
            $table->timestamp('diselesaikan_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['mahasiswa_profile_id', 'unit', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tanggungan_units');
        Schema::dropIfExists('mahasiswa_profiles');
    }
};
