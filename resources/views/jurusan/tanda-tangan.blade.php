@extends('layouts.app')
@section('title', 'Tanda Tangan Jurusan')
@section('body')
<x-shell :menu="[['Pengajuan', route('jurusan')], ['Tanda Tangan', route('jurusan.tanda-tangan.page')]]" section="Tanda Tangan" :identity="$pejabat?->nama_pejabat ?? 'Dosen / Pejabat Jurusan'">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.18em] text-[#0a4d33]">SIAKAD · Jurusan / Prodi</p>
        <h2 class="mt-2 text-2xl font-extrabold">Tanda tangan digital</h2>
        <p class="mt-2 text-sm text-gray-500">Tanda tangan tersimpan akan digunakan pada surat cuti dan surat aktif kuliah.</p>
    </div>

    @if (session('success'))
        <div class="rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    <section class="soft rounded-3xl border border-gray-200 bg-white p-6 sm:p-8">
        <div>
            <h3 class="font-bold">Kelola tanda tangan pejabat</h3>
            <p class="mt-1 text-sm text-gray-500">Gambar tanda tangan pada canvas atau unggah PNG transparan.</p>
        </div>

        @if ($pejabat?->ttd_digital)
            <div class="mt-6 rounded-2xl border border-gray-100 bg-gray-50 p-5">
                <p class="mb-3 text-xs font-semibold text-gray-500">Pratinjau tanda tangan tersimpan</p>
                <img src="{{ $pejabat->ttd_digital }}" class="max-h-28 max-w-60 object-contain" alt="Tanda tangan {{ $pejabat->nama_pejabat }}">
                <p class="mt-3 text-sm font-semibold">{{ $pejabat->nama_pejabat }}</p>
                <p class="text-xs text-gray-500">{{ $pejabat->jabatan }} · NIP {{ $pejabat->nip }}</p>
            </div>
        @else
            <p class="mt-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">Belum ada tanda tangan digital yang tersimpan.</p>
        @endif

        <div class="mt-6 grid gap-6 lg:grid-cols-[1.5fr_1fr]">
            <form id="signatureForm" method="POST" action="{{ route('jurusan.tanda-tangan') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="ttd_digital" id="signatureData">
                <canvas id="signatureCanvas" class="h-52 w-full touch-none rounded-2xl border border-dashed border-gray-300 bg-white"></canvas>
                <div class="flex flex-wrap gap-3">
                    <button type="button" id="clearSignature" class="rounded-xl border border-gray-200 px-4 py-2.5 text-xs font-semibold">Bersihkan</button>
                    <button class="rounded-xl bg-[#0a4d33] px-5 py-2.5 text-xs font-semibold text-white">Simpan tanda tangan</button>
                </div>
            </form>

            <form method="POST" enctype="multipart/form-data" action="{{ route('jurusan.tanda-tangan.upload') }}" class="self-start rounded-2xl border border-gray-100 bg-gray-50 p-5">
                @csrf
                <label class="text-sm font-semibold">Unggah PNG transparan
                    <input type="file" name="ttd_file" accept="image/png" required class="mt-4 block w-full text-xs">
                </label>
                <button class="mt-5 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold">Unggah PNG</button>
            </form>
        </div>
    </section>
</x-shell>
@endsection

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@5.0.4/dist/signature_pad.umd.min.js"></script>
@endpush
@push('scripts')
    <script>
        const canvas = document.getElementById('signatureCanvas');
        function sizeCanvas() {
            const ratio = Math.max(window.devicePixelRatio || 1, 1);
            const rect = canvas.getBoundingClientRect();
            canvas.width = rect.width * ratio;
            canvas.height = rect.height * ratio;
            canvas.getContext('2d').scale(ratio, ratio);
        }
        sizeCanvas();
        const pad = new SignaturePad(canvas, { minWidth: 1, maxWidth: 2.5, penColor: '#043622' });
        document.getElementById('clearSignature').addEventListener('click', () => pad.clear());
        document.getElementById('signatureForm').addEventListener('submit', event => {
            if (pad.isEmpty()) {
                event.preventDefault();
                toast('Gambarkan tanda tangan sebelum menyimpan.');
                return;
            }
            document.getElementById('signatureData').value = pad.toDataURL('image/png');
        });
    </script>
@endpush