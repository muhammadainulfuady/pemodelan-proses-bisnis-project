<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        return match ($user->role) {
            User::ROLE_MAHASISWA => redirect()->route('mahasiswa.dashboard'),
            User::ROLE_PIMPINAN, User::ROLE_DPA, User::ROLE_KAPRODI, User::ROLE_DEKAN => redirect()->route('akademik.dashboard'),
            User::ROLE_KEPALA_BAKK => redirect()->route('bakk.dashboard'),
            User::ROLE_ADMIN_SIAKAD => redirect()->route('admin.dashboard'),
            default => redirect()->route('login'),
        };
    }

    public function bacaNotifikasi(Notifikasi $notifikasi): RedirectResponse
    {
        if ($notifikasi->user_id !== Auth::id()) {
            abort(403);
        }

        $notifikasi->update(['dibaca' => true]);

        return back();
    }

    public function bacaSemuaNotifikasi(): RedirectResponse
    {
        Notifikasi::where('user_id', Auth::id())
            ->where('dibaca', false)
            ->update(['dibaca' => true]);

        return back();
    }
}
