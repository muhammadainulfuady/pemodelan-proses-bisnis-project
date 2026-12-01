@extends('layouts.app')
@section('title','Portal Simulasi Akademik')
@section('body')
@php($authRoles = (array) session('auth_roles', []))
<main class="mx-auto max-w-7xl px-6 py-12 sm:px-10 lg:py-20">
    <div class="mb-14 flex flex-wrap items-end justify-between gap-6">
        <div>
            <div class="mb-7 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#043622] text-xl font-extrabold text-white">U</div>
            <p class="mb-3 text-xs font-bold uppercase tracking-[.22em] text-[#0a4d33]">Portal layanan · SIAKAD</p>
            <h1 class="max-w-3xl text-4xl font-extrabold leading-tight tracking-tight text-gray-900 sm:text-5xl">
                Layanan akademik<br><span class="text-[#0a4d33]">dalam satu ruang.</span>
            </h1>
            <p class="mt-5 max-w-xl leading-7 text-gray-500">
                Pilih ruang layanan sesuai peran. Seluruh dashboard dilindungi autentikasi akun dan mendukung multi-mahasiswa.
            </p>
        </div>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('login') }}" class="rounded-xl bg-[#0a4d33] px-5 py-3 text-sm font-semibold text-white hover:bg-[#043622]">Masuk Akun</a>
            <a href="{{ route('register') }}" class="rounded-xl border border-gray-200 bg-white px-5 py-3 text-sm font-semibold text-gray-700 hover:border-[#0a4d33]">Daftar Mahasiswa</a>
        </div>
    </div>

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-5">
        @foreach([
            ['01','mahasiswa','Mahasiswa','Form BSS, unggah lampiran awal, bayar SPP & surat cuti/aktif','/mahasiswa','M'],
            ['02','unit','Unit & Fasilitas','Perpus, Lab & Fakultas: perbarui status tunggakan database','/unit','U'],
            ['03','keuangan','Keuangan','Tagihan perubahan SPP, pratinjau bukti bayar & verifikasi','/keuangan','K'],
            ['04','jurusan','Jurusan / Prodi','Persetujuan DPA digital, profil & TTD Ketua Prodi','/jurusan','J'],
            ['05','bakk','Petugas BAKK','Verifikasi berkas digital, profil & TTD Kepala BAKK','/bakk','B'],
        ] as [$n,$roleKey,$title,$desc,$href,$icon])
            @php($isSignedIn = isset($authRoles[$roleKey]) || auth()->user()?->role === $roleKey)
            <a href="{{$href}}" target="_blank" rel="noopener" class="soft group rounded-3xl border border-gray-200 bg-white p-6 transition hover:-translate-y-1 hover:border-[#0a4d33]/30">
                <div class="mb-8 flex items-center justify-between">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#eef4ef] text-lg font-bold text-[#0a4d33]">{{$icon}}</span>
                    <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $isSignedIn ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-500' }}">
                        {{ $isSignedIn ? 'AKTIF' : $n.' ↗' }}
                    </span>
                </div>
                <h2 class="text-lg font-bold text-gray-900">{{$title}}</h2>
                <p class="mt-2 min-h-12 text-sm leading-6 text-gray-500">{{$desc}}</p>
                <span class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-[#0a4d33]">
                    {{ $isSignedIn ? 'Buka dashboard →' : 'Masuk & buka →' }}
                </span>
            </a>
        @endforeach
    </div>

    <p class="mt-12 text-xs text-gray-400">Autentikasi multi-sesi aktif · Anda dapat login dengan beberapa peran di tab berbeda dalam satu browser, dan berpindah akun mahasiswa lewat halaman login.</p>
</main>
@endsection
