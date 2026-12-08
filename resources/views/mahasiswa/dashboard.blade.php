@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa - SIAKAD UTM')
@section('page_title', 'Dashboard Mahasiswa')

@section('content')
<div class="space-y-8">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-slate-900">{{ $user->name }}</h2>
            <p class="text-sm text-slate-500 mt-1">NIM {{ $profile->nim }} - {{ $profile->prodi }}, {{ $profile->fakultas }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('mahasiswa.pengajuan.template-izin') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition">
                <x-icon name="download" class="w-4 h-4 text-blue-700" />
                <span>Template Surat Orang Tua</span>
            </a>
            @if($pengajuanBerjalan)
                <a href="{{ route('mahasiswa.pengajuan.show', $pengajuanBerjalan) }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium transition">
                    <x-icon name="file-text" class="w-4 h-4" />
                    <span>Pantau Pengajuan ({{ $pengajuanBerjalan->kode_pengajuan }})</span>
                </a>
            @else
                <a href="{{ route('mahasiswa.pengajuan.create') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium transition">
                    <x-icon name="file-plus" class="w-4 h-4" />
                    <span>Ajukan Cuti Kuliah</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Summary cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Status Akademik ({{ $profile->semester_berjalan }})</p>
            <div class="mt-3">
                <span class="inline-flex px-3 py-1 rounded-md text-xs font-semibold {{ $profile->status_akademik === 'Aktif' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : ($profile->status_akademik === 'Cuti' ? 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20' : 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20') }}">
                    {{ $profile->status_akademik }}
                </span>
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Riwayat Kuota Cuti</p>
            <p class="mt-2.5 text-xl font-semibold {{ $profile->sisaKuotaCuti() > 0 ? 'text-slate-900' : 'text-red-700' }}">
                {{ $profile->total_cuti_diambil }} / {{ $profile->max_kuota_cuti }} <span class="text-xs font-normal text-slate-500">semester</span>
            </p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Masa Studi Ditempuh</p>
            <p class="mt-2.5 text-xl font-semibold {{ ($profile->semester_studi_tempuh ?? 4) >= 2 ? 'text-slate-900' : 'text-red-700' }}">
                {{ $profile->semester_studi_tempuh ?? 4 }} <span class="text-xs font-normal text-slate-500">semester (min. 2)</span>
            </p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Akses KRS Online</p>
            <div class="mt-2.5 flex items-center gap-2 text-sm font-semibold {{ $profile->akses_krs ? 'text-emerald-700' : 'text-slate-500' }}">
                <x-icon :name="$profile->akses_krs ? 'check-circle' : 'lock'" class="w-4 h-4" />
                <span>{{ $profile->akses_krs ? 'Terbuka' : 'Terkunci (Cuti)' }}</span>
            </div>
        </div>
    </div>

    @if($pengajuanBerjalan)
        <x-workflow-stepper :pengajuan="$pengajuanBerjalan" />
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Riwayat Pengajuan Cuti --}}
        <div class="lg:col-span-8 bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-900">Riwayat Pengajuan Cuti Kuliah</h3>
                <span class="text-xs text-slate-500">{{ $pengajuanList->count() }} pengajuan</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5 text-left font-medium">Kode</th>
                            <th class="px-6 py-3.5 text-left font-medium">Periode</th>
                            <th class="px-6 py-3.5 text-left font-medium">Status</th>
                            <th class="px-6 py-3.5 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($pengajuanList as $p)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <div class="font-medium text-slate-900">{{ $p->kode_pengajuan }}</div>
                                    @if($p->arsipSuratCuti)
                                        <div class="text-xs text-slate-500 font-mono mt-0.5">{{ $p->arsipSuratCuti->nomor_surat }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600">
                                    {{ $p->semester_target }} ({{ $p->jumlah_semester }} sem.)
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex px-2.5 py-1 rounded-md text-xs font-medium {{ $p->statusBadgeClass() }}">
                                        {{ $p->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('mahasiswa.pengajuan.show', $p) }}"
                                       class="inline-flex items-center gap-1.5 text-xs font-medium text-blue-700 hover:text-blue-900">
                                        <span>Detail</span>
                                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500">
                                    Belum ada riwayat pengajuan cuti kuliah.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Sidebar Info: Tanggungan Unit & Notifikasi --}}
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
                    <h3 class="text-xs font-semibold text-slate-800 uppercase tracking-wider">Status Tanggungan Unit</h3>
                    <p class="text-xs text-slate-500 mt-1">Perpustakaan, Laboratorium, dan Fakultas</p>
                </div>
                <div class="p-5 space-y-3">
                    @php $tanggunganAktif = $profile->tanggunganUnits->where('status', 'aktif'); @endphp
                    @forelse($tanggunganAktif as $t)
                        <div class="p-4 rounded-lg border border-amber-200 bg-amber-50/50 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-slate-900">{{ $t->unitLabel() }}</span>
                                <span class="text-xs font-medium text-amber-800">Aktif</span>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $t->deskripsi }}</p>
                            @if($t->nominal > 0)
                                <p class="text-xs font-semibold text-slate-800 pt-1">Rp {{ number_format($t->nominal, 0, ',', '.') }}</p>
                            @endif
                        </div>
                    @empty
                        <div class="flex items-center gap-2.5 p-4 rounded-lg border border-emerald-200 bg-emerald-50/60 text-xs text-emerald-800">
                            <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0" />
                            <span>Tidak ada tanggungan aktif pada seluruh unit.</span>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
                    <h3 class="text-xs font-semibold text-slate-800 uppercase tracking-wider">Notifikasi Terbaru</h3>
                </div>
                <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
                    @forelse($notifikasis as $n)
                        <div class="p-4 space-y-1">
                            <p class="text-xs font-semibold text-slate-900">{{ $n->judul }}</p>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $n->pesan }}</p>
                            <p class="text-[11px] text-slate-400">{{ $n->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-500">Belum ada notifikasi.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
