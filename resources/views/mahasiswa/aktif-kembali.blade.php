@extends('layouts.app')

@section('title', 'Pengaktifan Kembali Pasca-Cuti - SIAKAD UTM')
@section('page_title', 'Pengaktifan Kembali Pasca-Cuti')

@section('content')
<div class="max-w-4xl space-y-6">
    @if(!$pengajuanCutiAktif)
        <div class="bg-white border border-slate-200 rounded-xl p-6 flex items-start gap-4">
            <x-icon name="alert-circle" class="w-5 h-5 text-slate-400 shrink-0 mt-0.5" />
            <div class="space-y-1.5">
                <h2 class="text-base font-semibold text-slate-900">Tidak Ada Status Cuti yang Perlu Diaktifkan Kembali</h2>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Status akademik Anda saat ini <strong>{{ $profile->status_akademik }}</strong>. Menu ini digunakan setelah Anda berstatus Cuti dan Surat Cuti Resmi (TTE) telah diterbitkan.
                </p>
                @if($profile->akses_krs)
                    <a href="{{ route('mahasiswa.krs.index') }}" class="inline-flex items-center gap-1.5 pt-2 text-sm font-medium text-blue-700 hover:underline">
                        <span>Buka Menu KRS Online</span>
                        <x-icon name="arrow-right" class="w-4 h-4" />
                    </a>
                @endif
            </div>
        </div>
    @else
        @php
            $aktif = $pengajuanCutiAktif->pengajuanAktifKembali;
            $vaAktif = $aktif?->tagihanVaAktif;
            $arsip = $pengajuanCutiAktif->arsipSuratCuti;
        @endphp

        <div class="bg-white border border-slate-200 rounded-xl p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-medium text-slate-500">Surat Cuti Aktif</p>
                <h2 class="text-base font-semibold font-mono text-slate-900 mt-1">{{ $arsip?->nomor_surat ?? $pengajuanCutiAktif->kode_pengajuan }}</h2>
                <p class="text-sm text-slate-600 mt-1">Periode Cuti: {{ $pengajuanCutiAktif->semester_target }} ({{ $pengajuanCutiAktif->jumlah_semester }} semester) | Status: <strong>{{ $profile->status_akademik }}</strong></p>
            </div>
            @if($arsip && $arsip->status === 'terbit')
                <a href="{{ route('mahasiswa.pengajuan.unduh-surat', $pengajuanCutiAktif) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 transition">
                    <x-icon name="download" class="w-4 h-4" />
                    <span>Unduh Surat Cuti (PDF)</span>
                </a>
            @endif
        </div>

        @if(!$aktif)
            <div class="bg-white border border-slate-200 rounded-xl p-6 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-start gap-3.5 max-w-xl">
                    <x-icon name="clock" class="w-5 h-5 text-blue-700 shrink-0 mt-0.5" />
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Simulasi Masa Cuti Selesai</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Aktifkan toggle ini untuk mensimulasikan bahwa masa cuti telah berakhir sehingga formulir Aktif Kembali Online dapat diisi.
                        </p>
                    </div>
                </div>
                <form method="POST" action="{{ route('mahasiswa.pengajuan.toggle-masa-cuti', $pengajuanCutiAktif) }}">
                    @csrf
                    <input type="hidden" name="selesai" value="{{ $pengajuanCutiAktif->masa_cuti_selesai_simulasi ? '0' : '1' }}">
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-xs font-medium border transition cursor-pointer {{ $pengajuanCutiAktif->masa_cuti_selesai_simulasi ? 'bg-emerald-50 border-emerald-300 text-emerald-800 hover:bg-emerald-100' : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                        <x-icon :name="$pengajuanCutiAktif->masa_cuti_selesai_simulasi ? 'check-circle' : 'clock'" class="w-4 h-4" />
                        <span>{{ $pengajuanCutiAktif->masa_cuti_selesai_simulasi ? 'Masa Cuti Selesai: Aktif' : 'Aktifkan Simulasi Masa Cuti Selesai' }}</span>
                    </button>
                </form>
            </div>

            @if($pengajuanCutiAktif->masa_cuti_selesai_simulasi)
                <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                        <h3 class="text-sm font-semibold text-slate-900">Formulir Pengajuan Aktif Kembali Online</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Sistem akan otomatis menerbitkan Virtual Account SPP Semester Aktif.</p>
                    </div>
                    <form method="POST" action="{{ route('mahasiswa.aktif-kembali.store', $pengajuanCutiAktif) }}" class="p-6 space-y-5">
                        @csrf
                        <div>
                            <label for="semester_aktif_target" class="block text-xs font-medium text-slate-700 mb-2">Semester Aktif Kembali</label>
                            <select id="semester_aktif_target" name="semester_aktif_target" required
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-700/20 focus:border-blue-700">
                                <option value="2026/2027 Genap">2026/2027 Genap</option>
                                <option value="2027/2028 Ganjil">2027/2028 Ganjil</option>
                                <option value="2027/2028 Genap">2027/2028 Genap</option>
                            </select>
                        </div>
                        <div>
                            <label for="catatan" class="block text-xs font-medium text-slate-700 mb-2">Catatan Tambahan (Opsional)</label>
                            <textarea id="catatan" name="catatan" rows="3"
                                      placeholder="Pernyataan kesiapan mengikuti perkuliahan semester aktif."
                                      class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-700/20 focus:border-blue-700"></textarea>
                        </div>
                        <div class="flex justify-end pt-2">
                            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium transition cursor-pointer">
                                <span>Ajukan Aktif Kembali &amp; Terbitkan VA SPP</span>
                                <x-icon name="arrow-right" class="w-4 h-4" />
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        @elseif($aktif->status === \App\Models\PengajuanAktifKembali::STATUS_MENUNGGU_VA && $vaAktif)
            <div class="bg-white border border-blue-200 rounded-xl p-6 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-6">
                    <div class="max-w-xl">
                        <p class="text-xs font-medium text-blue-700 uppercase tracking-wider">Virtual Account SPP Semester Aktif</p>
                        <h3 class="text-base font-semibold text-slate-900 mt-1">{{ $aktif->kode_aktif }} - {{ $aktif->semester_aktif_target }}</h3>
                        <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                            Setelah pembayaran VA diverifikasi oleh Bank Mitra (Host-to-Host), status mahasiswa otomatis menjadi <strong>Aktif</strong> dan menu <strong>KRS Online</strong> terbuka.
                        </p>
                    </div>
                    <div class="p-5 rounded-xl border border-slate-200 bg-slate-50 text-right min-w-[240px]">
                        <p class="text-xs font-medium text-slate-500 uppercase">Nomor Virtual Account</p>
                        <p class="text-xl font-mono font-semibold text-slate-900 mt-1">{{ $vaAktif->kode_va }}</p>
                        <p class="text-base font-semibold text-blue-700 mt-1.5">Rp {{ number_format($vaAktif->nominal, 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-4">
                    <p class="text-xs text-slate-500">Bank Mitra: {{ $vaAktif->bank_mitra }}</p>
                    <form method="POST" action="{{ route('mahasiswa.tagihan.simulasi-bayar', $vaAktif) }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium transition cursor-pointer">
                            <x-icon name="credit-card" class="w-4 h-4" />
                            <span>Simulasi Bayar VA SPP Semester Aktif</span>
                        </button>
                    </form>
                </div>
            </div>
        @elseif($aktif->status === \App\Models\PengajuanAktifKembali::STATUS_SIAP_KRS)
            <div class="bg-white border border-emerald-200 rounded-xl p-6 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">Status Aktif - Akses KRS Online Terbuka</h3>
                        <p class="text-sm text-slate-600 mt-1">Pembayaran VA SPP Semester Aktif telah terverifikasi. Lanjutkan ke menu KRS Online.</p>
                    </div>
                </div>
                <a href="{{ route('mahasiswa.krs.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium transition">
                    <x-icon name="book-open" class="w-4 h-4" />
                    <span>Isi KRS Online</span>
                </a>
            </div>
        @endif
    @endif

    @if($riwayatAktif->isNotEmpty())
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                <h3 class="text-sm font-semibold text-slate-900">Riwayat Pengajuan Aktif Kembali</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-600">
                        <tr>
                            <th class="px-6 py-3.5 text-left font-medium">Kode</th>
                            <th class="px-6 py-3.5 text-left font-medium">Semester Aktif</th>
                            <th class="px-6 py-3.5 text-left font-medium">Kode VA</th>
                            <th class="px-6 py-3.5 text-left font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($riwayatAktif as $r)
                            <tr>
                                <td class="px-6 py-4 font-medium text-slate-900">{{ $r->kode_aktif }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $r->semester_aktif_target }}</td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-700">{{ $r->tagihanVaAktif?->kode_va ?? '-' }}</td>
                                <td class="px-6 py-4 text-slate-700">{{ $r->statusLabel() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
