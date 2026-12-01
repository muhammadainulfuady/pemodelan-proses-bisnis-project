<!doctype html>
<html lang="id">
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6;">
    <h2 style="color: #043622;">SIAKAD · Layanan Cuti Kuliah</h2>
    <p>Yth. <strong>{{ $pengajuan->mahasiswa?->nama }}</strong> ({{ $pengajuan->mahasiswa?->nim }}),</p>

    @if ($jenis === 'cuti')
        <p>Pengajuan cuti kuliah Anda telah disetujui dan status akademik Anda telah diubah menjadi <strong>CUTI</strong>.</p>
        <p>Nomor Surat Izin Cuti: <strong>{{ $pengajuan->nomor_surat_cuti }}</strong></p>
    @else
        <p>Permohonan aktif kuliah Anda telah diverifikasi dan status akademik Anda telah kembali menjadi <strong>AKTIF</strong>.</p>
        <p>Nomor Surat Aktif Kuliah: <strong>{{ $pengajuan->nomor_surat_aktif }}</strong></p>
    @endif

    <p>Surat resmi bertanda tangan digital (e-Sign Kepala BAKK &amp; Ketua Program Studi/Jurusan) terlampir dalam email ini dan juga tersedia pada Portal SIAKAD.</p>
</body>
</html>
