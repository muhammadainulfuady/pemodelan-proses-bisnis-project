@extends('layouts.app')

@section('title', 'Monitoring SIAKAD - Admin')
@section('page_title', 'Monitoring Pengajuan Cuti Kuliah')

@section('content')
<div class="space-y-8">
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-5">
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Total Pengajuan</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Sedang Diproses</p>
            <p class="mt-2 text-2xl font-semibold text-blue-700">{{ $stats['berjalan'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">VA Belum Lunas</p>
            <p class="mt-2 text-2xl font-semibold text-amber-700">{{ $stats['menunggu_va'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Mahasiswa Cuti</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $stats['cuti_aktif'] }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Aktif Kembali</p>
            <p class="mt-2 text-2xl font-semibold text-emerald-700">{{ $stats['selesai'] }}</p>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-semibold text-slate-900">Seluruh Pengajuan Cuti Kuliah</h2>
            <form method="GET" action="{{ route('admin.dashboard') }}">
                <select name="status" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white text-slate-700">
                    <option value="">Semua Status</option>
                    <option value="menunggu_persetujuan_akademik" @selected($statusFilter === 'menunggu_persetujuan_akademik')>Menunggu Persetujuan Akademik</option>
                    <option value="menunggu_bebas_tanggungan" @selected($statusFilter === 'menunggu_bebas_tanggungan')>Menunggu Bebas Tanggungan</option>
                    <option value="menunggu_pembayaran_va_cuti" @selected($statusFilter === 'menunggu_pembayaran_va_cuti')>Menunggu VA SPP 25%</option>
                    <option value="menunggu_tte_bakk" @selected($statusFilter === 'menunggu_tte_bakk')>Menunggu TTE BAKK</option>
                    <option value="surat_cuti_terbit" @selected($statusFilter === 'surat_cuti_terbit')>Surat Cuti Terbit</option>
                    <option value="menunggu_aktif_kembali" @selected($statusFilter === 'menunggu_aktif_kembali')>Proses Aktif Kembali</option>
                    <option value="selesai_aktif_kembali" @selected($statusFilter === 'selesai_aktif_kembali')>Aktif Kembali (Selesai)</option>
                    <option value="ditolak_fakultas" @selected($statusFilter === 'ditolak_fakultas')>Ditolak Fakultas</option>
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5 text-left font-medium">Kode / Nomor Surat</th>
                        <th class="px-6 py-3.5 text-left font-medium">Mahasiswa</th>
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
                                    <div class="font-mono text-xs text-slate-500 mt-0.5">{{ $p->arsipSuratCuti->nomor_surat }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900">{{ $p->mahasiswaProfile->user->name }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ $p->mahasiswaProfile->nim }} - {{ $p->mahasiswaProfile->prodi }}</div>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-600">{{ $p->semester_target }} ({{ $p->jumlah_semester }} sem.)</td>
                            <td class="px-6 py-4">
                                <span class="inline-flex px-2.5 py-1 rounded-md text-xs font-medium {{ $p->statusBadgeClass() }}">
                                    {{ $p->statusLabel() }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.pengajuan.show', $p) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-blue-700 hover:underline">
                                    <span>Detail</span>
                                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada pengajuan cuti tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
