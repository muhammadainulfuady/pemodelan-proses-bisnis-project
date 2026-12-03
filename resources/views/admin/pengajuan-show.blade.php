@extends('layouts.app')

@section('title', "Monitor Pengajuan {$pengajuan->kode_pengajuan}")
@section('page_title', "Monitoring Pengajuan - {$pengajuan->kode_pengajuan}")

@section('content')
@php $profile = $pengajuan->mahasiswaProfile; @endphp

<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 hover:text-slate-900">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Monitoring</span>
        </a>

        @if($pengajuan->status === \App\Models\PengajuanCuti::STATUS_SURAT_TERBIT)
            <form method="POST" action="{{ route('admin.pengajuan.toggle-masa-cuti', $pengajuan) }}">
                @csrf
                <input type="hidden" name="selesai" value="{{ $pengajuan->masa_cuti_selesai_simulasi ? '0' : '1' }}">
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border text-xs font-medium cursor-pointer {{ $pengajuan->masa_cuti_selesai_simulasi ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                    <x-icon name="clock" class="w-4 h-4" />
                    <span>{{ $pengajuan->masa_cuti_selesai_simulasi ? 'Masa Cuti Selesai: Aktif (Nonaktifkan)' : 'Aktifkan Simulasi Masa Cuti Selesai' }}</span>
                </button>
            </form>
        @endif
    </div>

    <x-workflow-stepper :pengajuan="$pengajuan" />

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 text-sm">
        <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-1.5">
            <div class="text-xs text-slate-500 font-medium">Mahasiswa</div>
            <div class="text-base font-semibold text-slate-900">{{ $profile->user->name }}</div>
            <div class="text-xs text-slate-600">{{ $profile->nim }} - {{ $profile->prodi }}</div>
            <div class="text-xs text-slate-600">Status Akademik: <strong>{{ $profile->status_akademik }}</strong></div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-1.5">
            <div class="text-xs text-slate-500 font-medium">Arsip Surat Cuti (TTE)</div>
            <div class="text-sm font-semibold font-mono text-slate-900">{{ $pengajuan->arsipSuratCuti?->nomor_surat ?? 'Belum dibuat' }}</div>
            <div class="text-xs text-slate-600">Status: {{ ucfirst($pengajuan->arsipSuratCuti?->status ?? '-') }}</div>
            @if($pengajuan->arsipSuratCuti?->tte_hash)
                <a href="{{ route('verifikasi.tte', ['hash' => $pengajuan->arsipSuratCuti->tte_hash]) }}" target="_blank" class="inline-flex items-center gap-1 text-xs text-blue-700 font-medium hover:underline pt-1">
                    <span>Verifikasi TTE</span>
                    <x-icon name="external-link" class="w-3.5 h-3.5" />
                </a>
            @endif
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-2">
            <div class="text-xs text-slate-500 font-medium">Tagihan Virtual Account</div>
            @forelse($pengajuan->tagihanVas as $va)
                <div class="flex items-center justify-between gap-2 text-xs pt-1">
                    <span class="font-mono text-slate-800">{{ $va->kode_va }}</span>
                    <span class="px-2 py-0.5 rounded font-medium {{ $va->status === 'lunas' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                        {{ $va->jenisLabel() }}: {{ $va->status }}
                    </span>
                </div>
            @empty
                <div class="text-xs text-slate-500">Belum ada tagihan VA.</div>
            @endforelse
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
            <h3 class="text-sm font-semibold text-slate-900">Ringkasan Persetujuan Akademik</h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
            @foreach($pengajuan->persetujuanAkademiks as $pa)
                <div class="p-4 rounded-lg border border-slate-200 bg-slate-50/70 space-y-1">
                    <div class="text-xs font-semibold text-slate-900">{{ $pa->roleLabel() }}</div>
                    <div class="text-xs font-medium {{ $pa->status === 'disetujui' ? 'text-emerald-700' : ($pa->status === 'ditolak' ? 'text-red-700' : 'text-slate-500') }}">
                        {{ ucfirst($pa->status) }}
                    </div>
                    <div class="text-xs text-slate-500">{{ $pa->penyetuju?->name ?? 'Belum diputuskan' }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
