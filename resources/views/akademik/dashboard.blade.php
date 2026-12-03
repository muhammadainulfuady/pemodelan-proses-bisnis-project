@extends('layouts.app')

@section('title', 'Persetujuan Cuti - Pimpinan Akademik')
@section('page_title', 'Persetujuan Digital Pengajuan Cuti')

@section('content')
<div class="space-y-8">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">{{ $user->name }}</h2>
        <p class="text-sm text-slate-500 mt-1">{{ $user->roleLabel() }} - {{ $user->prodi ? "{$user->prodi}, " : '' }}{{ $user->fakultas }}</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Menunggu Keputusan Anda</p>
            <p class="mt-2 text-2xl font-semibold text-blue-700">{{ $menungguSaya->count() }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Telah Anda Putuskan</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $riwayat->count() }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs font-medium text-slate-500">Tembusan Surat Cuti Fakultas</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $tembusanSurat->count() }}</p>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Antrean Persetujuan Cuti ({{ $user->roleLabel() }})</h3>
                <p class="text-xs text-slate-500 mt-0.5">Persetujuan berjalan secara paralel bersama DPA, Kaprodi, dan Dekan.</p>
            </div>
            <span class="text-xs font-medium text-slate-600">{{ $menungguSaya->count() }} pengajuan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5 text-left font-medium">Kode</th>
                        <th class="px-6 py-3.5 text-left font-medium">Mahasiswa</th>
                        <th class="px-6 py-3.5 text-left font-medium">Periode</th>
                        <th class="px-6 py-3.5 text-left font-medium">Status Paralel</th>
                        <th class="px-6 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($menungguSaya as $p)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-4 font-medium text-slate-900">{{ $p->kode_pengajuan }}</td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900">{{ $p->mahasiswaProfile->user->name }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ $p->mahasiswaProfile->nim }} - {{ $p->mahasiswaProfile->prodi }}</div>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-600">{{ $p->semester_target }} ({{ $p->jumlah_semester }} sem.)</td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1.5 text-xs">
                                    @foreach($p->persetujuanAkademiks as $pa)
                                        <span class="px-2 py-0.5 rounded font-medium {{ $pa->status === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : ($pa->status === 'ditolak' ? 'bg-red-50 text-red-700' : 'bg-slate-100 text-slate-600') }}">
                                            {{ strtoupper($pa->role_penyetuju) }}: {{ ucfirst($pa->status) }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('akademik.show', $p) }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium transition">
                                    <span>Tinjau</span>
                                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Tidak ada pengajuan cuti yang menunggu keputusan Anda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
            <h3 class="text-sm font-semibold text-slate-900">Riwayat Keputusan Anda</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5 text-left font-medium">Kode</th>
                        <th class="px-6 py-3.5 text-left font-medium">Mahasiswa</th>
                        <th class="px-6 py-3.5 text-left font-medium">Keputusan Anda</th>
                        <th class="px-6 py-3.5 text-left font-medium">Status Pengajuan</th>
                        <th class="px-6 py-3.5 text-right font-medium">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($riwayat as $p)
                        @php $mine = $p->persetujuanAkademiks->firstWhere('role_penyetuju', $user->role); @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-4 font-medium text-slate-900">{{ $p->kode_pengajuan }}</td>
                            <td class="px-6 py-4 text-slate-700">{{ $p->mahasiswaProfile->user->name }} ({{ $p->mahasiswaProfile->nim }})</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-0.5 rounded text-xs font-medium {{ $mine?->status === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                    {{ ucfirst($mine?->status ?? '-') }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-0.5 rounded text-xs {{ $p->statusBadgeClass() }}">{{ $p->statusLabel() }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('akademik.show', $p) }}" class="text-blue-700 hover:underline text-xs font-medium">Lihat</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500">Belum ada riwayat keputusan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($tembusanSurat->isNotEmpty())
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                <h3 class="text-sm font-semibold text-slate-900">Tembusan Digital Surat Cuti Resmi (BAKK)</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5 text-left font-medium">Nomor Surat</th>
                            <th class="px-6 py-3.5 text-left font-medium">Mahasiswa</th>
                            <th class="px-6 py-3.5 text-left font-medium">Tanggal Tembusan</th>
                            <th class="px-6 py-3.5 text-right font-medium">Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($tembusanSurat as $t)
                            <tr>
                                <td class="px-6 py-4 font-mono text-xs font-semibold text-slate-900">{{ $t->nomor_surat }}</td>
                                <td class="px-6 py-4 text-slate-700">{{ $t->pengajuanCuti->mahasiswaProfile->user->name }} ({{ $t->pengajuanCuti->mahasiswaProfile->nim }})</td>
                                <td class="px-6 py-4 text-xs text-slate-500">{{ optional($t->tembusan_fakultas_at)->format('d/m/Y H:i') }}</td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('verifikasi.tte', ['hash' => $t->tte_hash]) }}" target="_blank" class="text-blue-700 hover:underline text-xs font-medium">Verifikasi TTE</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
