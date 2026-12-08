@extends('layouts.app')

@section('title', 'Pilih Peran - SIAKAD Layanan Cuti Kuliah UTM')

@section('content')
<div class="flex-1 bg-slate-50 py-12 px-6 sm:px-8" x-data="{ showManualLogin: {{ $errors->any() ? 'true' : 'false' }} }">
    <div class="max-w-5xl mx-auto space-y-10">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-6">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-blue-700 text-white font-bold text-sm flex items-center justify-center shrink-0">
                    UTM
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Layanan Cuti Kuliah dan Aktif Kembali</h1>
                    <p class="text-sm text-slate-500 mt-1">Sistem Informasi Akademik Terintegrasi - Universitas Trunojoyo Madura</p>
                </div>
            </div>

            <button @click="showManualLogin = !showManualLogin" type="button"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 transition cursor-pointer self-start sm:self-auto">
                <x-icon name="lock" class="w-4 h-4 text-slate-500" />
                <span x-text="showManualLogin ? 'Tutup Form Email' : 'Masuk Manual (Email)'">Masuk Manual (Email)</span>
            </button>
        </div>

        @if(session('success'))
            <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
                <x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Optional Manual Email Login Form --}}
        <div x-show="showManualLogin" class="bg-white border border-slate-200 rounded-xl p-6 max-w-md" style="display: none;">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Masuk dengan Email Institusi</h2>

            @if($errors->any())
                <div class="mb-4 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-800">
                    <x-icon name="alert-circle" class="w-4 h-4 text-red-600 shrink-0" />
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-medium text-slate-700 mb-1.5">Email Institusi</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required
                           placeholder="nama@utm.ac.id"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-700/20 focus:border-blue-700">
                </div>
                <div>
                    <label for="password" class="block text-xs font-medium text-slate-700 mb-1.5">Kata Sandi</label>
                    <input id="password" name="password" type="password" required
                           placeholder="Masukkan kata sandi"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-700/20 focus:border-blue-700">
                </div>
                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium transition cursor-pointer">
                    Masuk
                </button>
            </form>
        </div>

        {{-- 1-Klik Pemilihan Peran --}}
        <div class="space-y-8">
            {{-- Kelompok 1: Mahasiswa --}}
            <section class="space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Peran Mahasiswa</h2>
                    <p class="text-sm text-slate-500 mt-0.5">Klik salah satu akun mahasiswa untuk langsung masuk ke portal tanpa mengisi form login.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($accounts->where('role', 'mahasiswa') as $mhs)
                        @php
                            $prof = $mhs->mahasiswaProfile;
                            $desc = match($mhs->email) {
                                'mahasiswa.a@utm.ac.id' => 'Aktif, 4 semester, kuota 0/2, bebas tanggungan (jalur normal)',
                                'mahasiswa.b@utm.ac.id' => 'Kuota cuti habis 2/2 (uji penolakan otomatis kuota)',
                                'mahasiswa.e@utm.ac.id' => 'Mahasiswa baru (1 semester), uji penolakan otomatis syarat min. 2 semester',
                                'mahasiswa.c@utm.ac.id' => 'Aktif, ada tanggungan Perpus & Lab (uji upload surat bebas ke Admin SIAKAD)',
                                'mahasiswa.d@utm.ac.id' => 'Status Cuti, SK TTE terbit (uji Aktif Kembali & KRS)',
                                default => 'Akun mahasiswa standar (4 semester, aktif, memenuhi syarat)',
                            };
                        @endphp
                        <form method="POST" action="{{ route('switch-role', $mhs) }}">
                            @csrf
                            <button type="submit" class="w-full h-full text-left bg-white border border-slate-200 hover:border-blue-600 rounded-xl p-5 transition flex flex-col justify-between gap-4 cursor-pointer group">
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-semibold text-slate-900 group-hover:text-blue-700">{{ $mhs->name }}</span>
                                        <span class="px-2 py-0.5 rounded-md text-xs font-medium {{ $prof?->status_akademik === 'Cuti' ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700' }}">
                                            {{ $prof?->status_akademik ?? 'Aktif' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 leading-relaxed">{{ $desc }}</p>
                                </div>
                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <span class="font-mono text-slate-500">{{ $mhs->nip_nim }}</span>
                                    <span class="inline-flex items-center gap-1 font-medium text-blue-700">
                                        <span>Masuk</span>
                                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                    </span>
                                </div>
                            </button>
                        </form>
                    @endforeach
                </div>
            </section>

            {{-- Kelompok 2: Pimpinan Akademik Terpadu (DPA, Koorprodi, Dekan) --}}
            <section class="space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Pimpinan Akademik (Persetujuan Terpadu: DPA, Koorprodi, Dekan)</h2>
                    <p class="text-sm text-slate-500 mt-0.5">Persetujuan DPA, Koordinator Prodi, dan Dekan dijadikan 1 tahap verifikasi &amp; persetujuan terpadu.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($accounts->whereIn('role', ['pimpinan_akademik', 'dpa', 'kaprodi', 'dekan']) as $pimpinan)
                        <form method="POST" action="{{ route('switch-role', $pimpinan) }}">
                            @csrf
                            <button type="submit" class="w-full h-full text-left bg-white border border-slate-200 hover:border-blue-600 rounded-xl p-5 transition flex flex-col justify-between gap-4 cursor-pointer group">
                                <div class="space-y-1.5">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">{{ $pimpinan->roleLabel() }}</span>
                                    <div class="text-sm font-semibold text-slate-900 group-hover:text-blue-700 pt-1">{{ $pimpinan->name }}</div>
                                    <p class="text-xs text-slate-500">{{ $pimpinan->prodi ? $pimpinan->prodi . ', ' : '' }}{{ $pimpinan->fakultas }}</p>
                                </div>
                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <span class="text-slate-500">{{ $pimpinan->email }}</span>
                                    <span class="inline-flex items-center gap-1 font-medium text-blue-700">
                                        <span>Masuk</span>
                                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                    </span>
                                </div>
                            </button>
                        </form>
                    @endforeach
                </div>
            </section>

            {{-- Kelompok 3: Kepala BAKK & Admin SIAKAD --}}
            <section class="space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">BAKK dan Administrator SIAKAD</h2>
                    <p class="text-sm text-slate-500 mt-0.5">Pengesahan TTE Surat Cuti, pengelolaan tanggungan unit, dan simulator pembayaran Bank Mitra.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($accounts->whereIn('role', ['kepala_bakk', 'admin_siakad']) as $staf)
                        <form method="POST" action="{{ route('switch-role', $staf) }}">
                            @csrf
                            <button type="submit" class="w-full h-full text-left bg-white border border-slate-200 hover:border-blue-600 rounded-xl p-5 transition flex flex-col justify-between gap-4 cursor-pointer group">
                                <div class="space-y-1.5">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-md text-xs font-medium bg-blue-50 text-blue-700">{{ $staf->roleLabel() }}</span>
                                    <div class="text-sm font-semibold text-slate-900 group-hover:text-blue-700 pt-1">{{ $staf->name }}</div>
                                    <p class="text-xs text-slate-500">
                                        {{ $staf->role === 'kepala_bakk' ? 'Pengesahan Draf Surat Cuti dengan TTE dan QR Code verifikasi.' : 'Monitoring pengajuan, tanggungan unit, data mahasiswa, dan simulator Bank Mitra.' }}
                                    </p>
                                </div>
                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                    <span class="text-slate-500">{{ $staf->email }}</span>
                                    <span class="inline-flex items-center gap-1 font-medium text-blue-700">
                                        <span>Masuk</span>
                                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                    </span>
                                </div>
                            </button>
                        </form>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
