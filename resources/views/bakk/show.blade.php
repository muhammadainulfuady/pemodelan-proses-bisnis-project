@extends('layouts.app')

@section('title', 'Pengesahan TTE - ' . ($pengajuan->arsipSuratCuti?->nomor_surat ?? $pengajuan->kode_pengajuan))
@section('page_title', 'Detail Draf & Pengesahan TTE Surat Cuti')

@section('content')
@php
    $profile = $pengajuan->mahasiswaProfile;
    $arsip = $pengajuan->arsipSuratCuti;
    $va = $pengajuan->tagihanVaCuti;
@endphp

<div class="space-y-8">
    <div>
        <a href="{{ route('bakk.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 hover:text-slate-900">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Daftar Pengesahan TTE</span>
        </a>
    </div>

    <x-workflow-stepper :pengajuan="$pengajuan" />

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded-xl p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                <div>
                    <p class="text-xs text-slate-500">Nomor Surat Cuti</p>
                    <h2 class="text-base font-semibold font-mono text-slate-900 mt-0.5">{{ $arsip?->nomor_surat ?? '-' }}</h2>
                </div>
                @if($arsip)
                    <a href="{{ route('bakk.preview-surat', $pengajuan) }}" target="_blank"
                       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700">
                        <x-icon name="file-text" class="w-4 h-4" />
                        <span>Pratinjau Dokumen PDF</span>
                    </a>
                @endif
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-5 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Nama Mahasiswa / NIM</dt>
                    <dd class="font-semibold text-slate-900 mt-1">{{ $profile->user->name }} ({{ $profile->nim }})</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Prodi / Fakultas</dt>
                    <dd class="font-medium text-slate-900 mt-1">{{ $profile->prodi }} - {{ $profile->fakultas }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Periode Cuti</dt>
                    <dd class="font-semibold text-slate-900 mt-1">{{ $pengajuan->semester_target }} ({{ $pengajuan->jumlah_semester }} semester)</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Verifikasi Pembayaran VA 25%</dt>
                    <dd class="font-medium text-emerald-700 mt-1 text-xs">
                        {{ $va ? "Lunas - Rp " . number_format($va->nominal, 0, ',', '.') . " ({$va->bank_reference})" : '-' }}
                    </dd>
                </div>
                <div class="sm:col-span-2 pt-2 border-t border-slate-100">
                    <dt class="text-xs text-slate-500 mb-2">Persetujuan Pimpinan Akademik</dt>
                    <dd class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        @foreach($pengajuan->persetujuanAkademiks as $pa)
                            <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50 space-y-0.5">
                                <div class="font-semibold text-slate-900">{{ strtoupper($pa->role_penyetuju) }}</div>
                                <div class="text-emerald-700 font-medium">{{ ucfirst($pa->status) }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $pa->penyetuju?->name ?? '-' }}</div>
                            </div>
                        @endforeach
                    </dd>
                </div>
            </dl>
        </div>

        <div class="lg:col-span-5 bg-white border border-slate-200 rounded-xl p-6 space-y-5">
            <div class="border-b border-slate-200 pb-4">
                <p class="text-xs font-medium text-slate-500">Pengesahan Tanda Tangan Elektronik</p>
                <h2 class="text-base font-semibold text-slate-900 mt-1">Kepala BAKK UTM</h2>
            </div>

            @if($pengajuan->status === \App\Models\PengajuanCuti::STATUS_MENUNGGU_TTE)
                <p class="text-sm text-slate-600 leading-relaxed">
                    Mengesahkan dokumen ini akan membubuhkan hash TTE SHA-256 dan QR Code verifikasi, serta otomatis menjalankan distribusi digital berikut:
                </p>
                <ul class="text-xs text-slate-700 space-y-2.5 bg-slate-50 border border-slate-200 rounded-lg p-4">
                    <li class="flex items-start gap-2.5">
                        <x-icon name="archive" class="w-4 h-4 text-blue-700 shrink-0 mt-0.5" />
                        <span>Menyimpan dokumen PDF resmi ke Repositori Arsip Digital.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <x-icon name="building" class="w-4 h-4 text-blue-700 shrink-0 mt-0.5" />
                        <span>Mencatat tembusan digital ke {{ $profile->fakultas }}.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <x-icon name="download" class="w-4 h-4 text-blue-700 shrink-0 mt-0.5" />
                        <span>Menerbitkan Surat Cuti Resmi (PDF + TTE) di portal mahasiswa.</span>
                    </li>
                </ul>

                <form method="POST" action="{{ route('bakk.sahkan-tte', $pengajuan) }}">
                    @csrf
                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 py-3 px-5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium transition cursor-pointer">
                        <x-icon name="shield-check" class="w-4 h-4" />
                        <span>Sahkan dengan TTE</span>
                    </button>
                </form>
            @elseif($arsip && $arsip->status === 'terbit')
                <div class="flex items-center gap-4 p-4 rounded-xl border border-emerald-200 bg-emerald-50/50">
                    @if($qrDataUri)
                        <img src="{{ $qrDataUri }}" alt="QR TTE" class="w-24 h-24 bg-white p-1.5 border border-slate-200 rounded-lg shrink-0">
                    @endif
                    <div class="text-xs space-y-1.5 min-w-0">
                        <div class="font-semibold text-emerald-900">Disahkan dengan TTE</div>
                        <div class="text-slate-700">{{ $arsip->pengesah?->name ?? '-' }}</div>
                        <div class="text-slate-500">{{ optional($arsip->disahkan_at)->format('d/m/Y H:i') }} WIB</div>
                        <a href="{{ route('verifikasi.tte', ['hash' => $arsip->tte_hash]) }}" target="_blank" class="inline-flex items-center gap-1 text-blue-700 font-medium hover:underline">
                            <span>Halaman Verifikasi QR</span>
                            <x-icon name="external-link" class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>
                <div class="p-3.5 rounded-lg bg-slate-900 text-slate-200 text-xs font-mono break-all">
                    {{ $arsip->tte_hash }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
