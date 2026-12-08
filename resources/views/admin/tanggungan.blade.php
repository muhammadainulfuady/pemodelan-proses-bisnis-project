@extends('layouts.app')

@section('title', 'Kelola Tanggungan Unit - Admin SIAKAD')
@section('page_title', 'Tanggungan Unit (Perpustakaan, Laboratorium, Fakultas)')

@section('content')
<div class="space-y-8">
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
            <h2 class="text-sm font-semibold text-slate-900">Tambah Tanggungan Unit</h2>
        </div>
        <form method="POST" action="{{ route('admin.tanggungan.store') }}" class="p-6 grid grid-cols-1 sm:grid-cols-12 gap-4 items-end text-sm">
            @csrf
            <div class="sm:col-span-3">
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Mahasiswa</label>
                <select name="mahasiswa_profile_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm bg-white">
                    @foreach($mahasiswaProfiles as $mp)
                        <option value="{{ $mp->id }}">{{ $mp->user->name }} ({{ $mp->nim }})</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Unit</label>
                <select name="unit" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm bg-white">
                    <option value="perpustakaan">Perpustakaan</option>
                    <option value="laboratorium">Laboratorium</option>
                    <option value="fakultas">Fakultas</option>
                </select>
            </div>
            <div class="sm:col-span-4">
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Deskripsi Tanggungan</label>
                <input type="text" name="deskripsi" required placeholder="Contoh: Pengembalian buku / alat lab" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Nominal (Rp)</label>
                <input type="number" name="nominal" value="25000" min="0" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div class="sm:col-span-1">
                <button type="submit" class="w-full py-2.5 px-3 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium transition cursor-pointer">
                    Tambah
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Verifikasi Surat Bebas Tanggungan &amp; Ubah Status (Admin SIAKAD)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Mahasiswa wajib mengunggah Surat Bebas Tanggungan (PDF) terlebih dahulu sebelum Admin SIAKAD mengubah status menjadi Bebas.</p>
            </div>
            <span class="text-xs text-slate-500">{{ $tanggunganList->count() }} data</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5 text-left font-medium">Mahasiswa</th>
                        <th class="px-6 py-3.5 text-left font-medium">Unit &amp; Deskripsi</th>
                        <th class="px-6 py-3.5 text-right font-medium">Nominal</th>
                        <th class="px-6 py-3.5 text-left font-medium">Surat Bebas (Mahasiswa)</th>
                        <th class="px-6 py-3.5 text-left font-medium">Status</th>
                        <th class="px-6 py-3.5 text-right font-medium">Aksi Admin SIAKAD</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($tanggunganList as $t)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900">{{ $t->mahasiswaProfile->user->name }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ $t->mahasiswaProfile->nim }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-800">{{ $t->unitLabel() }}</div>
                                <div class="text-slate-600 text-xs mt-0.5">{{ $t->deskripsi }}</div>
                            </td>
                            <td class="px-6 py-4 text-right font-medium text-slate-900">Rp {{ number_format($t->nominal, 0, ',', '.') }}</td>
                            <td class="px-6 py-4">
                                @if($t->sudahUnggahSurat())
                                    <a href="{{ route('admin.tanggungan.unduh-surat', $t) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-blue-200 bg-blue-50 hover:bg-blue-100 text-xs font-medium text-blue-700">
                                        <x-icon name="download" class="w-3.5 h-3.5" />
                                        <span>Unduh Surat PDF</span>
                                    </a>
                                    <div class="text-[11px] text-slate-400 mt-1 truncate max-w-[180px]">{{ $t->surat_bebas_nama }}</div>
                                @else
                                    <span class="inline-flex px-2.5 py-1 rounded-md bg-slate-100 text-slate-500 text-xs">Belum diunggah</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex px-2.5 py-1 rounded-md text-xs font-medium {{ $t->status === 'bebas' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                    {{ $t->status === 'bebas' ? 'Bebas' : 'Aktif' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if($t->status === 'aktif' && !$t->sudahUnggahSurat())
                                    <span class="inline-flex px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-slate-400 text-xs font-medium">
                                        Menunggu Upload Surat
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('admin.tanggungan.toggle', $t) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3.5 py-2 rounded-lg border text-xs font-medium cursor-pointer {{ $t->status === 'aktif' ? 'border-emerald-600 bg-emerald-600 text-white hover:bg-emerald-700' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                                            {{ $t->status === 'aktif' ? 'Verifikasi & Ubah Bebas' : 'Aktifkan Kembali' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada data tanggungan unit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
