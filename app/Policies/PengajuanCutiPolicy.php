<?php

namespace App\Policies;

use App\Models\PengajuanCuti;
use App\Models\User;

class PengajuanCutiPolicy
{
    public function view(User $user, PengajuanCuti $pengajuan): bool
    {
        return match ($user->role) {
            User::ROLE_ADMIN_SIAKAD, User::ROLE_KEPALA_BAKK => true,
            User::ROLE_MAHASISWA => $pengajuan->mahasiswaProfile->user_id === $user->id,
            User::ROLE_PIMPINAN => $pengajuan->mahasiswaProfile->fakultas === $user->fakultas,
            User::ROLE_DPA => $pengajuan->mahasiswaProfile->dpa_id === $user->id,
            User::ROLE_KAPRODI => $pengajuan->mahasiswaProfile->prodi === $user->prodi,
            User::ROLE_DEKAN => $pengajuan->mahasiswaProfile->fakultas === $user->fakultas,
            default => false,
        };
    }

    public function decideAcademic(User $user, PengajuanCuti $pengajuan): bool
    {
        if ($pengajuan->status !== PengajuanCuti::STATUS_MENUNGGU_AKADEMIK) {
            return false;
        }

        return match ($user->role) {
            User::ROLE_PIMPINAN => $pengajuan->mahasiswaProfile->fakultas === $user->fakultas,
            User::ROLE_DPA => $pengajuan->mahasiswaProfile->dpa_id === $user->id,
            User::ROLE_KAPRODI => $pengajuan->mahasiswaProfile->prodi === $user->prodi,
            User::ROLE_DEKAN => $pengajuan->mahasiswaProfile->fakultas === $user->fakultas,
            default => false,
        };
    }

    public function signTte(User $user, PengajuanCuti $pengajuan): bool
    {
        return $user->role === User::ROLE_KEPALA_BAKK
            && $pengajuan->status === PengajuanCuti::STATUS_MENUNGGU_TTE;
    }
}
