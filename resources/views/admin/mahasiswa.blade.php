@extends('layouts.app')

@section('title', 'Kelola Data Mahasiswa - Admin SIAKAD')
@section('page_title', 'Data Akademik Mahasiswa')

@section('content')
<div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
        <h2 class="text-sm font-semibold text-slate-900">Profil Akademik Mahasiswa</h2>
        <p class="text-xs text-slate-500 mt-0.5">Kelola status akademik, riwayat kuota cuti, nominal UKT, dan akses KRS mahasiswa.</p>
    </div>

    <div class="divide-y divide-slate-200">
        @foreach($profiles as $mp)
            <form method="POST" action="{{ route('admin.mahasiswa.update', $mp) }}" class="p-6 grid grid-cols-1 lg:grid-cols-12 gap-4 items-end text-sm">
                @csrf
                @method('PUT')

                <div class="lg:col-span-3 space-y-0.5">
                    <div class="font-semibold text-slate-900">{{ $mp->user->name }}</div>
                    <div class="text-xs text-slate-500">{{ $mp->nim }} - {{ $mp->prodi }}</div>
                    <div class="text-xs text-slate-400">DPA: {{ $mp->dpa?->name ?? '-' }}</div>
                </div>

                <div class="lg:col-span-2">
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Status Akademik</label>
                    <select name="status_akademik" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="Aktif" @selected($mp->status_akademik === 'Aktif')>Aktif</option>
                        <option value="Cuti" @selected($mp->status_akademik === 'Cuti')>Cuti</option>
                        <option value="Nonaktif" @selected($mp->status_akademik === 'Nonaktif')>Nonaktif</option>
                    </select>
                </div>

                <div class="lg:col-span-1">
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Sem.</label>
                    <input type="number" name="semester_studi_tempuh" value="{{ $mp->semester_studi_tempuh ?? 4 }}" min="1" max="14" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="lg:col-span-1">
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Cuti</label>
                    <input type="number" name="total_cuti_diambil" value="{{ $mp->total_cuti_diambil }}" min="0" max="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="lg:col-span-1">
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Maks.</label>
                    <input type="number" name="max_kuota_cuti" value="{{ $mp->max_kuota_cuti }}" min="1" max="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="lg:col-span-2">
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">UKT (Rp)</label>
                    <input type="number" name="nominal_ukt" value="{{ $mp->nominal_ukt }}" min="0" step="50000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="lg:col-span-1 pb-2">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs">
                        <input type="checkbox" name="akses_krs" value="1" @checked($mp->akses_krs) class="rounded border-slate-300 text-blue-700">
                        <span class="font-medium text-slate-700">KRS</span>
                    </label>
                </div>

                <div class="lg:col-span-1 text-right">
                    <button type="submit" class="w-full py-2 px-3 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium transition cursor-pointer">
                        Simpan
                    </button>
                </div>
            </form>
        @endforeach
    </div>
</div>
@endsection
