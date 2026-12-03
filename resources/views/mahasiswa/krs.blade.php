@extends('layouts.app')

@section('title', 'KRS Online - SIAKAD UTM')
@section('page_title', 'Kartu Rencana Studi (KRS) Online')

@section('content')
<div class="space-y-6">
    @if($profile->status_akademik !== 'Aktif' || !$profile->akses_krs)
        <div class="bg-white border border-slate-200 rounded-xl p-6 max-w-2xl flex items-start gap-4">
            <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                <x-icon name="lock" class="w-5 h-5" />
            </div>
            <div class="space-y-1.5">
                <h2 class="text-base font-semibold text-slate-900">Akses KRS Online Terkunci</h2>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Status akademik Anda saat ini <strong>{{ $profile->status_akademik }}</strong>. Menu KRS Online akan otomatis terbuka setelah Anda mengajukan Aktif Kembali dan melunasi VA SPP Semester Aktif.
                </p>
                <a href="{{ route('mahasiswa.aktif-kembali.index') }}" class="inline-flex items-center gap-1.5 pt-2 text-sm font-medium text-blue-700 hover:underline">
                    <span>Buka Menu Aktif Kembali</span>
                    <x-icon name="arrow-right" class="w-4 h-4" />
                </a>
            </div>
        </div>
    @else
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden"
             x-data='{
                selected: @json($selectedIds),
                sksMap: @json($mataKuliahs->pluck("sks", "id")),
                get totalSks() { return this.selected.reduce((sum, id) => sum + (Number(this.sksMap[id]) || 0), 0); }
             }'>
            <div class="px-6 py-5 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Pengisian KRS Online - Semester {{ $semesterTarget }}</h2>
                    <p class="text-xs text-slate-500 mt-1">{{ $profile->prodi }} | Status Akademik: <strong class="text-emerald-700">{{ $profile->status_akademik }}</strong></p>
                </div>
                <div class="px-4 py-2.5 rounded-lg border border-slate-200 bg-white text-right">
                    <span class="block text-xs text-slate-500">Total SKS Dipilih</span>
                    <span class="text-lg font-semibold text-blue-700"><span x-text="totalSks">0</span> SKS</span>
                </div>
            </div>

            <form method="POST" action="{{ route('mahasiswa.krs.store') }}" class="p-6 space-y-5">
                @csrf
                <div class="overflow-x-auto border border-slate-200 rounded-lg">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-600">
                            <tr>
                                <th class="px-5 py-3.5 text-center font-medium w-14">Pilih</th>
                                <th class="px-5 py-3.5 text-left font-medium">Kode</th>
                                <th class="px-5 py-3.5 text-left font-medium">Mata Kuliah</th>
                                <th class="px-5 py-3.5 text-center font-medium">SKS</th>
                                <th class="px-5 py-3.5 text-left font-medium">Dosen Pengampu</th>
                                <th class="px-5 py-3.5 text-left font-medium">Jadwal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($mataKuliahs as $mk)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-4 text-center">
                                        <input type="checkbox" name="mata_kuliah_ids[]" value="{{ $mk->id }}"
                                               x-model.number="selected"
                                               class="w-4 h-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700">
                                    </td>
                                    <td class="px-5 py-4 font-mono text-xs font-semibold text-slate-900">{{ $mk->kode }}</td>
                                    <td class="px-5 py-4 font-medium text-slate-900">{{ $mk->nama }}</td>
                                    <td class="px-5 py-4 text-center font-semibold text-slate-700">{{ $mk->sks }}</td>
                                    <td class="px-5 py-4 text-slate-600 text-xs">{{ $mk->dosen }}</td>
                                    <td class="px-5 py-4 text-slate-500 text-xs">{{ $mk->jadwal }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                    <p class="text-xs text-slate-500">
                        @if($aktifSiapKrs)
                            Menyimpan KRS akan menyelesaikan alur Pengaktifan Kembali ({{ $aktifSiapKrs->kode_aktif }}).
                        @else
                            KRS tersimpan saat ini: {{ $krsTersimpan->count() }} mata kuliah ({{ $krsTersimpan->sum(fn($r) => $r->mataKuliah->sks ?? 0) }} SKS).
                        @endif
                    </p>
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium transition cursor-pointer">
                        <x-icon name="check-circle" class="w-4 h-4" />
                        <span>Simpan KRS Online</span>
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
