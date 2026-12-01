<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 2cm 2.3cm; }
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 12px; line-height: 1.65; }
        .kop { border-bottom: 3px double #043622; padding-bottom: 12px; text-align: center; }
        .kop h1 { font-size: 18px; color: #043622; margin: 0; }
        .kop p { font-size: 10px; margin: 3px 0; }
        .nomor { text-align: center; margin: 22px 0 18px; }
        .judul { font-size: 15px; font-weight: bold; text-decoration: underline; }
        .isi { text-align: justify; margin-top: 18px; }
        .data { margin: 14px 0 14px 32px; }
        .data td { padding: 3px 12px 3px 0; vertical-align: top; }
        .penutup { margin-top: 18px; }
        .ttd-table { width: 100%; margin-top: 32px; border-collapse: collapse; }
        .ttd-table td { width: 50%; text-align: center; vertical-align: top; padding: 0 12px; }
        .ttd-img { height: 70px; max-width: 165px; object-fit: contain; margin: 4px auto; }
        .ttd-empty { height: 70px; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>UNIVERSITAS NUSANTARA</h1>
        <p>FAKULTAS {{ strtoupper($pengajuan->mahasiswa->fakultas ?? 'ILMU PENDIDIKAN') }}</p>
        <p>PROGRAM STUDI {{ strtoupper($pengajuan->mahasiswa->prodi ?? '') }}</p>
        <p>Jl. Pendidikan No. 1 · Indonesia · Telp. (021) 555-0000</p>
    </div>

    <div class="nomor">
        <div class="judul">SURAT IZIN {{ $jenis === 'cuti' ? 'CUTI KULIAH' : 'AKTIF KULIAH' }}</div>
        <div>Nomor: {{ $jenis === 'cuti' ? $pengajuan->nomor_surat_cuti : $pengajuan->nomor_surat_aktif }}</div>
    </div>

    <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>

    <table class="data">
        <tr><td>Nama</td><td>:</td><td>{{ $pengajuan->mahasiswa->nama }}</td></tr>
        <tr><td>NIM</td><td>:</td><td>{{ $pengajuan->mahasiswa->nim }}</td></tr>
        <tr><td>Program Studi</td><td>:</td><td>{{ $pengajuan->mahasiswa->prodi }}</td></tr>
        <tr><td>Fakultas</td><td>:</td><td>{{ $pengajuan->mahasiswa->fakultas }}</td></tr>
        <tr><td>Semester</td><td>:</td><td>{{ $pengajuan->mahasiswa->semester }}</td></tr>
        @if ($jenis === 'cuti' && $pengajuan->semester_cuti)
            <tr><td>Periode Cuti</td><td>:</td><td>{{ $pengajuan->semester_cuti }} ({{ $pengajuan->lama_cuti_semester }} semester)</td></tr>
        @endif
    </table>

    <p class="isi">
        @if ($jenis === 'cuti')
            Berdasarkan pengajuan yang bersangkutan, persetujuan DPA/Jurusan, pelunasan tanggungan unit dan SPP, serta hasil verifikasi berkas digital oleh BAKK, mahasiswa tersebut diberikan izin <strong>cuti kuliah</strong>. Mahasiswa wajib memenuhi ketentuan akademik dan mengajukan aktivasi kembali setelah masa cuti berakhir sesuai peraturan universitas.
        @else
            Berdasarkan permohonan mahasiswa dan validasi pemenuhan persyaratan akademik (KRS aktif dan status cuti), mahasiswa tersebut dinyatakan dapat <strong>aktif kembali mengikuti kegiatan perkuliahan</strong> dan administrasi akademik pada periode berjalan.
        @endif
    </p>

    <p class="penutup">Demikian surat resmi bertanda tangan digital ini diterbitkan untuk dipergunakan sebagaimana mestinya.</p>

    <table class="ttd-table">
        <tr>
            <td>
                <p>Mengetahui,<br>{{ $pejabatBakk->jabatan ?? 'Kepala BAKK' }}</p>
                @if ($pejabatBakk?->ttd_digital)
                    <img src="{{ $pejabatBakk->ttd_digital }}" class="ttd-img" alt="TTD Kepala BAKK">
                @else
                    <div class="ttd-empty"></div>
                @endif
                <p><strong><u>{{ $pejabatBakk->nama_pejabat ?? 'Kepala BAKK' }}</u></strong><br>NIP. {{ $pejabatBakk->nip ?? '-' }}</p>
            </td>
            <td>
                <p>Indonesia, {{ now()->translatedFormat('d F Y') }}<br>{{ $pejabat->jabatan ?? 'Ketua Program Studi' }}</p>
                @if ($pejabat?->ttd_digital)
                    <img src="{{ $pejabat->ttd_digital }}" class="ttd-img" alt="TTD Jurusan">
                @else
                    <div class="ttd-empty"></div>
                @endif
                <p><strong><u>{{ $pejabat->nama_pejabat ?? 'Ketua Program Studi' }}</u></strong><br>NIP. {{ $pejabat->nip ?? '-' }}</p>
            </td>
        </tr>
    </table>
</body>
</html>
