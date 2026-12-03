@extends('layouts.app')

@section('title', 'Pengesahan TTE - Kepala BAKK UTM')
@section('page_title', 'Pengesahan Surat Cuti (TTE) - Kepala BAKK')

@section('content')
<div class="space-y-8">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Draf Surat Cuti Menunggu TTE</p>
            <p class="mt-2 text-2xl font-semibold text-blue-700">{{ $menungguTte->count() }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Repositori Arsip Surat Cuti Terbit</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $arsipTerbit->count() }}</p>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Draf Surat Cuti Menunggu Pengesahan TTE</h2>
                <p class="text-xs text-slate-500 mt-0.5">Mahasiswa telah melunasi VA SPP 25% dan status akademik sudah diperbarui menjadi Cuti.</p>
            </div>
            <span class="text-xs font-medium text-slate-600">{{ $menungguTte->count() }} draf</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5 text-left font-medium">Nomor Draf</th>
                        <th class="px-6 py-3.5 text-left font-medium">Mahasiswa</th>
                        <th class="px-6 py-3.5 text-left font-medium">Periode</th>
                        <th class="px-6 py-3.5 text-left font-medium">Referensi Pembayaran</th>
                        <th class="px-6 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($menungguTte as $p)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-4 font-mono text-xs font-semibold text-slate-900">{{ $p->arsipSuratCuti?->nomor_surat ?? '-' }}</td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900">{{ $p->mahasiswaProfile->user->name }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ $p->mahasiswaProfile->nim }} - {{ $p->mahasiswaProfile->prodi }}</div>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-600">{{ $p->semester_target }} ({{ $p->jumlah_semester }} sem.)</td>
                            <td class="px-6 py-4 text-xs font-mono text-slate-600">{{ $p->tagihanVaCuti?->bank_reference ?? '-' }}</td>
                            <td class="px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('bakk.preview-surat', $p) }}" target="_blank"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700">
                                        <span>Pratinjau PDF</span>
                                        <x-icon name="external-link" class="w-3.5 h-3.5" />
                                    </a>
                                    <a href="{{ route('bakk.show', $p) }}"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium">
                                        <x-icon name="shield-check" class="w-4 h-4" />
                                        <span>Sahkan TTE</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Tidak ada draf surat cuti yang menunggu pengesahan TTE.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
            <h2 class="text-sm font-semibold text-slate-900">Repositori Arsip Surat Cuti Resmi (TTE)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5 text-left font-medium">Nomor Surat</th>
                        <th class="px-6 py-3.5 text-left font-medium">Mahasiswa</th>
                        <th class="px-6 py-3.5 text-left font-medium">Tanggal TTE</th>
                        <th class="px-6 py-3.5 text-left font-medium">Tembusan Fakultas</th>
                        <th class="px-6 py-3.5 text-right font-medium">Dokumen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($arsipTerbit as $a)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-4 font-mono text-xs font-semibold text-slate-900">{{ $a->nomor_surat }}</td>
                            <td class="px-6 py-4 text-slate-700">{{ $a->pengajuanCuti->mahasiswaProfile->user->name }} ({{ $a->pengajuanCuti->mahasiswaProfile->nim }})</td>
                            <td class="px-6 py-4 text-xs text-slate-500">{{ optional($a->disahkan_at)->format('d/m/Y H:i') }}</td>
                            <td class="px-6 py-4 text-xs text-slate-600">{{ $a->tembusan_fakultas_penerima }}</td>
                            <td class="px-6 py-4 text-right space-x-3 text-xs">
                                <a href="{{ route('bakk.preview-surat', $a->pengajuanCuti) }}" target="_blank" class="text-blue-700 hover:underline font-medium">PDF</a>
                                <a href="{{ route('bakk.show', $a->pengajuanCuti) }}" class="text-slate-700 hover:underline font-medium">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500">Belum ada surat cuti terbit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
