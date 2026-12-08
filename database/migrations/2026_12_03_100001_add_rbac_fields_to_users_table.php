<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', [
                'mahasiswa',
                'pimpinan_akademik',
                'dpa',
                'kaprodi',
                'dekan',
                'kepala_bakk',
                'admin_siakad',
            ])->default('mahasiswa')->after('email');
            $table->string('nip_nim', 32)->nullable()->unique()->after('role');
            $table->string('prodi')->nullable()->after('nip_nim');
            $table->string('fakultas')->nullable()->after('prodi');
            $table->string('jabatan')->nullable()->after('fakultas');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'nip_nim', 'prodi', 'fakultas', 'jabatan']);
        });
    }
};
