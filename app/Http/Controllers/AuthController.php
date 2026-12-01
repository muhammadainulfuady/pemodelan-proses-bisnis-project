<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\TunggakanUnit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public const ROLE_ROUTES = [
        'mahasiswa' => 'mahasiswa',
        'unit' => 'unit',
        'keuangan' => 'keuangan',
        'jurusan' => 'jurusan',
        'bakk' => 'bakk',
    ];

    public function showLogin(Request $request)
    {
        $role = $request->query('role', 'mahasiswa');
        $demoAccounts = [
            ['role' => 'mahasiswa', 'label' => 'Mahasiswa 1 · Raka Pratama', 'email' => 'raka.pratama@student.univ.ac.id'],
            ['role' => 'mahasiswa', 'label' => 'Mahasiswa 2 · Siti Aisyah', 'email' => 'siti.aisyah@student.univ.ac.id'],
            ['role' => 'unit', 'label' => 'Petugas Unit & Fasilitas', 'email' => 'unit@siakad.ac.id'],
            ['role' => 'keuangan', 'label' => 'Petugas Keuangan', 'email' => 'keuangan@siakad.ac.id'],
            ['role' => 'jurusan', 'label' => 'Jurusan / Prodi (DPA)', 'email' => 'jurusan@siakad.ac.id'],
            ['role' => 'bakk', 'label' => 'Petugas BAKK', 'email' => 'bakk@siakad.ac.id'],
        ];

        return view('auth.login', compact('role', 'demoAccounts'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }

        $user = Auth::user();
        $authRoles = (array) $request->session()->get('auth_roles', []);
        $authRoles[$user->role] = $user->id;
        $request->session()->regenerate();
        $request->session()->put('auth_roles', $authRoles);

        $routeName = self::ROLE_ROUTES[$user->role] ?? 'portal';

        return redirect()->route($routeName);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:30', 'unique:mahasiswa,nim'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'prodi' => ['required', 'string', 'max:150'],
            'fakultas' => ['required', 'string', 'max:150'],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
            'total_sks' => ['required', 'integer', 'min:0', 'max:300'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $mahasiswa = Mahasiswa::create([
                'nim' => trim($data['nim']),
                'nama' => trim($data['nama']),
                'email' => trim($data['email']),
                'prodi' => trim($data['prodi']),
                'fakultas' => trim($data['fakultas']),
                'semester' => (int) $data['semester'],
                'status_akademik' => 'aktif',
                'total_sks' => (int) $data['total_sks'],
                'is_pelanggaran' => false,
                'jumlah_cuti' => 0,
                'is_ukt_lunas' => true,
                'is_krs_aktif' => true,
            ]);

            return User::create([
                'name' => $mahasiswa->nama,
                'email' => $mahasiswa->email,
                'password' => $data['password'],
                'role' => 'mahasiswa',
                'mahasiswa_id' => $mahasiswa->id,
            ]);
        });

        try {
            TunggakanUnit::firstOrCreate(
                ['mahasiswa_id' => $user->mahasiswa_id],
                ['tunggakan_perpus' => false, 'tunggakan_lab' => false, 'tunggakan_fakultas' => false]
            );
        } catch (\Throwable $exception) {
            report($exception);
        }

        Auth::login($user);
        $authRoles = (array) $request->session()->get('auth_roles', []);
        $authRoles['mahasiswa'] = $user->id;
        $request->session()->regenerate();
        $request->session()->put('auth_roles', $authRoles);

        return redirect()->route('mahasiswa')->with('success', 'Akun mahasiswa berhasil didaftarkan.');
    }

    public function logout(Request $request)
    {
        $role = $request->input('role');
        $authRoles = (array) $request->session()->get('auth_roles', []);

        if ($role && isset($authRoles[$role])) {
            unset($authRoles[$role]);
            $request->session()->put('auth_roles', $authRoles);
        } else {
            $authRoles = [];
        }

        if ($authRoles === [] || ! $role) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        } else {
            $nextUserId = reset($authRoles);
            $nextUser = User::find($nextUserId);
            if ($nextUser) {
                Auth::login($nextUser);
            }
        }

        return redirect()->route('portal');
    }
}
