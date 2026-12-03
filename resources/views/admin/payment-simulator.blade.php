@extends('layouts.app')

@section('title', 'Simulator Payment Gateway Bank Mitra - Admin SIAKAD')
@section('page_title', 'Simulator Payment Gateway Bank Mitra')

@section('content')
<div class="space-y-8">
    <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-1.5">
        <h2 class="text-base font-semibold text-slate-900">Verifikasi Callback Pembayaran Virtual Account (Host-to-Host)</h2>
        <p class="text-sm text-slate-600 leading-relaxed">
            Pelunasan <strong>VA SPP Cuti (25%)</strong> otomatis mengubah status mahasiswa menjadi <strong>Cuti</strong> dan membuat <strong>Draf Surat Cuti Digital</strong> untuk Kepala BAKK.
            Pelunasan <strong>VA SPP Semester Aktif</strong> otomatis mengaktifkan status mahasiswa dan membuka menu <strong>KRS Online</strong>.
        </p>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-slate-900">Daftar Tagihan Virtual Account</h3>
            <span class="text-xs text-slate-500">{{ $tagihanList->count() }} tagihan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5 text-left font-medium">Nomor VA</th>
                        <th class="px-6 py-3.5 text-left font-medium">Jenis Tagihan</th>
                        <th class="px-6 py-3.5 text-left font-medium">Mahasiswa</th>
                        <th class="px-6 py-3.5 text-right font-medium">Nominal</th>
                        <th class="px-6 py-3.5 text-left font-medium">Status &amp; Referensi</th>
                        <th class="px-6 py-3.5 text-right font-medium">Callback</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($tagihanList as $va)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-4 font-mono text-xs font-semibold text-slate-900">{{ $va->kode_va }}</td>
                            <td class="px-6 py-4 font-medium text-slate-800">{{ $va->jenisLabel() }}</td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900">{{ $va->mahasiswaProfile->user->name }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ $va->mahasiswaProfile->nim }}</div>
                            </td>
                            <td class="px-6 py-4 text-right font-semibold text-slate-900">Rp {{ number_format($va->nominal, 0, ',', '.') }}</td>
                            <td class="px-6 py-4">
                                @if($va->status === 'lunas')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-xs font-medium">
                                        <x-icon name="check-circle" class="w-3.5 h-3.5" /> Lunas
                                    </span>
                                    <div class="text-xs font-mono text-slate-500 mt-1">{{ $va->bank_reference }}</div>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded bg-amber-50 text-amber-800 text-xs font-medium">
                                        <x-icon name="clock" class="w-3.5 h-3.5" /> Belum Bayar
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if($va->status === 'belum_bayar')
                                    <form method="POST" action="{{ route('admin.payment-simulator.callback', $va) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium transition cursor-pointer">
                                            <x-icon name="credit-card" class="w-4 h-4" />
                                            <span>Kirim Callback Lunas</span>
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Terverifikasi {{ optional($va->paid_at)->format('d/m/Y H:i') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada tagihan Virtual Account.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
