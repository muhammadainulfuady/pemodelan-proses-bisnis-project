@extends('layouts.app')
@section('title', 'Pengajuan Jurusan')
@section('body')
<x-shell :menu="[['Pengajuan', route('jurusan')], ['Tanda Tangan', route('jurusan.tanda-tangan.page')]]" section="Pengajuan Jurusan" :identity="$pejabat?->nama_pejabat ?? 'Dosen / Pejabat Jurusan'">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.18em] text-[#0a4d33]">SIAKAD · Jurusan / Prodi (DPA)</p>
        <h2 class="mt-2 text-2xl font-extrabold">Pengajuan cuti mahasiswa</h2>
        <p class="mt-2 text-sm text-gray-500">Tinjau form BSS dan lampiran awal, lalu berikan keputusan persetujuan DPA secara digital.</p>
    </div>

    @if (session('success'))
        <div class="rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    <section class="soft space-y-5 rounded-3xl border border-gray-200 bg-white p-6 sm:p-8">
        <div>
            <h3 class="font-bold">Daftar pengajuan dan riwayat</h3>
            <p class="mt-1 text-sm text-gray-500">Persetujuan DPA berjalan paralel dengan pemeriksaan Unit dan Keuangan.</p>
        </div>

        @forelse ($pengajuan as $item)
            <article class="rounded-2xl border border-gray-200 p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $item->dpa_status === 'menunggu' ? 'bg-amber-50 text-amber-800' : ($item->dpa_status === 'disetujui' ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800') }}">
                                DPA: {{ strtoupper($item->dpa_status) }}
                            </span>
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-[10px] font-bold text-gray-600">{{ str_replace('_', ' ', $item->status) }}</span>
                        </div>
                        <h4 class="mt-4 font-bold">{{ $item->mahasiswa?->nama ?? 'Mahasiswa' }}</h4>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $item->mahasiswa?->nim }} · {{ $item->mahasiswa?->prodi }}
                            @if ($item->semester_cuti)
                                · {{ $item->semester_cuti }} ({{ $item->lama_cuti_semester }} semester)
                            @endif
                        </p>
                        <p class="mt-2 text-xs text-gray-400">{{ $item->created_at?->format('d M Y · H:i') }}</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <button onclick="lihatDetail('{{ route('jurusan.detail', $item) }}')" title="Lihat detail" class="flex h-10 w-10 items-center justify-center rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-50">◉</button>
                        @if ($item->dpa_status === 'menunggu' && in_array($item->status, ['PROSES_PARALEL', 'MENUNGGU_DPA']))
                            <form method="POST" action="{{ route('jurusan.aksi', $item) }}">
                                @csrf
                                <input type="hidden" name="aksi" value="setujui">
                                <button class="rounded-xl bg-[#0a4d33] px-4 py-2.5 text-xs font-semibold text-white">Setujui</button>
                            </form>
                            <button onclick="tolak('{{ route('jurusan.aksi', $item) }}')" class="rounded-xl border border-red-200 px-4 py-2.5 text-xs font-semibold text-red-800">Tolak</button>
                        @endif
                    </div>
                </div>
                <div class="mt-5 border-t border-gray-100 pt-4">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Alasan cuti</p>
                    <p class="mt-2 text-sm leading-6 text-gray-600">{{ $item->alasan }}</p>
                </div>
                @if ($item->catatan_dpa)
                    <p class="mt-3 text-sm text-red-800">Catatan: {{ $item->catatan_dpa }}</p>
                @endif
            </article>
        @empty
            <div class="rounded-2xl bg-gray-50 p-8 text-center text-sm text-gray-500">Belum ada pengajuan mahasiswa.</div>
        @endforelse
    </section>

    <dialog id="detailModal" class="w-[min(92vw,600px)] rounded-3xl p-0 shadow-2xl backdrop:bg-gray-900/50">
        <div id="detailContent" class="p-7"></div>
    </dialog>
    <dialog id="tolakModal" class="w-[min(92vw,450px)] rounded-3xl p-7 shadow-2xl backdrop:bg-gray-900/50">
        <form id="tolakForm" method="POST">
            @csrf
            <input type="hidden" name="aksi" value="tolak">
            <h3 class="font-bold">Tolak pengajuan cuti</h3>
            <p class="mt-1 text-sm text-gray-500">Berikan catatan singkat kepada mahasiswa.</p>
            <textarea name="catatan_dpa" minlength="3" required rows="3" class="mt-5 w-full rounded-xl border border-gray-200 p-3 text-sm" placeholder="Catatan penolakan"></textarea>
            <div class="mt-4 flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('tolakModal').close()" class="rounded-xl border px-4 py-2 text-sm">Batal</button>
                <button class="rounded-xl bg-red-900 px-4 py-2 text-sm font-semibold text-white">Kirim penolakan</button>
            </div>
        </form>
    </dialog>
</x-shell>
@endsection

@push('scripts')
<script>
    function tolak(url) {
        document.getElementById('tolakForm').action = url;
        document.getElementById('tolakModal').showModal();
    }

    async function lihatDetail(url) {
        const response = await fetch(url);
        const data = await response.json();
        const mahasiswa = data.mahasiswa;
        const fields = [
            ['Nama', mahasiswa.nama], ['NIM', mahasiswa.nim],
            ['Program studi', mahasiswa.prodi], ['Fakultas', mahasiswa.fakultas],
            ['Semester', mahasiswa.semester], ['Total SKS', mahasiswa.total_sks],
            ['Periode cuti', data.semester_cuti || '—'], ['Lama cuti', (data.lama_cuti_semester || 1) + ' semester'],
        ];
        const berkasHtml = (data.berkas || []).map(b => `<a href="/bakk/berkas/${b.id}/preview" target="_blank" class="rounded-lg bg-gray-50 px-3 py-2 text-xs font-semibold text-[#0a4d33] hover:bg-gray-100">${b.jenis_berkas} ↗</a>`).join('');
        document.getElementById('detailContent').innerHTML = `
            <div class="flex justify-between"><h3 class="font-bold">Detail pengajuan (Form BSS)</h3><button onclick="document.getElementById('detailModal').close()">✕</button></div>
            <div class="mt-5 grid grid-cols-2 gap-4">${fields.map(([label, value]) => `<div class="rounded-xl bg-gray-50 p-3"><p class="text-[10px] text-gray-400">${label}</p><p class="mt-1 text-sm font-semibold">${value ?? '—'}</p></div>`).join('')}</div>
            <div class="mt-4 rounded-xl border border-gray-100 p-4"><p class="text-xs font-semibold text-gray-500">Alasan cuti</p><p class="mt-2 text-sm leading-6">${data.alasan}</p></div>
            <div class="mt-4"><p class="text-xs font-semibold text-gray-500">Lampiran berkas awal</p><div class="mt-2 flex flex-wrap gap-2">${berkasHtml || '<span class="text-xs text-gray-400">Belum ada lampiran.</span>'}</div></div>
            <button onclick="document.getElementById('detailModal').close()" class="mt-5 rounded-xl bg-[#0a4d33] px-5 py-2.5 text-sm text-white">Tutup</button>`;
        document.getElementById('detailModal').showModal();
    }
</script>
@endpush
