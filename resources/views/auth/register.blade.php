@extends('layouts.app')
@section('title', 'Daftar Akun Mahasiswa')
@section('body')
<main class="mx-auto flex min-h-screen max-w-2xl items-center px-6 py-12">
    <section class="soft w-full rounded-3xl border border-gray-200 bg-white p-8">
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-2xl font-extrabold text-gray-900">Registrasi Mahasiswa Baru</h1>
            <a href="{{ route('login') }}" class="text-xs font-semibold text-[#0a4d33] underline">← Kembali ke Login</a>
        </div>
        <p class="text-sm text-gray-500">Buat akun mahasiswa baru untuk menguji alur cuti multi-mahasiswa secara terpisah.</p>

        @if ($errors->any())
            <div class="mt-5 rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('register.submit') }}" class="mt-6 grid gap-4 sm:grid-cols-2">
            @csrf
            <label class="text-xs font-semibold text-gray-600">Nama Lengkap
                <input name="nama" value="{{ old('nama') }}" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
            </label>
            <label class="text-xs font-semibold text-gray-600">NIM
                <input name="nim" value="{{ old('nim') }}" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
            </label>
            <label class="text-xs font-semibold text-gray-600 sm:col-span-2">Email Mahasiswa
                <input type="email" name="email" value="{{ old('email') }}" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
            </label>
            <label class="text-xs font-semibold text-gray-600">Program Studi
                <input name="prodi" value="{{ old('prodi', 'Teknik Informatika') }}" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
            </label>
            <label class="text-xs font-semibold text-gray-600">Fakultas
                <input name="fakultas" value="{{ old('fakultas', 'Fakultas Teknik') }}" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
            </label>
            <label class="text-xs font-semibold text-gray-600">Semester
                <input type="number" min="1" max="14" name="semester" value="{{ old('semester', 4) }}" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
            </label>
            <label class="text-xs font-semibold text-gray-600">Total SKS
                <input type="number" min="0" max="300" name="total_sks" value="{{ old('total_sks', 72) }}" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
            </label>
            <label class="text-xs font-semibold text-gray-600">Kata Sandi (min. 6 karakter)
                <input type="password" name="password" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
            </label>
            <label class="text-xs font-semibold text-gray-600">Konfirmasi Kata Sandi
                <input type="password" name="password_confirmation" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
            </label>
            <button class="mt-2 rounded-xl bg-[#0a4d33] p-3.5 text-sm font-semibold text-white hover:bg-[#043622] sm:col-span-2">Daftar &amp; Masuk</button>
        </form>
    </section>
</main>
@endsection
