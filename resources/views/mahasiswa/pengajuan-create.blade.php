@extends('layouts.app')

@section('title', 'Pengajuan Cuti Online - SIAKAD UTM')
@section('page_title', 'Pengajuan Cuti Kuliah Online')

@section('content')
<div class="max-w-3xl space-y-6">
    <div>
        <a href="{{ route('mahasiswa.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 hover:text-slate-900">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Dashboard</span>
        </a>
    </div>

    {{-- Validasi Kelayakan Otomatis Real-time --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Validasi Kelayakan Otomatis (Basis Data SIAKAD)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pengecekan paralel status aktif semester berjalan, masa studi minimal 2 semester, dan kuota riwayat cuti.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-medium {{ $kelayakan['eligible'] ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20' }}">
                <x-icon :name="$kelayakan['eligible'] ? 'check-circle' : 'x-circle'" class="w-4 h-4" />
                <span>{{ $kelayakan['eligible'] ? 'Memenuhi Syarat' : 'Tidak Memenuhi Syarat' }}</span>
            </span>
        </div>

        <div class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-4 rounded-lg border {{ $kelayakan['aktif_lolos'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-red-200 bg-red-50/40' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-900">1. Status Semester Berjalan</span>
                    <x-icon :name="$kelayakan['aktif_lolos'] ? 'check-circle' : 'x-circle'" class="w-4 h-4 {{ $kelayakan['aktif_lolos'] ? 'text-emerald-600' : 'text-red-600' }}" />
                </div>
                <p class="text-xs text-slate-600 mt-2">
                    Tercatat: <strong>{{ $profile->status_akademik }}</strong> (wajib: Aktif).
                </p>
            </div>

            <div class="p-4 rounded-lg border {{ $kelayakan['semester_lolos'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-red-200 bg-red-50/40' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-900">2. Masa Studi Minimal</span>
                    <x-icon :name="$kelayakan['semester_lolos'] ? 'check-circle' : 'x-circle'" class="w-4 h-4 {{ $kelayakan['semester_lolos'] ? 'text-emerald-600' : 'text-red-600' }}" />
                </div>
                <p class="text-xs text-slate-600 mt-2">
                    Telah menempuh: <strong>{{ $profile->semester_studi_tempuh }} semester</strong> (min. 2 semester).
                </p>
            </div>

            <div class="p-4 rounded-lg border {{ $kelayakan['kuota_lolos'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-red-200 bg-red-50/40' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-900">3. Kuota Maksimal Cuti</span>
                    <x-icon :name="$kelayakan['kuota_lolos'] ? 'check-circle' : 'x-circle'" class="w-4 h-4 {{ $kelayakan['kuota_lolos'] ? 'text-emerald-600' : 'text-red-600' }}" />
                </div>
                <p class="text-xs text-slate-600 mt-2">
                    Terpakai: <strong>{{ $profile->total_cuti_diambil }}</strong> / <strong>{{ $profile->max_kuota_cuti }} sem.</strong> (sisa: {{ $kelayakan['sisa_kuota'] }}).
                </p>
            </div>
        </div>
    </div>

    @if(!$kelayakan['eligible'])
        <div class="bg-white border border-red-200 rounded-xl p-6">
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-lg bg-red-50 text-red-700 flex items-center justify-center shrink-0">
                    <x-icon name="x-circle" class="w-5 h-5" />
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-base font-semibold text-red-900">Pengajuan Cuti Ditolak Otomatis</h3>
                    <p class="text-sm text-red-700">Akses formulir pengajuan cuti ditutup karena syarat kelayakan awal tidak terpenuhi:</p>
                    <ul class="list-disc list-inside text-xs text-red-800 pt-1 space-y-1">
                        @foreach($kelayakan['alasan'] as $alasan)
                            <li>{{ $alasan }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @else
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Formulir Pengajuan Cuti Online &amp; Berkas Persyaratan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Unduh template surat izin orang tua terlebih dahulu, lalu unggah bersama KTM dan KHS untuk persetujuan terpadu (DPA, Koorprodi, Dekan).</p>
                </div>
                <a href="{{ route('mahasiswa.pengajuan.template-izin') }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-blue-200 bg-blue-50 hover:bg-blue-100 text-xs font-semibold text-blue-700 transition">
                    <x-icon name="download" class="w-4 h-4" />
                    <span>Unduh Template Surat Orang Tua (PDF)</span>
                </a>
            </div>

            <form method="POST" action="{{ route('mahasiswa.pengajuan.store') }}" enctype="multipart/form-data" class="p-6 space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="semester_target" class="block text-xs font-medium text-slate-700 mb-2">Semester Target Cuti</label>
                        <select id="semester_target" name="semester_target" required
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-700/20 focus:border-blue-700">
                            <option value="2026/2027 Ganjil" @selected(old('semester_target') === '2026/2027 Ganjil')>2026/2027 Ganjil</option>
                            <option value="2026/2027 Genap" @selected(old('semester_target') === '2026/2027 Genap')>2026/2027 Genap</option>
                            <option value="2027/2028 Ganjil" @selected(old('semester_target') === '2027/2028 Ganjil')>2027/2028 Ganjil</option>
                        </select>
                    </div>

                    <div>
                        <label for="jumlah_semester" class="block text-xs font-medium text-slate-700 mb-2">Jumlah Semester Cuti (Maks. {{ $kelayakan['sisa_kuota'] }})</label>
                        <select id="jumlah_semester" name="jumlah_semester" required
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-700/20 focus:border-blue-700">
                            @for($i = 1; $i <= $kelayakan['sisa_kuota']; $i++)
                                <option value="{{ $i }}" @selected((int) old('jumlah_semester', 1) === $i)>{{ $i }} Semester</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div>
                    <label for="alasan_cuti" class="block text-xs font-medium text-slate-700 mb-2">Alasan Pengajuan Cuti Kuliah</label>
                    <textarea id="alasan_cuti" name="alasan_cuti" rows="4" required
                              placeholder="Tuliskan alasan pengajuan cuti kuliah secara jelas dan lengkap (minimal 15 karakter)."
                              class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-700/20 focus:border-blue-700">{{ old('alasan_cuti') }}</textarea>
                </div>

                <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-4 flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-1 max-w-lg">
                        <p class="text-xs font-semibold text-blue-900">Template Surat Permohonan BSS / Izin Orang Tua (Format UTM)</p>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Unduh template resmi yang sudah terisi identitas Anda, tanda tangani oleh <strong>2 pihak (Orang Tua/Wali &amp; Pemohon)</strong>, lalu pindai dan unggah kembali dalam format PDF di bawah ini.
                        </p>
                    </div>
                    <a href="{{ route('mahasiswa.pengajuan.template-izin') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-white border border-blue-300 hover:bg-blue-50 text-xs font-semibold text-blue-700 transition shrink-0">
                        <x-icon name="download" class="w-4 h-4" />
                        <span>Unduh Template (2 TTD)</span>
                    </a>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="surat_izin_ortu" class="block text-xs font-medium text-slate-700 mb-2">1. Surat Izin Orang Tua / Wali (PDF, maks. 2 MB) <span class="text-red-600">*</span></label>
                        <div class="rounded-lg border border-dashed border-slate-300 p-4 bg-slate-50/60">
                            <div class="flex items-center gap-3">
                                <x-icon name="upload" class="w-5 h-5 text-slate-400 shrink-0" />
                                <input id="surat_izin_ortu" name="surat_izin_ortu" type="file" accept="application/pdf,.pdf" required
                                       class="block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-medium file:bg-white file:text-slate-700 hover:file:bg-slate-100">
                            </div>
                            <p class="text-xs text-slate-500 mt-2">Wajib format PDF (sudah ditandatangani Orang Tua/Wali dan Mahasiswa).</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="ktm" class="block text-xs font-medium text-slate-700 mb-2">2. Kartu Tanda Mahasiswa / KTM (PDF/JPG/PNG, maks. 2 MB) <span class="text-red-600">*</span></label>
                            <div class="rounded-lg border border-dashed border-slate-300 p-4 bg-slate-50/60">
                                <input id="ktm" name="ktm" type="file" accept="application/pdf,.pdf,image/jpeg,image/png,.jpg,.jpeg,.png" required
                                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-medium file:bg-white file:text-slate-700 hover:file:bg-slate-100">
                                <p class="text-xs text-slate-500 mt-2">Scan/foto KTM aktif mahasiswa UTM.</p>
                            </div>
                        </div>

                        <div>
                            <label for="khs" class="block text-xs font-medium text-slate-700 mb-2">3. Kartu Hasil Studi / KHS (PDF, maks. 2 MB) <span class="text-red-600">*</span></label>
                            <div class="rounded-lg border border-dashed border-slate-300 p-4 bg-slate-50/60">
                                <input id="khs" name="khs" type="file" accept="application/pdf,.pdf" required
                                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-medium file:bg-white file:text-slate-700 hover:file:bg-slate-100">
                                <p class="text-xs text-slate-500 mt-2">KHS kumulatif / semester terakhir (bukti min. 2 semester).</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-5 border-t border-slate-200 flex flex-wrap items-center justify-between gap-4">
                    <p class="text-xs text-slate-500">Persetujuan Tujuan: <strong class="text-slate-700">Pimpinan Akademik Terpadu (DPA, Koorprodi, Dekan)</strong></p>
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium transition cursor-pointer">
                        <span>Kirim Pengajuan Cuti</span>
                        <x-icon name="arrow-right" class="w-4 h-4" />
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
