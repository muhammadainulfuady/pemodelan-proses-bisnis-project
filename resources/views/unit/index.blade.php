@extends('layouts.app')
@section('title', 'Dashboard Unit & Fasilitas')
@section('body')
<x-shell :menu="[['Data Mahasiswa', '#data-mahasiswa']]" section="Data Mahasiswa" identity="Petugas Layanan Perpus, Lab & Fakultas">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.18em] text-[#0a4d33]">Layanan unit &amp; fasilitas</p>
        <h2 class="mt-2 text-2xl font-extrabold">Data Mahasiswa &amp; Tunggakan Unit</h2>
        <p class="mt-2 text-sm text-gray-500">Perbarui status tunggakan tiap mahasiswa di database unit; pengajuan cuti paralel otomatis tersinkronkan.</p>
    </div>

    <section id="data-mahasiswa" class="space-y-5">
        @foreach ($mahasiswaList as $mahasiswa)
            @php($tunggakan = $tunggakanMap[$mahasiswa->id])
            <article class="soft rounded-3xl border border-gray-200 bg-white p-6 sm:p-8">
                <div class="flex flex-wrap items-center gap-5 border-b border-gray-100 pb-6">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#eef4ef] text-lg font-bold text-[#0a4d33]">{{ strtoupper(substr($mahasiswa->nama, 0, 1)) }}</span>
                    <div>
                        <p class="text-lg font-bold">{{ $mahasiswa->nama }}</p>
                        <p class="mt-1 text-sm text-gray-500">{{ $mahasiswa->nim }} · {{ $mahasiswa->prodi }}</p>
                    </div>
                    <span class="ml-auto rounded-full bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-800">Live dari SIAKAD</span>
                </div>

                <div class="divide-y divide-gray-100">
                    @foreach ([
                        ['tunggakan_perpus', 'Tunggakan Perpustakaan', 'Perpustakaan'],
                        ['tunggakan_lab', 'Tunggakan Laboratorium', 'Laboratorium'],
                        ['tunggakan_fakultas', 'Tunggakan Fakultas', 'Fakultas'],
                    ] as [$field, $label, $unit])
                        <div class="flex flex-wrap items-center justify-between gap-4 py-5">
                            <div>
                                <p class="font-semibold">{{ $label }}</p>
                                <p class="mt-1 text-sm text-gray-500" id="desc-{{ $mahasiswa->id }}-{{ $field }}">
                                    {{ $tunggakan->$field ? 'Mahasiswa memiliki tunggakan '.$unit : 'Tidak ada tunggakan '.$unit }}
                                </p>
                            </div>
                            <label class="inline-flex cursor-pointer items-center gap-3">
                                <span class="text-xs font-bold {{ $tunggakan->$field ? 'text-red-800' : 'text-gray-500' }}" id="text-{{ $mahasiswa->id }}-{{ $field }}">
                                    {{ $tunggakan->$field ? 'MENUNGGAK' : 'LUNAS' }}
                                </span>
                                <input class="toggle sr-only" type="checkbox" data-mahasiswa="{{ $mahasiswa->id }}" data-field="{{ $field }}" data-unit="{{ $unit }}" @checked($tunggakan->$field)>
                                <span class="relative h-7 w-12 rounded-full bg-gray-200 transition">
                                    <i class="absolute left-1 top-1 h-5 w-5 rounded-full bg-white shadow-sm"></i>
                                </span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </article>
        @endforeach
    </section>

    @if ($pengajuanParalel->isNotEmpty())
        <section class="soft rounded-3xl border border-gray-200 bg-white p-6 sm:p-8">
            <h3 class="font-bold">Pengajuan Cuti Paralel Aktif</h3>
            <p class="mt-1 text-sm text-gray-500">Status jalur Unit diperbarui otomatis saat toggle tunggakan mahasiswa terkait diubah.</p>
            <div class="mt-4 space-y-3">
                @foreach ($pengajuanParalel as $item)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-gray-50 p-4">
                        <div>
                            <p class="text-sm font-semibold">#{{ $item->id }} · {{ $item->mahasiswa?->nama }} ({{ $item->mahasiswa?->nim }}) · {{ $item->semester_cuti ?? 'Periode berjalan' }}</p>
                            <p class="text-xs text-gray-500">{{ $item->alasan }}</p>
                        </div>
                        <span data-unit-badge="{{ $item->mahasiswa_id }}" class="rounded-full px-3 py-1 text-xs font-bold {{ $item->unit_status === 'selesai' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                            Unit: {{ strtoupper(str_replace('_', ' ', $item->unit_status)) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <p class="text-xs leading-5 text-gray-400">Data mahasiswa dibaca langsung dari koneksi `mysql` (db_siakad); status tunggakan tersimpan di koneksi `mysql_unit` (db_unit_fasilitas).</p>
</x-shell>
@endsection
@push('scripts')
<script>
    document.querySelectorAll('.toggle').forEach(input => input.addEventListener('change', async () => {
        const mahasiswaId = Number(input.dataset.mahasiswa);
        const field = input.dataset.field;
        const unit = input.dataset.unit;
        const value = input.checked;
        input.disabled = true;
        try {
            const r = await fetch('{{ route('unit.toggle') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ mahasiswa_id: mahasiswaId, field, value })
            });
            const d = await r.json();
            if (!r.ok) throw Error(d.message);
            const label = document.getElementById('text-' + mahasiswaId + '-' + field);
            if (label) {
                label.textContent = value ? 'MENUNGGAK' : 'LUNAS';
                label.className = 'text-xs font-bold ' + (value ? 'text-red-800' : 'text-gray-500');
            }
            const desc = document.getElementById('desc-' + mahasiswaId + '-' + field);
            if (desc) desc.textContent = value ? 'Mahasiswa memiliki tunggakan ' + unit : 'Tidak ada tunggakan ' + unit;
            document.querySelectorAll(`[data-unit-badge="${mahasiswaId}"]`).forEach(badge => {
                if (d.unit_status) {
                    badge.textContent = 'Unit: ' + d.unit_status.replace('_', ' ').toUpperCase();
                    badge.className = 'rounded-full px-3 py-1 text-xs font-bold ' + (d.unit_status === 'selesai' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800');
                }
            });
            toast(d.message);
        } catch (e) {
            input.checked = !value;
            toast(e.message || 'Status gagal diperbarui.');
        } finally {
            input.disabled = false;
        }
    }));
</script>
@endpush
