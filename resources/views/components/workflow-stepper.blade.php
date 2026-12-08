@props(['pengajuan'])

@php
    $current = $pengajuan->currentStage();
    $isRejected = in_array($pengajuan->status, [
        \App\Models\PengajuanCuti::STATUS_DITOLAK_AWAL,
        \App\Models\PengajuanCuti::STATUS_DITOLAK_FAKULTAS,
    ], true);
    $isDone = $pengajuan->status === \App\Models\PengajuanCuti::STATUS_SELESAI;

    $steps = [
        ['num' => 1, 'label' => 'Validasi 3 Syarat'],
        ['num' => 2, 'label' => 'Template & Berkas'],
        ['num' => 3, 'label' => 'Persetujuan Terpadu'],
        ['num' => 4, 'label' => 'Bebas Tanggungan'],
        ['num' => 5, 'label' => 'VA SPP 25%'],
        ['num' => 6, 'label' => 'TTE Kepala BAKK'],
        ['num' => 7, 'label' => 'Aktif & KRS'],
    ];
@endphp

<div class="bg-white border border-slate-200 rounded-xl p-6 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Progres Pengajuan</p>
            <h2 class="text-base font-semibold text-slate-900 mt-1">{{ $pengajuan->kode_pengajuan }} - Semester {{ $pengajuan->semester_target }}</h2>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-medium {{ $pengajuan->statusBadgeClass() }}">
            {{ $pengajuan->statusLabel() }}
        </span>
    </div>

    <ol class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
        @foreach($steps as $step)
            @php
                $n = $step['num'];
                if ($isDone) {
                    $state = 'done';
                } elseif ($isRejected && $n === $current) {
                    $state = 'rejected';
                } elseif ($isRejected && $n > $current) {
                    $state = 'pending';
                } elseif ($n < $current) {
                    $state = 'done';
                } elseif ($n === $current) {
                    $state = 'active';
                } else {
                    $state = 'pending';
                }

                $boxCls = match($state) {
                    'done' => 'border-emerald-200 bg-emerald-50/50 text-emerald-900',
                    'active' => 'border-blue-600 bg-blue-50/70 text-blue-950',
                    'rejected' => 'border-red-300 bg-red-50/60 text-red-900',
                    default => 'border-slate-200 bg-slate-50/60 text-slate-500',
                };

                $dotCls = match($state) {
                    'done' => 'bg-emerald-600 text-white',
                    'active' => 'bg-blue-700 text-white',
                    'rejected' => 'bg-red-600 text-white',
                    default => 'bg-slate-200 text-slate-600',
                };
            @endphp
            <li class="rounded-lg border px-3 py-3 {{ $boxCls }}">
                <div class="flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full text-xs font-semibold flex items-center justify-center shrink-0 {{ $dotCls }}">
                        @if($state === 'done')
                            <x-icon name="check" class="w-3.5 h-3.5" />
                        @elseif($state === 'rejected')
                            <x-icon name="x" class="w-3.5 h-3.5" />
                        @else
                            {{ $n }}
                        @endif
                    </span>
                    <span class="text-xs font-medium leading-snug">{{ $step['label'] }}</span>
                </div>
            </li>
        @endforeach
    </ol>
</div>
