@extends('layouts.app')
@section('title', 'Dashboard Keuangan')
@section('body')
<x-shell :menu="[['Tagihan & Verifikasi SPP', route('keuangan')]]" section="Keuangan" identity="Petugas Keuangan — Perubahan SPP & Pembayaran">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.18em] text-[#0a4d33]">Layanan Keuangan</p>
        <h2 class="mt-2 text-2xl font-extrabold">Tagihan Perubahan SPP &amp; Verifikasi</h2>
        <p class="mt-2 text-sm text-gray-500">Terbitkan tagihan perubahan SPP, pratinjau bukti bayar dari mahasiswa, dan pantau verifikasi pembayaran lunas.</p>
    </div>

    @if (session('success'))
        <div class="rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    <section class="soft space-y-5 rounded-3xl border border-gray-200 bg-white p-6 sm:p-8">
        <div>
            <h3 class="font-bold">Daftar Pengajuan Jalur Keuangan</h3>
            <p class="mt-1 text-sm text-gray-500">Pengajuan dengan status proses paralel memerlukan penerbitan tagihan perubahan SPP dan verifikasi lunas.</p>
        </div>

        @forelse ($pengajuan as $item)
            @php
                $uktLunas = (bool) ($item->mahasiswa?->is_ukt_lunas ?? true);
                $defaultNominal = $uktLunas ? 250000 : 2500000;
            @endphp
            <article class="rounded-2xl border border-gray-200 p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-[260px] flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-[10px] font-bold text-gray-700">{{ str_replace('_', ' ', $item->status) }}</span>
                            <span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $item->keuangan_status === 'lunas' ? 'bg-green-50 text-green-800' : 'bg-amber-50 text-amber-800' }}">
                                SPP: {{ strtoupper(str_replace('_', ' ', $item->keuangan_status)) }}
                            </span>
                            <span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $uktLunas ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-800' }}">
                                Data UKT SIAKAD: {{ $uktLunas ? 'Lunas' : 'Ada Tunggakan' }}
                            </span>
                        </div>
                        <h4 class="mt-4 font-bold">{{ $item->mahasiswa?->nama ?? 'Mahasiswa' }}</h4>
                        <p class="mt-1 text-sm text-gray-500">{{ $item->mahasiswa?->nim }} · {{ $item->mahasiswa?->prodi }} · {{ $item->semester_cuti ?? 'Periode berjalan' }}</p>
                        @if ($item->nominal_tagihan_spp > 0 || $item->keuangan_status !== 'menunggu_tagihan')
                            <p class="mt-2 text-sm font-semibold text-gray-800">
                                Tagihan Perubahan SPP: Rp {{ number_format($item->nominal_tagihan_spp, 0, ',', '.') }}
                            </p>
                        @endif
                        @if ($item->catatan_keuangan)
                            <p class="mt-1 text-xs text-gray-500">{{ $item->catatan_keuangan }}</p>
                        @endif

                        @if ($item->bukti_bayar_path)
                            @php($buktiUrl = route('keuangan.bukti.preview', $item))
                            @php($ext = strtolower(pathinfo($item->bukti_bayar_path, PATHINFO_EXTENSION)))
                            <div class="mt-4 max-w-xs rounded-xl border border-gray-200 bg-gray-50 p-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-gray-700">Bukti Bayar SPP</span>
                                    <a href="{{ $buktiUrl }}" target="_blank" rel="noopener" class="text-xs font-semibold text-[#0a4d33] hover:underline">Buka / Pratinjau ↗</a>
                                </div>
                                @if (in_array($ext, ['jpg', 'jpeg', 'png']))
                                    <a href="{{ $buktiUrl }}" target="_blank" rel="noopener">
                                        <img src="{{ $buktiUrl }}" alt="Bukti bayar SPP" class="mt-2 h-28 w-full rounded-lg object-cover">
                                    </a>
                                @elseif ($ext === 'pdf')
                                    <p class="mt-2 rounded-lg bg-white p-2.5 text-center text-xs text-gray-500">Dokumen PDF · klik untuk pratinjau</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($item->status === 'PROSES_PARALEL')
                        <div class="w-full max-w-md space-y-3 rounded-2xl bg-gray-50 p-4">
                            @if ($item->keuangan_status === 'menunggu_tagihan')
                                <form method="POST" action="{{ route('keuangan.tagihan', $item) }}" class="space-y-3">
                                    @csrf
                                    <label class="block text-xs font-semibold text-gray-600">
                                        Nominal Tagihan Perubahan SPP (Rp)
                                        <input type="number" min="0" name="nominal_tagihan_spp" value="{{ $defaultNominal }}" required class="mt-1.5 w-full rounded-xl border border-gray-200 bg-white p-2.5 text-sm">
                                    </label>
                                    <label class="block text-xs font-semibold text-gray-600">
                                        Catatan Tagihan
                                        <input type="text" name="catatan_keuangan" value="{{ $uktLunas ? 'Biaya administrasi perubahan status SPP cuti.' : 'Tunggakan UKT + biaya perubahan SPP cuti.' }}" class="mt-1.5 w-full rounded-xl border border-gray-200 bg-white p-2.5 text-sm">
                                    </label>
                                    <label class="flex items-center gap-2 text-xs text-gray-600">
                                        <input type="hidden" name="simulasi_gagal_bayar" value="0">
                                        <input type="checkbox" name="simulasi_gagal_bayar" value="1" class="h-4 w-4 accent-[#0a4d33]">
                                        Simulasikan verifikasi gagal pada pembayaran pertama (uji loop Lunas? = Tidak)
                                    </label>
                                    <button class="w-full rounded-xl bg-[#0a4d33] px-4 py-2.5 text-xs font-semibold text-white">Kirim Tagihan Perubahan SPP</button>
                                </form>
                            @elseif (in_array($item->keuangan_status, ['menunggu_bayar', 'perlu_bayar_ulang']))
                                <p class="text-xs text-amber-800">Menunggu mahasiswa melakukan pembayaran di Portal Mahasiswa.</p>
                                <div class="flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('keuangan.verifikasi', $item) }}">
                                        @csrf
                                        <input type="hidden" name="hasil" value="lunas">
                                        <button class="rounded-xl bg-[#0a4d33] px-3.5 py-2 text-xs font-semibold text-white">Verifikasi Lunas</button>
                                    </form>
                                    <form method="POST" action="{{ route('keuangan.verifikasi', $item) }}">
                                        @csrf
                                        <input type="hidden" name="hasil" value="perlu_bayar_ulang">
                                        <button class="rounded-xl border border-amber-300 bg-white px-3.5 py-2 text-xs font-semibold text-amber-800">Tandai Belum Lunas</button>
                                    </form>
                                </div>
                            @elseif ($item->keuangan_status === 'lunas')
                                <p class="text-xs font-semibold text-green-800">Tagihan SPP telah diverifikasi lunas.</p>
                            @endif
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <div class="rounded-2xl bg-gray-50 p-8 text-center text-sm text-gray-500">Belum ada pengajuan cuti yang masuk jalur Keuangan.</div>
        @endforelse
    </section>
</x-shell>
@endsection
