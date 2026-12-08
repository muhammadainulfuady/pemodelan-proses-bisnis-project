<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            if (Auth::check()) {
                $switcherAccounts = User::query()
                    ->select(['id', 'name', 'email', 'role', 'nip_nim'])
                    ->orderByRaw("CASE role WHEN 'mahasiswa' THEN 1 WHEN 'pimpinan_akademik' THEN 2 WHEN 'dpa' THEN 3 WHEN 'kaprodi' THEN 4 WHEN 'dekan' THEN 5 WHEN 'admin_siakad' THEN 6 WHEN 'kepala_bakk' THEN 7 ELSE 8 END")
                    ->orderBy('id')
                    ->get();

                $view->with('switcherAccounts', $switcherAccounts);
            }
        });
    }
}
