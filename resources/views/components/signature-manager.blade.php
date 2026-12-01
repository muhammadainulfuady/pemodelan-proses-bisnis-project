@props([
    'pejabat',
    'saveRoute',
    'uploadRoute',
    'profilRoute' => null,
    'title' => 'Kelola tanda tangan pejabat',
])

@if ($profilRoute && $pejabat)
<section class="soft rounded-3xl border border-gray-200 bg-white p-6 sm:p-8">
    <div>
        <h3 class="font-bold">Identitas Pejabat Penandatangan</h3>
        <p class="mt-1 text-sm text-gray-500">Nama, NIP, dan jabatan akan tercetak pada surat cuti dan surat aktif kuliah PDF.</p>
    </div>

    <form method="POST" action="{{ $profilRoute }}" class="mt-5 grid gap-4 sm:grid-cols-3">
        @csrf
        <label class="text-xs font-semibold text-gray-600">Nama Pejabat
            <input name="nama_pejabat" value="{{ old('nama_pejabat', $pejabat->nama_pejabat) }}" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
        </label>
        <label class="text-xs font-semibold text-gray-600">NIP
            <input name="nip" value="{{ old('nip', $pejabat->nip) }}" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
        </label>
        <label class="text-xs font-semibold text-gray-600">Jabatan
            <input name="jabatan" value="{{ old('jabatan', $pejabat->jabatan) }}" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
        </label>
        <div class="sm:col-span-3">
            <button class="rounded-xl bg-[#0a4d33] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#043622]">Simpan Identitas Pejabat</button>
        </div>
    </form>
</section>
@endif

<section class="soft rounded-3xl border border-gray-200 bg-white p-6 sm:p-8">
    <div>
        <h3 class="font-bold">{{ $title }}</h3>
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
        <form id="signatureForm" method="POST" action="{{ $saveRoute }}" class="space-y-4">
            @csrf
            <input type="hidden" name="ttd_digital" id="signatureData">
            <canvas id="signatureCanvas" class="h-52 w-full touch-none rounded-2xl border border-dashed border-gray-300 bg-white"></canvas>
            <div class="flex flex-wrap gap-3">
                <button type="button" id="clearSignature" class="rounded-xl border border-gray-200 px-4 py-2.5 text-xs font-semibold">Bersihkan</button>
                <button class="rounded-xl bg-[#0a4d33] px-5 py-2.5 text-xs font-semibold text-white">Simpan tanda tangan</button>
            </div>
        </form>

        <form method="POST" enctype="multipart/form-data" action="{{ $uploadRoute }}" class="self-start rounded-2xl border border-gray-100 bg-gray-50 p-5">
            @csrf
            <label class="text-sm font-semibold">Unggah PNG transparan
                <input type="file" name="ttd_file" accept="image/png" required class="mt-4 block w-full text-xs">
            </label>
            <button class="mt-5 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold">Unggah PNG</button>
        </form>
    </div>
</section>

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
