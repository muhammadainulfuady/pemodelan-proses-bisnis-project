@extends('layouts.app')

@section('title', "Detail Pengajuan {$pengajuan->kode_pengajuan} - SIAKAD UTM")
@section('page_title', "Detail Pengajuan {$pengajuan->kode_pengajuan}")

@section('content')
@php
    $P = \App\Models\PengajuanCuti::class;
    $profile = $pengajuan->mahasiswaProfile;
    $vaCuti = $pengajuan->tagihanVaCuti;
    $arsip = $pengajuan->arsipSuratCuti;
@endphp

<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('mahasiswa.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 hover:text-slate-900">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Dashboard</span>
        </a>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('mahasiswa.pengajuan.unduh-dokumen', [$pengajuan, 'izin']) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-blue-700 hover:text-blue-900">
                <x-icon name="download" class="w-4 h-4" />
                <span>Surat Izin Ortu</span>
            </a>
            @if($pengajuan->ktm_path)
                <a href="{{ route('mahasiswa.pengajuan.unduh-dokumen', [$pengajuan, 'ktm']) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-blue-700 hover:text-blue-900">
                    <x-icon name="download" class="w-4 h-4" />
                    <span>KTM</span>
                </a>
            @endif
            @if($pengajuan->khs_path)
                <a href="{{ route('mahasiswa.pengajuan.unduh-dokumen', [$pengajuan, 'khs']) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-blue-700 hover:text-blue-900">
                    <x-icon name="download" class="w-4 h-4" />
                    <span>KHS</span>
                </a>
            @endif
        </div>
    </div>

    <x-workflow-stepper :pengajuan="$pengajuan" />

    @if($pengajuan->status === $P::STATUS_DITOLAK_FAKULTAS)
        <div class="bg-white border border-red-200 rounded-xl p-6 flex items-start gap-4">
            <x-icon name="x-circle" class="w-5 h-5 text-red-600 shrink-0 mt-0.5" />
            <div class="space-y-1">
                <h3 class="text-sm font-semibold text-red-900">Pengajuan Cuti Ditolak Fakultas</h3>
                <p class="text-sm text-red-700">{{ $pengajuan->alasan_penolakan }}</p>
            </div>
        </div>
    @endif

    {{-- Tahap 4: Loop Bebas Tanggungan Unit --}}
    @if($pengajuan->status === $P::STATUS_MENUNGGU_TANGGUNGAN)
        <div class="bg-white border border-amber-300 rounded-xl overflow-hidden">
            <div class="px-6 py-5 border-b border-amber-200 bg-amber-50/60 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Penyelesaian &amp; Unggah Surat Bebas Tanggungan (Cek ke-{{ $pengajuan->jumlah_cek_tanggungan }})</h3>
                    <p class="text-xs text-slate-600 mt-1">Selesaikan tanggungan pada unit terkait, lalu <strong>unggah Surat Bebas Tanggungan (PDF)</strong> agar diverifikasi dan diubah statusnya oleh Admin SIAKAD.</p>
                </div>
                <form method="POST" action="{{ route('mahasiswa.pengajuan.cek-ulang', $pengajuan) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium transition cursor-pointer">
                        <x-icon name="refresh" class="w-4 h-4" />
                        <span>Cek Ulang Tanggungan</span>
                    </button>
                </form>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @foreach([
                        ['Perpustakaan', $pengajuan->cek_perpus_bebas],
                        ['Laboratorium', $pengajuan->cek_lab_bebas],
                        ['Fakultas', $pengajuan->cek_fakultas_bebas],
                    ] as [$unitName, $isFree])
                        <div class="p-4 rounded-lg border {{ $isFree ? 'border-emerald-200 bg-emerald-50/40' : 'border-amber-200 bg-amber-50/50' }} flex items-center justify-between">
                            <span class="text-sm font-medium text-slate-900">{{ $unitName }}</span>
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $isFree ? 'text-emerald-700' : 'text-amber-800' }}">
                                <x-icon :name="$isFree ? 'check-circle' : 'alert-circle'" class="w-4 h-4" />
                                <span>{{ $isFree ? 'Bebas' : 'Ada Tanggungan' }}</span>
                            </span>
                        </div>
                    @endforeach
                </div>

                @if($tanggunganUnits->isNotEmpty())
                    <div class="space-y-3">
                        @foreach($tanggunganUnits as $t)
                            <div class="p-5 rounded-xl border {{ $t->status === 'bebas' ? 'border-emerald-200 bg-emerald-50/30' : 'border-slate-200 bg-white' }} space-y-3">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-semibold text-slate-900">Unit {{ $t->unitLabel() }}</span>
                                            @if($t->status === 'bebas')
                                                <span class="px-2.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-xs font-medium">Bebas (Diverifikasi Admin SIAKAD)</span>
                                            @elseif($t->sudahUnggahSurat())
                                                <span class="px-2.5 py-0.5 rounded bg-blue-100 text-blue-800 text-xs font-medium">Surat Diunggah - Menunggu Verifikasi Admin SIAKAD</span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded bg-amber-100 text-amber-800 text-xs font-medium">Wajib Unggah Surat Bebas Tanggungan</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-slate-600 mt-1">{{ $t->deskripsi }} (Rp {{ number_format($t->nominal, 0, ',', '.') }})</p>
                                    </div>

                                    @if($t->sudahUnggahSurat())
                                        <a href="{{ route('mahasiswa.tanggungan.unduh-surat', $t) }}"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-blue-700">
                                            <x-icon name="download" class="w-3.5 h-3.5" />
                                            <span>{{ $t->surat_bebas_nama }}</span>
                                        </a>
                                    @endif
                                </div>

                                @if($t->status === 'aktif')
                                    <form method="POST" action="{{ route('mahasiswa.pengajuan.unggah-bebas', [$pengajuan, $t]) }}" enctype="multipart/form-data"
                                          class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center gap-3">
                                        @csrf
                                        <input type="file" name="surat_bebas" accept="application/pdf,.pdf" required
                                               class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-medium file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100">
                                        <button type="submit"
                                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium transition shrink-0 cursor-pointer">
                                            <x-icon name="upload" class="w-3.5 h-3.5" />
                                            <span>{{ $t->sudahUnggahSurat() ? 'Unggah Ulang Surat (PDF)' : 'Unggah Surat Bebas (PDF)' }}</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Tahap 5: Virtual Account SPP 25% --}}
    @if($pengajuan->status === $P::STATUS_MENUNGGU_VA_CUTI && $vaCuti)
        <div class="bg-white border border-blue-200 rounded-xl p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-6">
                <div class="max-w-xl">
                    <p class="text-xs font-medium text-blue-700 uppercase tracking-wider">Pembayaran Virtual Account SPP Cuti (25%)</p>
                    <h3 class="text-base font-semibold text-slate-900 mt-1">{{ $vaCuti->bank_mitra }}</h3>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                        Setelah pembayaran terverifikasi Host-to-Host oleh Bank Mitra, status akademik otomatis berubah menjadi <strong>Cuti</strong> dan Draf Surat Cuti diteruskan ke Kepala BAKK.
                    </p>
                </div>
                <div class="p-5 rounded-xl border border-slate-200 bg-slate-50 text-right min-w-[240px]">
                    <p class="text-xs font-medium text-slate-500 uppercase">Nomor Virtual Account</p>
                    <p class="text-xl font-mono font-semibold text-slate-900 mt-1">{{ $vaCuti->kode_va }}</p>
                    <p class="text-base font-semibold text-blue-700 mt-1.5">Rp {{ number_format($vaCuti->nominal, 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-4">
                <p class="text-xs text-slate-500">Jatuh tempo: {{ optional($vaCuti->expired_at)->format('d/m/Y H:i') }} WIB</p>
                <form method="POST" action="{{ route('mahasiswa.tagihan.simulasi-bayar', $vaCuti) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium transition cursor-pointer">
                        <x-icon name="credit-card" class="w-4 h-4" />
                        <span>Simulasi Bayar VA via Bank Mitra</span>
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Tahap 6: Menunggu TTE atau Surat Cuti Resmi Terbit --}}
    @if($pengajuan->status === $P::STATUS_MENUNGGU_TTE && $arsip)
        <div class="bg-white border border-slate-200 rounded-xl p-6 flex items-start gap-4">
            <x-icon name="clock" class="w-5 h-5 text-blue-700 shrink-0 mt-0.5" />
            <div class="space-y-1">
                <h3 class="text-sm font-semibold text-slate-900">Draf Surat Cuti Menunggu Pengesahan TTE Kepala BAKK</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Pembayaran VA SPP 25% telah lunas. Status akademik Anda saat ini <strong>{{ $profile->status_akademik }}</strong> dan Draf Surat Cuti nomor <strong class="font-mono">{{ $arsip->nomor_surat }}</strong> menunggu pengesahan Kepala BAKK.
                </p>
            </div>
        </div>
    @endif

    @if($arsip && $arsip->status === 'terbit')
        <div class="bg-white border border-emerald-200 rounded-xl p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                        <x-icon name="shield-check" class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">Surat Cuti Resmi (PDF + TTE) Telah Terbit</h3>
                        <p class="text-xs text-slate-600 mt-1">
                            Nomor: <strong class="font-mono">{{ $arsip->nomor_surat }}</strong> | Disahkan {{ $arsip->pengesah?->name ?? 'Kepala BAKK' }} pada {{ optional($arsip->disahkan_at)->format('d/m/Y H:i') }} WIB.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('mahasiswa.pengajuan.unduh-surat', $pengajuan) }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium transition">
                        <x-icon name="download" class="w-4 h-4" />
                        <span>Unduh Surat Cuti (PDF)</span>
                    </a>
                    <a href="{{ route('verifikasi.tte', ['hash' => $arsip->tte_hash]) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition">
                        <span>Verifikasi TTE</span>
                        <x-icon name="external-link" class="w-3.5 h-3.5" />
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs pt-4 border-t border-slate-100">
                <div class="flex items-center gap-2 text-emerald-800">
                    <x-icon name="archive" class="w-4 h-4 text-emerald-600 shrink-0" />
                    <span>Tersimpan di Repositori Arsip Digital</span>
                </div>
                <div class="flex items-center gap-2 text-emerald-800">
                    <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0" />
                    <span>Tembusan: {{ $arsip->tembusan_fakultas_penerima }}</span>
                </div>
                <div class="flex items-center sm:justify-end">
                    @if($pengajuan->status === $P::STATUS_SURAT_TERBIT || $pengajuan->status === $P::STATUS_MENUNGGU_AKTIF)
                        <a href="{{ route('mahasiswa.aktif-kembali.index') }}" class="inline-flex items-center gap-1.5 font-medium text-blue-700 hover:underline">
                            <span>Ke Menu Aktif Kembali</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Status Persetujuan Digital Paralel --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
            <h3 class="text-sm font-semibold text-slate-900">Status Persetujuan Terpadu Pimpinan Akademik</h3>
            <p class="text-xs text-slate-500 mt-0.5">Persetujuan DPA, Koordinator Program Studi, dan Dekan dijadikan 1 persetujuan terpadu.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs text-slate-600">
                    <tr>
                        <th class="px-6 py-3.5 text-left font-medium">Peran</th>
                        <th class="px-6 py-3.5 text-left font-medium">Pejabat</th>
                        <th class="px-6 py-3.5 text-left font-medium">Status</th>
                        <th class="px-6 py-3.5 text-left font-medium">Catatan</th>
                        <th class="px-6 py-3.5 text-right font-medium">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach($pengajuan->persetujuanAkademiks as $pa)
                        <tr>
                            <td class="px-6 py-4 font-medium text-slate-900">{{ $pa->roleLabel() }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $pa->penyetuju?->name ?? '-' }}</td>
                            <td class="px-6 py-4">
                                @if($pa->status === 'disetujui')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 text-xs font-medium">
                                        <x-icon name="check-circle" class="w-3.5 h-3.5" /> Disetujui
                                    </span>
                                @elseif($pa->status === 'ditolak')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-red-50 text-red-700 text-xs font-medium">
                                        <x-icon name="x-circle" class="w-3.5 h-3.5" /> Ditolak
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 text-slate-600 text-xs font-medium">
                                        <x-icon name="clock" class="w-3.5 h-3.5" /> Menunggu
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-slate-600 text-xs">{{ $pa->catatan ?? '-' }}</td>
                            <td class="px-6 py-4 text-right text-slate-500 text-xs">{{ optional($pa->diputuskan_at)->format('d/m/Y H:i') ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Rincian Pengajuan --}}
    <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
        <h3 class="text-sm font-semibold text-slate-900">Rincian Pengajuan</h3>
        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-5 text-sm">
            <div>
                <dt class="text-xs text-slate-500">Semester Target</dt>
                <dd class="font-medium text-slate-900 mt-1">{{ $pengajuan->semester_target }} ({{ $pengajuan->jumlah_semester }} semester)</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Berkas Syarat Cuti</dt>
                <dd class="font-medium text-slate-900 mt-1 text-xs space-y-1">
                    <div>1. Izin Ortu: {{ $pengajuan->surat_izin_ortu_nama }}</div>
                    <div>2. KTM: {{ $pengajuan->ktm_nama ?? '-' }}</div>
                    <div>3. KHS: {{ $pengajuan->khs_nama ?? '-' }}</div>
                </dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Tanggal Diajukan</dt>
                <dd class="font-medium text-slate-900 mt-1">{{ $pengajuan->created_at->format('d/m/Y H:i') }} WIB</dd>
            </div>
            <div class="sm:col-span-3 pt-2 border-t border-slate-100">
                <dt class="text-xs text-slate-500">Alasan Cuti</dt>
                <dd class="text-slate-800 mt-1.5 leading-relaxed">{{ $pengajuan->alasan_cuti }}</dd>
            </div>
        </dl>
    </div>
</div>
@endsection
