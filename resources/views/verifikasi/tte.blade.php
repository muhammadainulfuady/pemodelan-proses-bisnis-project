@extends('layouts.app')

@section('title', 'Verifikasi TTE Surat Cuti - SIAKAD UTM')

@section('content')
<div class="flex-1 flex items-center justify-center px-6 py-12 bg-slate-50">
    <div class="w-full max-w-2xl bg-white border border-slate-200 rounded-xl overflow-hidden">
        @if($arsip)
            <div class="px-6 py-5 border-b border-slate-200 flex items-center gap-4 bg-emerald-50/60">
                <div class="w-11 h-11 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                    <x-icon name="shield-check" class="w-6 h-6" />
                </div>
                <div>
                    <p class="text-xs font-medium text-emerald-700 uppercase tracking-wider">Verifikasi Tanda Tangan Elektronik</p>
                    <h1 class="text-lg font-semibold text-slate-900 mt-0.5">Dokumen Surat Cuti Resmi Terverifikasi</h1>
                </div>
            </div>

            <div class="p-6 space-y-6">
                <div class="flex flex-col sm:flex-row items-center gap-5 p-5 rounded-xl border border-slate-200 bg-slate-50">
                    @if($qrDataUri)
                        <img src="{{ $qrDataUri }}" alt="QR Verifikasi TTE" class="w-28 h-28 bg-white p-2 border border-slate-200 rounded-lg">
                    @endif
                    <div class="space-y-1.5 text-sm">
                        <p class="text-xs text-slate-500">Nomor Surat Keputusan</p>
                        <p class="font-semibold text-slate-900 font-mono">{{ $arsip->nomor_surat }}</p>
                        <p class="text-xs text-slate-600">Disahkan oleh: <strong>{{ $arsip->pengesah?->name ?? 'Kepala BAKK UTM' }}</strong></p>
                        <p class="text-xs text-slate-500">Tanggal Pengesahan: {{ optional($arsip->disahkan_at)->format('d/m/Y H:i') }} WIB</p>
                    </div>
                </div>

                @php
                    $p = $arsip->pengajuanCuti;
                    $m = $p->mahasiswaProfile;
                @endphp

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="p-4 rounded-lg border border-slate-200">
                        <dt class="text-xs text-slate-500">Nama Mahasiswa</dt>
                        <dd class="font-semibold text-slate-900 mt-1">{{ $m->user->name }}</dd>
                    </div>
                    <div class="p-4 rounded-lg border border-slate-200">
                        <dt class="text-xs text-slate-500">NIM / Program Studi</dt>
                        <dd class="font-semibold text-slate-900 mt-1">{{ $m->nim }} - {{ $m->prodi }}</dd>
                    </div>
                    <div class="p-4 rounded-lg border border-slate-200">
                        <dt class="text-xs text-slate-500">Fakultas</dt>
                        <dd class="font-semibold text-slate-900 mt-1">{{ $m->fakultas }}</dd>
                    </div>
                    <div class="p-4 rounded-lg border border-slate-200">
                        <dt class="text-xs text-slate-500">Periode Cuti</dt>
                        <dd class="font-semibold text-slate-900 mt-1">{{ $p->semester_target }} ({{ $p->jumlah_semester }} semester)</dd>
                    </div>
                </dl>

                <div class="p-4 rounded-lg bg-slate-900 text-slate-200 text-xs font-mono break-all">
                    <div class="text-slate-400 mb-1">Digest SHA-256 TTE:</div>
                    {{ $arsip->tte_hash }}
                </div>
            </div>
        @else
            <div class="px-6 py-5 border-b border-slate-200 bg-red-50 flex items-center gap-3">
                <x-icon name="x-circle" class="w-6 h-6 text-red-600 shrink-0" />
                <div>
                    <h1 class="text-base font-semibold text-slate-900">Tanda Tangan Elektronik Tidak Ditemukan</h1>
                    <p class="text-xs text-red-700 mt-0.5">Hash dokumen tidak terdaftar dalam Repositori Arsip Digital SIAKAD UTM.</p>
                </div>
            </div>
            <div class="p-6 text-sm text-slate-600 break-all">
                Hash yang diperiksa: <code class="px-2 py-0.5 bg-slate-100 rounded text-xs">{{ $hash }}</code>
            </div>
        @endif

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex justify-end">
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium transition">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Kembali ke Portal SIAKAD</span>
            </a>
        </div>
    </div>
</div>
@endsection
