@extends('layouts.app')
@section('title', 'Dashboard Petugas BAKK')
@section('body')
<x-shell :menu="[['Pengajuan', route('bakk')], ['Tanda Tangan', route('bakk.tanda-tangan.page')]]" section="Verifikasi BAKK" :identity="$pejabatBakk?->nama_pejabat ?? 'Petugas BAKK — Biro Administrasi Akademik'">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.18em] text-[#0a4d33]">SIAKAD · Layanan administrasi</p>
        <h2 class="mt-2 text-2xl font-extrabold">Verifikasi pengajuan cuti</h2>
        <p class="mt-2 text-sm text-gray-500">Periksa kelengkapan 3 berkas digital sebelum menyetujui cuti dan mengirim surat PDF bertanda tangan digital.</p>
    </div>

    @if (session('success'))
        <div class="rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    <section id="pengajuan" class="soft space-y-5 rounded-3xl border border-gray-200 bg-white p-6 sm:p-8">
        <div>
            <h3 class="font-bold">Daftar pengajuan</h3>
            <p class="mt-1 text-sm text-gray-500">Pengajuan siap diverifikasi BAKK setelah DPA, Unit, dan Keuangan terpenuhi.</p>
        </div>

        @forelse ($pengajuan as $item)
            <article class="rounded-2xl border border-gray-200 p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $item->status === 'MENUNGGU_BAKK' ? 'bg-amber-50 text-amber-800' : 'bg-gray-100 text-gray-700' }}">
                                {{ str_replace('_', ' ', $item->status) }}
                            </span>
                            <span class="rounded-full bg-gray-50 px-2.5 py-1 text-[10px] font-semibold text-gray-500">DPA: {{ $item->dpa_status }}</span>
                            <span class="rounded-full bg-gray-50 px-2.5 py-1 text-[10px] font-semibold text-gray-500">Unit: {{ $item->unit_status }}</span>
                            <span class="rounded-full bg-gray-50 px-2.5 py-1 text-[10px] font-semibold text-gray-500">SPP: {{ $item->keuangan_status }}</span>
                        </div>
                        <h4 class="mt-4 font-bold">{{ $item->mahasiswa?->nama }}</h4>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $item->mahasiswa?->nim }} · {{ $item->mahasiswa?->prodi }}
                            @if ($item->semester_cuti)
                                · {{ $item->semester_cuti }} ({{ $item->lama_cuti_semester }} semester)
                            @endif
                        </p>
                        <p class="mt-2 text-sm text-gray-600">{{ $item->alasan }}</p>
                    </div>

                    @if ($item->status === 'MENUNGGU_BAKK')
                        @php($adaRevisi = $item->berkas->contains('status_verifikasi', 'perlu_revisi'))
                        <div class="flex flex-col items-end gap-2">
                            <div class="flex flex-wrap gap-3">
                                <form method="POST" action="{{ route('bakk.aksi', $item) }}">
                                    @csrf
                                    <input type="hidden" name="aksi" value="setujui">
                                    <button @disabled($adaRevisi) class="rounded-xl px-4 py-2.5 text-xs font-semibold text-white {{ $adaRevisi ? 'cursor-not-allowed bg-gray-300' : 'bg-[#0a4d33]' }}">Setujui &amp; Terbitkan Surat</button>
                                </form>
                                <button onclick="revisi('{{ route('bakk.aksi', $item) }}')" class="rounded-xl px-4 py-2.5 text-xs font-semibold {{ $adaRevisi ? 'bg-amber-600 text-white shadow-sm hover:bg-amber-700' : 'border border-amber-200 text-amber-800' }}">Minta Lengkapi Berkas</button>
                            </div>
                            @if ($adaRevisi)
                                <p class="text-[11px] font-medium text-amber-800">Ada berkas bertanda PERLU REVISI. Klik <strong>Minta Lengkapi Berkas</strong> untuk mengirim notifikasi &amp; membuka form upload ulang mahasiswa.</p>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="mt-5 grid gap-4 border-t border-gray-100 pt-5 sm:grid-cols-3">
                    @forelse ($item->berkas as $file)
                        <div class="rounded-xl bg-gray-50 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-semibold">{{ $file->jenis_berkas }}</p>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $file->status_verifikasi === 'valid' ? 'bg-green-100 text-green-800' : ($file->status_verifikasi === 'perlu_revisi' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ strtoupper(str_replace('_', ' ', $file->status_verifikasi)) }}
                                </span>
                            </div>
                            @php($url = route('bakk.berkas.preview', $file))
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="mt-2 inline-block text-xs font-semibold text-[#0a4d33]">Buka / pratinjau ↗</a>
                            @if (in_array(strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png']))
                                <a href="{{ $url }}" target="_blank" rel="noopener">
                                    <img src="{{ $url }}" alt="{{ $file->jenis_berkas }}" class="mt-3 h-36 w-full rounded-lg object-cover">
                                </a>
                            @elseif (strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION)) === 'pdf')
                                <p class="mt-3 rounded-lg bg-white p-4 text-center text-xs text-gray-500">Dokumen PDF · klik untuk membuka pratinjau</p>
                            @endif

                            @if ($item->status === 'MENUNGGU_BAKK')
                                <div class="mt-3 flex gap-2">
                                    <form method="POST" action="{{ route('bakk.berkas.verifikasi', $file) }}" class="flex-1">
                                        @csrf
                                        <input type="hidden" name="status_verifikasi" value="valid">
                                        <button class="w-full rounded-lg border border-green-200 bg-white py-1.5 text-[11px] font-semibold text-green-800 hover:bg-green-50">✓ Valid</button>
                                    </form>
                                    <form method="POST" action="{{ route('bakk.berkas.verifikasi', $file) }}" class="flex-1">
                                        @csrf
                                        <input type="hidden" name="status_verifikasi" value="perlu_revisi">
                                        <button class="w-full rounded-lg border border-red-200 bg-white py-1.5 text-[11px] font-semibold text-red-800 hover:bg-red-50">! Perlu Revisi</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-xl bg-gray-50 p-4 text-xs text-gray-400">Belum ada berkas.</div>
                    @endforelse
                </div>
            </article>
        @empty
            <div class="rounded-xl bg-gray-50 p-8 text-center text-sm text-gray-500">Belum ada pengajuan cuti.</div>
        @endforelse
    </section>

    <dialog id="revisiModal" class="w-[min(92vw,480px)] rounded-3xl p-7 shadow-2xl backdrop:bg-gray-900/50">
        <form id="revisiForm" method="POST">
            @csrf
            <input type="hidden" name="aksi" value="revisi">
            <h3 class="font-bold">Notifikasi kekurangan berkas (satu pintu)</h3>
            <p class="mt-1 text-sm text-gray-500">Tuliskan catatan agar mahasiswa tahu berkas yang perlu dilengkapi atau diperbaiki.</p>
            <textarea name="catatan_bakk" minlength="3" maxlength="1000" required rows="4" class="mt-5 w-full rounded-xl border border-gray-200 p-3 text-sm" placeholder="Contoh: Scan KTM kurang jelas, mohon unggah ulang."></textarea>
            <div class="mt-4 flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('revisiModal').close()" class="rounded-xl border px-4 py-2 text-sm">Batal</button>
                <button class="rounded-xl bg-amber-700 px-4 py-2 text-sm font-semibold text-white">Kirim notifikasi revisi</button>
            </div>
        </form>
    </dialog>
</x-shell>
@endsection
@push('scripts')
<script>
    function revisi(url) {
        document.getElementById('revisiForm').action = url;
        document.getElementById('revisiModal').showModal();
    }

    document.querySelectorAll('form[method="POST"]').forEach(form => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"], button:not([type])');
            if (btn) {
                btn.disabled = true;
                btn.classList.add('opacity-60');
            }
        });
    });
</script>
@endpush
