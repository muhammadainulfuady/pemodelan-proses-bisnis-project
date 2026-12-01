@extends('layouts.app')
@section('title', 'Dashboard Mahasiswa')
@section('body')
<x-shell :menu="[['Pengajuan Cuti', '#pengajuan'], ['Notifikasi & Email', '#notifikasi']]" section="Pengajuan Cuti" :identity="$mahasiswa->nama" :header-action="''">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-[#0a4d33]">Dashboard mahasiswa</p>
            <h2 class="mt-2 text-2xl font-extrabold text-gray-900">Halo, {{ $mahasiswa->nama }}</h2>
            <p class="mt-2 text-sm text-gray-500">Ajukan cuti (Form BSS &amp; lampiran), pantau jalur paralel, dan ajukan aktif kuliah.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="button" data-reset-pengajuan onclick="resetPengajuan()" class="rounded-xl border border-red-200 bg-white px-4 py-3 text-xs font-semibold text-red-800 hover:bg-red-50">Reset Pengajuan Simulasi</button>
            <button type="button" onclick="document.getElementById('simModal').showModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-3 text-xs font-semibold text-gray-600 hover:border-[#0a4d33]">⚙ Panel Simulasi Data</button>
        </div>
    </div>

    <section class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <div class="soft rounded-2xl border border-gray-200 bg-white p-6">
            <p class="text-xs text-gray-400">NIM · Email</p>
            <p class="mt-3 font-bold">{{ $mahasiswa->nim }}</p>
            <p class="mt-1 truncate text-xs text-gray-500">{{ $mahasiswa->email }}</p>
        </div>
        <div class="soft rounded-2xl border border-gray-200 bg-white p-6">
            <p class="text-xs text-gray-400">Program studi</p>
            <p class="mt-3 font-bold">{{ $mahasiswa->prodi }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ $mahasiswa->fakultas }}</p>
        </div>
        <div class="soft rounded-2xl border border-gray-200 bg-white p-6">
            <p class="text-xs text-gray-400">Status akademik</p>
            <span class="mt-3 inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $mahasiswa->status_akademik === 'cuti' ? 'bg-amber-50 text-amber-800' : 'bg-green-50 text-green-800' }}">
                {{ strtoupper($mahasiswa->status_akademik) }}
            </span>
        </div>
        <div class="soft rounded-2xl border border-gray-200 bg-white p-6">
            <p class="text-xs text-gray-400">Semester · total SKS · cuti</p>
            <p class="mt-3 font-bold">{{ $mahasiswa->semester }} · {{ $mahasiswa->total_sks }} SKS · {{ $mahasiswa->jumlah_cuti }}/2</p>
        </div>
    </section>

    <section id="pengajuan" class="soft rounded-3xl border border-gray-200 bg-white p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h3 class="text-lg font-bold">Pengajuan Cuti (Form BSS)</h3>
                <p class="mt-1 text-sm text-gray-500">Isi Form BSS &amp; unggah lampiran awal, lalu sistem memvalidasi 5 syarat dan menjalankan 3 jalur paralel.</p>
            </div>
            @if ($mahasiswa->status_akademik === 'aktif' && ! $pengajuanAktif && ! $pengajuanCutiDisetujui)
                <button onclick="document.getElementById('alasanModal').showModal()" class="rounded-xl bg-[#0a4d33] px-5 py-3 text-sm font-semibold text-white hover:bg-[#043622]">+ Ajukan Cuti</button>
            @endif
        </div>

        @if (session('success'))
            <p class="mt-5 rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p class="mt-5 rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</p>
        @endif

        @if ($pengajuanAktif)
            <div class="mt-7 space-y-5 rounded-2xl border border-amber-200 bg-amber-50/60 p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-800">Status pengajuan aktif</p>
                        <p class="mt-1 text-lg font-bold text-gray-900">{{ str_replace('_', ' ', $pengajuanAktif->status) }}</p>
                        <p class="mt-1 text-xs text-gray-600">
                            Diajukan {{ $pengajuanAktif->created_at?->format('d M Y · H:i') }}
                            @if ($pengajuanAktif->semester_cuti)
                                · {{ $pengajuanAktif->semester_cuti }} ({{ $pengajuanAktif->lama_cuti_semester }} semester)
                            @endif
                        </p>
                    </div>
                    @if (in_array($pengajuanAktif->status, ['UPLOAD_BERKAS', 'REVISI_BERKAS']))
                        <button onclick="document.getElementById('uploadModal').showModal()" class="rounded-xl bg-[#0a4d33] px-5 py-3 text-sm font-semibold text-white">
                            {{ $pengajuanAktif->status === 'REVISI_BERKAS' ? 'Lengkapi / Unggah Ulang Berkas' : 'Unggah Berkas' }}
                        </button>
                    @endif
                </div>

                @if ($pengajuanAktif->status === 'PROSES_PARALEL')
                    <div class="grid gap-4 md:grid-cols-3">
                        <div class="rounded-2xl border border-gray-200 bg-white p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Jalur 1 · DPA / Jurusan</p>
                            <p class="mt-2 font-bold {{ $pengajuanAktif->dpa_status === 'disetujui' ? 'text-green-700' : 'text-amber-700' }}">
                                {{ $pengajuanAktif->dpa_status === 'disetujui' ? 'Disetujui DPA' : 'Menunggu Persetujuan DPA' }}
                            </p>
                            <p class="mt-1 text-xs text-gray-500">Diproses oleh Jurusan/Prodi secara digital.</p>
                        </div>

                        <div class="rounded-2xl border border-gray-200 bg-white p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Jalur 2 · Perpus, Lab &amp; Fakultas</p>
                            <p class="mt-2 font-bold {{ $pengajuanAktif->unit_status === 'selesai' ? 'text-green-700' : 'text-red-700' }}">
                                {{ $pengajuanAktif->unit_status === 'selesai' ? 'Tanggungan Selesai' : 'Ada Tunggakan Unit' }}
                            </p>
                            @if ($pengajuanAktif->unit_status !== 'selesai')
                                <ul class="mt-2 space-y-1 text-xs text-red-700">
                                    @foreach ($unitStatus['items'] as $uItem)
                                        @if (! $uItem['ok'])
                                            <li>• {{ $uItem['label'] }}</li>
                                        @endif
                                    @endforeach
                                </ul>
                                <p class="mt-2 text-[11px] text-gray-500">Lunasi denda/pinjaman di Unit (<a href="/unit" target="_blank" class="underline">Dashboard Unit</a>), lalu klik cek ulang:</p>
                                <form method="POST" action="{{ route('mahasiswa.tarik-unit', $pengajuanAktif) }}" class="mt-3">
                                    @csrf
                                    <button class="w-full rounded-xl border border-[#0a4d33] px-3 py-2 text-xs font-semibold text-[#0a4d33] hover:bg-[#eef4ef]">Cek Ulang Status Unit</button>
                                </form>
                            @else
                                <p class="mt-1 text-xs text-gray-500">Data Perpus, Lab &amp; Fakultas bersih.</p>
                            @endif
                        </div>

                        <div class="rounded-2xl border border-gray-200 bg-white p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Jalur 3 · Keuangan (SPP)</p>
                            <p class="mt-2 font-bold {{ $pengajuanAktif->keuangan_status === 'lunas' ? 'text-green-700' : 'text-amber-700' }}">
                                @if ($pengajuanAktif->keuangan_status === 'menunggu_tagihan')
                                    Menunggu Tagihan Keuangan
                                @elseif ($pengajuanAktif->keuangan_status === 'menunggu_bayar')
                                    Tagihan: Rp {{ number_format($pengajuanAktif->nominal_tagihan_spp, 0, ',', '.') }}
                                @elseif ($pengajuanAktif->keuangan_status === 'perlu_bayar_ulang')
                                    Belum Lunas · Bayar Ulang (Rp {{ number_format($pengajuanAktif->nominal_tagihan_spp, 0, ',', '.') }})
                                @elseif ($pengajuanAktif->keuangan_status === 'lunas')
                                    Lunas Terverifikasi
                                @endif
                            </p>
                            @if ($pengajuanAktif->catatan_keuangan)
                                <p class="mt-1 text-xs text-gray-500">{{ $pengajuanAktif->catatan_keuangan }}</p>
                            @endif
                            @if ($pengajuanAktif->keuangan_status === 'menunggu_tagihan')
                                <p class="mt-2 text-[11px] text-gray-500">Menunggu Petugas Keuangan (<a href="/keuangan" target="_blank" class="underline">Dashboard Keuangan</a>) menerbitkan tagihan perubahan SPP.</p>
                            @elseif (in_array($pengajuanAktif->keuangan_status, ['menunggu_bayar', 'perlu_bayar_ulang']))
                                <form method="POST" enctype="multipart/form-data" action="{{ route('mahasiswa.bayar-spp', $pengajuanAktif) }}" class="mt-3 space-y-2">
                                    @csrf
                                    <input type="file" name="bukti_bayar" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-[11px] text-gray-500">
                                    <button class="w-full rounded-xl bg-[#0a4d33] px-3 py-2 text-xs font-semibold text-white">Bayar Tagihan SPP</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($pengajuanAktif->berkas->isNotEmpty())
                    <div class="rounded-xl bg-white p-4">
                        @if ($pengajuanAktif->status === 'REVISI_BERKAS')
                            <p class="text-xs font-bold text-amber-800">Notifikasi Kekurangan Berkas (Satu Pintu)</p>
                            <p class="mt-1 text-sm text-gray-700">{{ $pengajuanAktif->catatan_bakk }}</p>
                        @else
                            <p class="text-xs font-bold text-gray-700">Status Verifikasi Berkas Digital</p>
                            @if ($pengajuanAktif->berkas->contains('status_verifikasi', 'perlu_revisi'))
                                <p class="mt-1 text-xs text-amber-800">Petugas BAKK menandai berkas yang perlu direvisi. Menunggu pengiriman catatan revisi satu pintu dari BAKK agar tombol unggah ulang terbuka.</p>
                            @endif
                        @endif
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($pengajuanAktif->berkas as $file)
                                <span class="rounded-full px-3 py-1 text-[11px] font-semibold {{ $file->status_verifikasi === 'valid' ? 'bg-green-100 text-green-800' : ($file->status_verifikasi === 'perlu_revisi' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-700') }}">
                                    {{ $file->jenis_berkas }}: {{ strtoupper(str_replace('_', ' ', $file->status_verifikasi)) }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        @if ($mahasiswa->status_akademik === 'cuti' && ! $pengajuanAktif)
            @php($timerBerjalan = $pengajuanCutiDisetujui?->cuti_berakhir_at && $pengajuanCutiDisetujui->cuti_berakhir_at->isFuture())
            <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="font-semibold">Anda sedang menjalani cuti kuliah.</p>
                        @if ($timerBerjalan)
                            <p class="mt-1 text-sm text-amber-900">
                                Timer masa cuti berjalan hingga <strong>{{ $pengajuanCutiDisetujui->cuti_berakhir_at->format('d M Y') }}</strong>. Setelah masa cuti selesai, ajukan aktif kuliah kembali.
                            </p>
                        @else
                            <p class="mt-1 text-sm text-gray-600">Masa cuti selesai. Ajukan aktif kuliah kembali setelah mengisi KRS.</p>
                        @endif
                        @if ($pengajuanCutiDisetujui?->catatan_aktif)
                            <p class="mt-2 rounded-xl bg-white p-3 text-xs font-semibold text-red-800">{{ $pengajuanCutiDisetujui->catatan_aktif }}</p>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($timerBerjalan)
                            <form method="POST" action="{{ route('mahasiswa.selesai-timer', $pengajuanCutiDisetujui) }}">
                                @csrf
                                <button class="rounded-xl border border-amber-300 bg-white px-4 py-2.5 text-xs font-semibold text-amber-900 hover:bg-amber-100">Simulasikan Masa Cuti Selesai</button>
                            </form>
                        @else
                            <button onclick="document.getElementById('aktifModal').showModal()" class="rounded-xl bg-[#0a4d33] px-5 py-3 text-sm font-semibold text-white">Ajukan Aktif Kuliah</button>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @foreach ($riwayat->whereIn('status', ['DISETUJUI_CUTI', 'SELESAI_AKTIF']) as $item)
            <div class="mt-5 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-green-200 bg-green-50 p-5">
                <div>
                    <p class="font-semibold text-green-900">{{ $item->status === 'DISETUJUI_CUTI' ? 'Sedang Cuti' : 'Aktif Kuliah' }}</p>
                    <p class="mt-1 text-sm text-gray-600">
                        Nomor surat: {{ $item->status === 'DISETUJUI_CUTI' ? $item->nomor_surat_cuti : $item->nomor_surat_aktif }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($item->nomor_surat_cuti)
                        <a href="{{ route('surat', [$item, 'cuti']) }}" class="rounded-xl border border-[#0a4d33]/30 bg-white px-4 py-2.5 text-xs font-semibold text-[#0a4d33]">↓ Surat Cuti PDF</a>
                    @endif
                    @if ($item->status === 'SELESAI_AKTIF' && $item->nomor_surat_aktif)
                        <a href="{{ route('surat', [$item, 'aktif']) }}" class="rounded-xl bg-[#0a4d33] px-4 py-2.5 text-xs font-semibold text-white">↓ Surat Aktif PDF</a>
                    @endif
                </div>
            </div>
        @endforeach
    </section>

    <section id="notifikasi" class="soft rounded-3xl border border-gray-200 bg-white p-6 sm:p-8">
        <div class="mb-4">
            <h3 class="font-bold">Notifikasi Portal &amp; Pengiriman Email</h3>
            <p class="mt-1 text-sm text-gray-500">Rekaman notifikasi sistem SIAKAD dan pengiriman PDF surat ke portal &amp; email mahasiswa.</p>
        </div>
        <div class="space-y-3">
            @forelse ($notifikasi as $notif)
                <div class="rounded-2xl border border-gray-100 bg-gray-50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-bold text-gray-900">{{ $notif->judul }}</p>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $notif->channel === 'portal_email' ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                                {{ $notif->channel === 'portal_email' ? 'PORTAL + EMAIL' : 'PORTAL' }}
                            </span>
                            <span class="text-[11px] text-gray-400">{{ $notif->created_at?->format('d M Y · H:i') }}</span>
                        </div>
                    </div>
                    <p class="mt-1 text-xs leading-5 text-gray-600">{{ $notif->pesan }}</p>
                </div>
            @empty
                <p class="text-sm text-gray-500">Belum ada notifikasi.</p>
            @endforelse
        </div>
    </section>

    <section class="soft rounded-3xl border border-gray-200 bg-white p-6 sm:p-8">
        <div class="mb-5">
            <h3 class="font-bold">Riwayat pengajuan</h3>
            <p class="mt-1 text-sm text-gray-500">Status seluruh pengajuan cuti Anda.</p>
        </div>
        @forelse ($riwayat as $item)
            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-gray-100 py-4">
                <div>
                    <p class="text-sm font-semibold">{{ str_replace('_', ' ', $item->status) }}</p>
                    <p class="mt-1 text-xs text-gray-400">
                        {{ $item->created_at?->format('d M Y · H:i') }}
                        @if ($item->semester_cuti)
                            · {{ $item->semester_cuti }} ({{ $item->lama_cuti_semester }} sem)
                        @endif
                        · {{ $item->alasan }}
                    </p>
                </div>
                @if ($item->status === 'DITOLAK_DPA')
                    <span class="text-sm text-red-800">{{ $item->catatan_dpa ?: 'Pengajuan ditolak.' }}</span>
                @endif
            </div>
        @empty
            <p class="border-t border-gray-100 py-6 text-sm text-gray-500">Belum ada pengajuan cuti.</p>
        @endforelse
    </section>

    <dialog id="alasanModal" class="w-[min(94vw,580px)] rounded-3xl p-0 shadow-2xl backdrop:bg-gray-900/40">
        <form id="pengajuanAwalForm" class="p-7">
            <div class="flex justify-between">
                <div>
                    <h3 class="text-lg font-bold">Form BSS &amp; Lampiran Awal</h3>
                    <p class="mt-1 text-sm text-gray-500">Isi form BSS dan unggah 3 berkas persyaratan sebelum validasi kelayakan.</p>
                </div>
                <button type="button" onclick="document.getElementById('alasanModal').close()" class="text-gray-400">✕</button>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <label class="text-xs font-semibold text-gray-600">Periode Semester Cuti
                    <input id="semester_cuti" name="semester_cuti" required value="Genap 2026/2027" class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
                </label>
                <label class="text-xs font-semibold text-gray-600">Lama Cuti
                    <select id="lama_cuti_semester" name="lama_cuti_semester" class="mt-1.5 w-full rounded-xl border border-gray-200 p-3 text-sm">
                        <option value="1">1 Semester</option>
                        <option value="2">2 Semester</option>
                    </select>
                </label>
            </div>

            <label class="mt-4 block text-xs font-semibold text-gray-600">Alasan Pengajuan Cuti (minimal 15 karakter)
                <textarea id="alasan" name="alasan" required minlength="15" maxlength="3000" rows="3" class="mt-1.5 w-full rounded-xl border border-gray-200 p-3.5 text-sm outline-none focus:border-[#0a4d33]" placeholder="Tuliskan alasan pengajuan cuti secara jelas..."></textarea>
            </label>

            <div class="mt-4 space-y-2.5">
                <p class="text-xs font-semibold text-gray-600">Unggah Lampiran Berkas Dokumen (PDF/JPG/PNG · maks 10 MB)</p>
                @foreach (['Surat Pernyataan Orang Tua', 'Scan KTM', 'KHS / Transkrip'] as $i => $label)
                    <label class="block rounded-xl border border-gray-200 p-3 text-xs font-medium">{{ $label }}
                        <input type="file" name="berkas[{{ $i }}]" accept=".pdf,.png,.jpg,.jpeg" class="mt-2 block w-full text-xs" required>
                    </label>
                @endforeach
            </div>

            <button type="submit" class="mt-5 w-full rounded-xl bg-[#0a4d33] p-3.5 text-sm font-semibold text-white">Periksa 5 Syarat &amp; Ajukan</button>
        </form>
    </dialog>

    <dialog id="stepModal" class="w-[min(96vw,760px)] rounded-3xl p-0 shadow-2xl backdrop:bg-gray-900/50">
        <div class="p-7 sm:p-9">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-[#0a4d33]" id="stepCaption">Tahap 1</p>
                    <h3 class="mt-2 text-xl font-bold" id="stepTitle">Validasi otomatis 5 syarat kelayakan</h3>
                </div>
                <button onclick="document.getElementById('stepModal').close()" class="text-gray-400">✕</button>
            </div>
            <div id="stepTrack" class="mt-8 grid grid-cols-5"></div>
            <p id="stepMessage" class="mt-6 min-h-12 text-center text-sm leading-6 text-gray-600">Memeriksa persyaratan satu per satu…</p>
            <button id="stepClose" onclick="document.getElementById('stepModal').close()" class="mt-5 hidden w-full rounded-xl bg-[#0a4d33] p-3 text-sm font-semibold text-white">Tutup</button>
        </div>
    </dialog>

    <dialog id="uploadModal" class="w-[min(92vw,560px)] rounded-3xl p-0 shadow-2xl backdrop:bg-gray-900/40">
        <form id="uploadForm" class="p-7">
            <div class="flex justify-between">
                <div>
                    <h3 class="font-bold">Lengkapi berkas pengajuan cuti</h3>
                    <p class="mt-1 text-sm text-gray-500">Unggah berkas yang perlu direvisi/dilengkapi (PDF, PNG atau JPG · maks 10 MB).</p>
                </div>
                <button type="button" onclick="document.getElementById('uploadModal').close()">✕</button>
            </div>
            <div class="mt-5 space-y-4">
                @foreach (['Surat Pernyataan Orang Tua', 'Scan KTM', 'KHS/Transkrip'] as $i => $label)
                    @php($existing = $pengajuanAktif?->berkas->firstWhere('jenis_berkas', $label))
                    @php($wajib = ! $existing || $existing->status_verifikasi === 'perlu_revisi')
                    <label class="block rounded-xl border {{ $wajib ? 'border-amber-300 bg-amber-50/40' : 'border-gray-200' }} p-4 text-sm font-medium">
                        <span>{{ $label }}</span>
                        @if ($existing)
                            <span class="ml-2 text-xs text-gray-500">(Saat ini: {{ str_replace('_', ' ', $existing->status_verifikasi) }})</span>
                        @endif
                        <input type="file" name="berkas[{{ $i }}]" accept=".pdf,.png,.jpg,.jpeg" class="mt-3 block w-full text-xs" @if($wajib) required @endif>
                    </label>
                @endforeach
            </div>
            <button class="mt-5 w-full rounded-xl bg-[#0a4d33] p-3.5 text-sm font-semibold text-white">Kirim Berkas ke BAKK</button>
        </form>
    </dialog>

    <dialog id="aktifModal" class="w-[min(92vw,480px)] rounded-3xl p-0 shadow-2xl backdrop:bg-gray-900/40">
        <form id="aktifForm" class="space-y-4 p-7">
            <div>
                <h3 class="font-bold">Ajukan aktif kuliah</h3>
                <p class="mt-1 text-sm text-gray-500">Konfirmasikan nama dan NIM; sistem memvalidasi otomatis KRS &amp; status.</p>
            </div>
            <input name="nama" required value="{{ $mahasiswa->nama }}" placeholder="Nama lengkap" class="w-full rounded-xl border border-gray-200 p-3.5 text-sm">
            <input name="nim" required value="{{ $mahasiswa->nim }}" placeholder="NIM" class="w-full rounded-xl border border-gray-200 p-3.5 text-sm">
            <button class="w-full rounded-xl bg-[#0a4d33] p-3.5 text-sm font-semibold text-white">Validasi &amp; Ajukan Aktif</button>
        </form>
    </dialog>

    <dialog id="simModal" class="w-[min(94vw,680px)] rounded-3xl p-0 shadow-2xl backdrop:bg-gray-900/40">
        <form method="POST" action="{{ route('mahasiswa.simulasi') }}" class="p-7">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="_method" value="PUT">
            <div class="flex justify-between">
                <div>
                    <h3 class="font-bold">Panel Simulasi Data</h3>
                    <p class="mt-1 text-sm text-gray-500">Perubahan langsung tersimpan di database SIAKAD.</p>
                </div>
                <button type="button" onclick="document.getElementById('simModal').close()">✕</button>
            </div>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <label class="text-xs font-semibold text-gray-600">Nama<input name="nama" value="{{ $mahasiswa->nama }}" required class="mt-2 w-full rounded-xl border border-gray-200 p-3 text-sm"></label>
                <label class="text-xs font-semibold text-gray-600">NIM<input name="nim" value="{{ $mahasiswa->nim }}" required class="mt-2 w-full rounded-xl border border-gray-200 p-3 text-sm"></label>
                <label class="text-xs font-semibold text-gray-600 sm:col-span-2">Email Mahasiswa<input type="email" name="email" value="{{ $mahasiswa->email }}" required class="mt-2 w-full rounded-xl border border-gray-200 p-3 text-sm"></label>
                <label class="text-xs font-semibold text-gray-600">Status akademik
                    <select name="status_akademik" class="mt-2 w-full rounded-xl border border-gray-200 p-3 text-sm">
                        <option value="aktif" @selected($mahasiswa->status_akademik === 'aktif')>Aktif</option>
                        <option value="cuti" @selected($mahasiswa->status_akademik === 'cuti')>Cuti</option>
                    </select>
                </label>
                @foreach ([['total_sks', 'Total SKS', $mahasiswa->total_sks], ['jumlah_cuti', 'Jumlah cuti', $mahasiswa->jumlah_cuti]] as [$field, $label, $val])
                    <label class="text-xs font-semibold text-gray-600">{{ $label }}<input type="number" min="0" name="{{ $field }}" value="{{ $val }}" class="mt-2 w-full rounded-xl border border-gray-200 p-3 text-sm"></label>
                @endforeach
                @foreach ([['is_pelanggaran', 'Pelanggaran akademik', $mahasiswa->is_pelanggaran], ['is_ukt_lunas', 'UKT lunas', $mahasiswa->is_ukt_lunas], ['is_krs_aktif', 'KRS aktif', $mahasiswa->is_krs_aktif]] as [$field, $label, $val])
                    <label class="flex items-center justify-between rounded-xl border border-gray-200 p-3 text-xs font-semibold">{{ $label }}
                        <input type="hidden" name="{{ $field }}" value="0">
                        <input type="checkbox" name="{{ $field }}" value="1" @checked($val) class="h-4 w-4 accent-[#0a4d33]">
                    </label>
                @endforeach
            </div>
            <button class="mt-5 w-full rounded-xl bg-[#0a4d33] p-3.5 text-sm font-semibold text-white">Simpan data simulasi</button>
        </form>
    </dialog>
</x-shell>
@endsection
@push('head')
<style>
    .step-circle{display:flex;width:42px;height:42px;align-items:center;justify-content:center;border:2px solid #d1d5db;border-radius:9999px;background:#fff;color:#9ca3af;transition:background-color .35s,border-color .35s,color .35s,transform .35s}
    .step-circle.completed{border-color:#15803d;background:#15803d;color:#fff;transform:scale(1.04)}
    .step-circle.failed{border-color:#991b1b;background:#fef2f2;color:#991b1b}
    .step-circle.loading{border-color:#b45309;color:#b45309}
    .check-svg{width:22px;height:22px;stroke-dasharray:30;stroke-dashoffset:30;animation:step-check .5s ease forwards}
    @keyframes step-check{to{stroke-dashoffset:0}}
    .step-line{align-self:start;position:relative;height:3px;margin-top:20px;border-radius:999px;background:#e5e7eb;overflow:hidden}
    .step-line.line-done{background:#15803d}
    .step-line.line-active:after{content:'';position:absolute;inset:0;width:38%;border-radius:999px;background:#15803d;animation:line-travel 1.15s ease-in-out infinite}
    @keyframes line-travel{from{transform:translateX(-110%)}to{transform:translateX(280%)}}
</style>
@endpush
@push('scripts')
<script>
async function resetPengajuan() {
    if (!window.confirm('Hapus riwayat pengajuan simulasi dan berkasnya, lalu kembalikan status mahasiswa ke aktif?')) {
        return;
    }

    const button = document.querySelector('[data-reset-pengajuan]');
    if (button) {
        button.disabled = true;
        button.textContent = 'Mereset pengajuan…';
    }

    try {
        const response = await fetch(@json(route('mahasiswa.reset-pengajuan')), {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Reset pengajuan gagal.');
        toast(result.message || 'Pengajuan simulasi berhasil direset.');
        window.setTimeout(() => window.location.reload(), 600);
    } catch (error) {
        toast(error.message || 'Tidak dapat menghubungi server untuk mereset pengajuan.');
        if (button) {
            button.disabled = false;
            button.textContent = 'Reset Pengajuan Simulasi';
        }
    }
}

document.getElementById('pengajuanAwalForm').addEventListener('submit', async event => {
    event.preventDefault();
    const formElement = event.currentTarget;
    const alasan = document.getElementById('alasan').value.trim();
    if (alasan.length < 15) {
        toast('Alasan cuti harus berisi minimal 15 karakter.');
        return;
    }

    const formData = new FormData(formElement);
    document.getElementById('alasanModal').close();
    document.getElementById('stepModal').showModal();

    const closeButton = document.getElementById('stepClose');
    closeButton.classList.add('hidden');
    const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
    const akademik = @json($academicChecks);
    const tahap1 = akademik.map(check => check[0]);
    const track = document.getElementById('stepTrack');

    const render = (labels, done = -1, failed = -1, loading = -1) => {
        track.innerHTML = `<div class="col-span-5 grid" style="grid-template-columns:repeat(${labels.length * 2 - 1},minmax(0,1fr))">${labels.map((label, index) => {
            const state = index === failed ? 'failed' : index <= done ? 'completed' : index === loading ? 'loading' : 'pending';
            const icon = state === 'completed'
                ? '<svg class="check-svg" viewBox="0 0 24 24" fill="none"><path d="m5 12 4 4 10-10" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>'
                : state === 'failed' ? '×' : state === 'loading' ? '<span class="spinner"></span>' : '○';
            const node = `<div class="relative z-10 flex flex-col items-center"><span class="step-circle ${state}">${icon}</span><span class="mt-3 max-w-28 text-center text-[10px] leading-4 text-gray-500">${label}</span></div>`;
            const cell = `<div style="grid-column:${index * 2 + 1}">${node}</div>`;
            return index === labels.length - 1 ? cell : cell + `<div class="step-line ${index < done ? 'line-done' : index === done && loading === index + 1 ? 'line-active' : ''}" style="grid-column:${index * 2 + 2};grid-row:1"></div>`;
        }).join('')}</div>`;
    };

    const message = (text, success = false) => {
        const el = document.getElementById('stepMessage');
        el.textContent = text;
        el.className = `mt-6 min-h-12 text-center text-sm leading-6 ${success ? 'text-green-800' : 'text-gray-600'}`;
    };

    const stop = text => {
        message(text);
        closeButton.classList.remove('hidden');
        closeButton.textContent = 'Tutup';
        closeButton.onclick = () => { document.getElementById('stepModal').close(); toast(text); };
    };

    for (let i = 0; i < tahap1.length; i++) {
        render(tahap1, i - 1, -1, i);
        message(`Memeriksa: ${tahap1[i]}…`);
        await wait(500);
        if (!akademik[i][1]) {
            render(tahap1, i - 1, i);
            try {
                await fetch('{{ route('mahasiswa.cek-cuti') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json'
                    },
                    body: formData
                });
            } catch (e) {}
            return stop(`Notifikasi tidak diperbolehkan cuti: ${tahap1[i]} belum terpenuhi.`);
        }
        render(tahap1, i);
        message(`${tahap1[i]} lolos.`, true);
        await wait(350);
    }

    message('5 syarat kelayakan lolos. Mengirim berkas & memulai jalur paralel (DPA, Unit, Keuangan)…', true);
    try {
        const response = await fetch('{{ route('mahasiswa.cek-cuti') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                'Accept': 'application/json'
            },
            body: formData
        });
        const result = await response.json();
        if (!response.ok || !result.ok) {
            const detail = result.errors ? Object.values(result.errors).flat().join(' ') : result.message;
            return stop(detail || 'Pengajuan gagal diproses.');
        }
        message(result.message, true);
        closeButton.classList.remove('hidden');
        closeButton.textContent = 'Lihat Status Jalur Paralel';
        closeButton.onclick = () => location.reload();
    } catch (error) {
        return stop('Gagal menghubungi server. Silakan coba lagi.');
    }
});

document.getElementById('uploadForm').addEventListener('submit', async event => {
    event.preventDefault();
    const submitButton = event.currentTarget.querySelector('button[type="submit"], button:not([type])');
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = 'Mengirim berkas…';
    }

    try {
        const response = await fetch(@json($pengajuanAktif ? route('mahasiswa.berkas', $pengajuanAktif) : ''), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: new FormData(event.currentTarget)
        });
        const result = await response.json();
        if (!response.ok) {
            const detail = result.errors ? Object.values(result.errors).flat().join(' ') : result.message;
            toast(detail || 'Berkas gagal dikirim. Periksa format dan ukuran file.');
            return;
        }
        document.getElementById('uploadModal').close();
        toast(result.message || 'Berkas berhasil dikirim ke BAKK.');
        setTimeout(() => location.reload(), 700);
    } catch (error) {
        toast('Tidak dapat menghubungi server. Berkas belum berhasil dikirim.');
    } finally {
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = 'Kirim Berkas ke BAKK';
        }
    }
});

document.getElementById('aktifForm').addEventListener('submit', async event => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    await new Promise(resolve => setTimeout(resolve, 450));
    try {
        const response = await fetch('{{ route('mahasiswa.aktif') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: new URLSearchParams(form)
        });
        const result = await response.json();
        if (!response.ok) {
            toast(result.message || 'Pengajuan tidak dapat diproses.');
            setTimeout(() => location.reload(), 1200);
            return;
        }
        toast(result.message);
        setTimeout(() => location.href = result.url, 700);
    } catch (error) {
        toast('Tidak dapat menghubungi server. Silakan coba kembali.');
    }
});
</script>
@endpush
