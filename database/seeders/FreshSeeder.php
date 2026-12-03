<?php

namespace Database\Seeders;

use App\Models\MahasiswaProfile;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FreshSeeder extends Seeder
{
    /**
     * Seeder minimal untuk instalasi produksi / fresh:
     * 1 akun per role (6 role) + data master mata kuliah minimal.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        User::updateOrCreate(
            ['email' => 'admin@utm.ac.id'],
            [
                'name' => 'Administrator SIAKAD UTM',
                'password' => $password,
                'role' => User::ROLE_ADMIN_SIAKAD,
                'nip_nim' => '199001012019031001',
                'prodi' => 'UPT TIK',
                'fakultas' => 'Universitas Trunojoyo Madura',
                'jabatan' => 'Administrator Sistem SIAKAD',
            ]
        );

        User::updateOrCreate(
            ['email' => 'bakk@utm.ac.id'],
            [
                'name' => 'Dra. Sri Wahyuni, M.Si.',
                'password' => $password,
                'role' => User::ROLE_KEPALA_BAKK,
                'nip_nim' => '197005141996032001',
                'prodi' => null,
                'fakultas' => 'Biro Administrasi Akademik, Kemahasiswaan dan Kerja Sama',
                'jabatan' => 'Kepala BAKK UTM',
            ]
        );

        User::updateOrCreate(
            ['email' => 'dekan.ft@utm.ac.id'],
            [
                'name' => 'Prof. Dr. Ir. Arif Muntasa, S.Si., M.T.',
                'password' => $password,
                'role' => User::ROLE_DEKAN,
                'nip_nim' => '197503182002121002',
                'prodi' => null,
                'fakultas' => 'Fakultas Teknik',
                'jabatan' => 'Dekan Fakultas Teknik',
            ]
        );

        User::updateOrCreate(
            ['email' => 'kaprodi.tif@utm.ac.id'],
            [
                'name' => 'Dr. Fika Hastarita Rachman, S.T., M.Eng.',
                'password' => $password,
                'role' => User::ROLE_KAPRODI,
                'nip_nim' => '198207102008122003',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'jabatan' => 'Koordinator Prodi Teknik Informatika',
            ]
        );

        $dpa = User::updateOrCreate(
            ['email' => 'dpa.tif@utm.ac.id'],
            [
                'name' => 'Rika Yunitarini, S.T., M.T.',
                'password' => $password,
                'role' => User::ROLE_DPA,
                'nip_nim' => '198406152010122004',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'jabatan' => 'Dosen Pembimbing Akademik (DPA)',
            ]
        );

        $mahasiswaFresh = User::updateOrCreate(
            ['email' => 'mahasiswa@utm.ac.id'],
            [
                'name' => 'Ahmad Fauzi',
                'password' => $password,
                'role' => User::ROLE_MAHASISWA,
                'nip_nim' => '240411100000',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'jabatan' => 'Mahasiswa S1',
            ]
        );

        MahasiswaProfile::updateOrCreate(
            ['user_id' => $mahasiswaFresh->id],
            [
                'dpa_id' => $dpa->id,
                'nim' => '240411100000',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'angkatan' => 2024,
                'semester_berjalan' => '2026/2027 Ganjil',
                'status_akademik' => 'Aktif',
                'total_cuti_diambil' => 0,
                'max_kuota_cuti' => 2,
                'nominal_ukt' => 4000000,
                'akses_krs' => true,
            ]
        );

        $mataKuliahs = [
            ['IF2601', 'Pemodelan Proses Bisnis', 3, 'Teknik Informatika', 5, 'Rika Yunitarini, S.T., M.T.', 'Senin, 08:00 - 10:30 (R.301)'],
            ['IF2602', 'Rekayasa Perangkat Lunak Lanjut', 3, 'Teknik Informatika', 5, 'Dr. Fika Hastarita Rachman, S.T., M.Eng.', 'Senin, 13:00 - 15:30 (R.302)'],
            ['IF2603', 'Sistem Basis Data Terdistribusi', 3, 'Teknik Informatika', 5, 'M. Kautsar Sophan, S.Kom., M.MT.', 'Selasa, 09:00 - 11:30 (Lab BD)'],
            ['IF2604', 'Keamanan Jaringan dan Informasi', 3, 'Teknik Informatika', 5, 'Arik Kurniawati, S.Kom., M.T.', 'Rabu, 08:00 - 10:30 (Lab Jarkom)'],
            ['IF2605', 'Pengembangan Aplikasi Web Enterprise', 4, 'Teknik Informatika', 5, 'Bain Khusnul Khotimah, S.T., M.Kom.', 'Kamis, 08:00 - 11:20 (Lab RPL)'],
            ['IF2606', 'Pembelajaran Mesin Terapan', 3, 'Teknik Informatika', 5, 'Prof. Dr. Ir. Arif Muntasa, S.Si., M.T.', 'Jumat, 08:00 - 10:30 (Lab AI)'],
        ];

        foreach ($mataKuliahs as [$kode, $nama, $sks, $prodi, $sem, $dosen, $jadwal]) {
            MataKuliah::updateOrCreate(
                ['kode' => $kode],
                [
                    'nama' => $nama,
                    'sks' => $sks,
                    'prodi' => $prodi,
                    'semester_paket' => $sem,
                    'dosen' => $dosen,
                    'jadwal' => $jadwal,
                ]
            );
        }
    }
}
