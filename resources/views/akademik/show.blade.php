@extends('layouts.app')

@section('title', "Tinjau Pengajuan {$pengajuan->kode_pengajuan}")
@section('page_title', "Persetujuan Cuti - {$pengajuan->kode_pengajuan}")

@section('content')
@php $profile = $pengajuan->mahasiswaProfile; @endphp

<div class="space-y-8">
    <div>
        <a href="{{ route('akademik.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 hover:text-slate-900">
            <x-icon name="arrow-left" class="w-4 h-4" />
            <span>Kembali ke Daftar Persetujuan</span>
        </a>
    </div>

    <x-workflow-stepper :pengajuan="$pengajuan" />

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded-xl p-6 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                <h2 class="text-base font-semibold text-slate-900">Data Pemohon &amp; Berkas Syarat Cuti</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('akademik.unduh-dokumen', [$pengajuan, 'izin']) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 transition">
                        <x-icon name="download" class="w-3.5 h-3.5" />
                        <span>Surat Izin Ortu</span>
                    </a>
                    @if($pengajuan->ktm_path)
                        <a href="{{ route('akademik.unduh-dokumen', [$pengajuan, 'ktm']) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 transition">
                            <x-icon name="download" class="w-3.5 h-3.5" />
                            <span>KTM</span>
                        </a>
                    @endif
                    @if($pengajuan->khs_path)
                        <a href="{{ route('akademik.unduh-dokumen', [$pengajuan, 'khs']) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 transition">
                            <x-icon name="download" class="w-3.5 h-3.5" />
                            <span>KHS</span>
                        </a>
                    @endif
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-5 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Nama Mahasiswa</dt>
                    <dd class="font-semibold text-slate-900 mt-1">{{ $profile->user->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">NIM / Angkatan</dt>
                    <dd class="font-semibold text-slate-900 mt-1">{{ $profile->nim }} (Angkatan {{ $profile->angkatan }})</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Program Studi / Fakultas</dt>
                    <dd class="font-medium text-slate-900 mt-1">{{ $profile->prodi }} - {{ $profile->fakultas }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Masa Studi Ditempuh</dt>
                    <dd class="font-medium text-slate-900 mt-1">{{ $profile->semester_studi_tempuh ?? 4 }} semester (Syarat min. 2 semester)</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Periode &amp; Durasi Cuti</dt>
                    <dd class="font-semibold text-slate-900 mt-1">{{ $pengajuan->semester_target }} ({{ $pengajuan->jumlah_semester }} semester)</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Kuota Cuti Terpakai</dt>
                    <dd class="font-medium text-slate-900 mt-1">{{ $profile->total_cuti_diambil }} / {{ $profile->max_kuota_cuti }} semester</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-500">Alasan Pengajuan Cuti</dt>
                    <dd class="text-slate-800 mt-1.5 p-4 rounded-lg bg-slate-50 border border-slate-200 leading-relaxed">{{ $pengajuan->alasan_cuti }}</dd>
                </div>
            </dl>

            <div class="pt-4 border-t border-slate-200 space-y-3">
                <h3 class="text-xs font-semibold text-slate-700 uppercase tracking-wider">Status Persetujuan Terpadu (DPA, Koorprodi, Dekan)</h3>
                <div class="grid grid-cols-1 gap-3 text-xs">
                    @foreach($pengajuan->persetujuanAkademiks as $pa)
                        <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50/70 space-y-1">
                            <div class="font-semibold text-slate-900">{{ $pa->roleLabel() }}</div>
                            <div class="{{ $pa->status === 'disetujui' ? 'text-emerald-700 font-medium' : ($pa->status === 'ditolak' ? 'text-red-700 font-medium' : 'text-slate-500') }}">
                                {{ ucfirst($pa->status) }}
                            </div>
                            <div class="text-[11px] text-slate-500 truncate">{{ $pa->penyetuju?->name ?? 'Menunggu keputusan terpadu' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white border border-slate-200 rounded-xl p-6 space-y-5">
            <div class="border-b border-slate-200 pb-4">
                <p class="text-xs font-medium text-slate-500">Keputusan {{ $user->roleLabel() }}</p>
                <h2 class="text-base font-semibold text-slate-900 mt-1">Persetujuan Digital Pengajuan Cuti</h2>
            </div>

            @if($bisaPutuskan)
                <form method="POST" action="{{ route('akademik.putuskan', $pengajuan) }}" class="space-y-5">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-2">Pilih Keputusan</label>
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <label class="flex items-center gap-2.5 p-3.5 rounded-lg border border-slate-300 cursor-pointer has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/60">
                                <input type="radio" name="keputusan" value="disetujui" checked class="text-emerald-700 focus:ring-emerald-700">
                                <span class="font-semibold text-emerald-800">Setujui</span>
                            </label>
                            <label class="flex items-center gap-2.5 p-3.5 rounded-lg border border-slate-300 cursor-pointer has-[:checked]:border-red-600 has-[:checked]:bg-red-50/60">
                                <input type="radio" name="keputusan" value="ditolak" class="text-red-700 focus:ring-red-700">
                                <span class="font-semibold text-red-800">Tolak</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="catatan" class="block text-xs font-medium text-slate-700 mb-2">Catatan Pertimbangan</label>
                        <textarea id="catatan" name="catatan" rows="4"
                                  placeholder="Tuliskan catatan persetujuan atau alasan penolakan."
                                  class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-700/20 focus:border-blue-700"></textarea>
                    </div>

                    <p class="text-xs text-slate-500 leading-relaxed">
                        Persetujuan DPA, Koorprodi, dan Dekan dijadikan <strong>1 persetujuan terpadu</strong>. Jika ditolak, status pengajuan menjadi <strong>Ditolak Fakultas</strong>. Jika disetujui, sistem langsung memeriksa bebas tanggungan unit.
                    </p>

                    <button type="submit" class="w-full py-2.5 px-5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium transition cursor-pointer">
                        Simpan Keputusan Digital
                    </button>
                </form>
            @else
                <div class="p-4 rounded-lg border border-slate-200 bg-slate-50 text-sm space-y-2">
                    <div class="font-semibold text-slate-900">Keputusan Anda: {{ ucfirst($persetujuanSaya?->status ?? '-') }}</div>
                    <div class="text-slate-600 text-xs">Catatan: {{ $persetujuanSaya?->catatan ?? '-' }}</div>
                    <div class="text-slate-500 text-xs">Waktu: {{ optional($persetujuanSaya?->diputuskan_at)->format('d/m/Y H:i') ?? '-' }}</div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
