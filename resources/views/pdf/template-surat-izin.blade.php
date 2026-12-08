<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Template Surat Permohonan BSS / Izin Orang Tua - {{ $profile->nim }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11.5px; color: #0f172a; line-height: 1.6; margin: 24px 38px; }
        .kop { text-align: center; border-bottom: 2.5px solid #0f172a; padding-bottom: 10px; margin-bottom: 18px; }
        .kop h1 { font-size: 12px; margin: 0; text-transform: uppercase; font-weight: normal; letter-spacing: 0.3px; }
        .kop h2 { font-size: 14.5px; margin: 2px 0; text-transform: uppercase; font-weight: bold; }
        .kop p { font-size: 9.5px; margin: 2px 0 0; color: #334155; }
        .judul { text-align: center; margin-bottom: 18px; }
        .judul h3 { font-size: 12.5px; margin: 0; text-transform: uppercase; font-weight: bold; }
        .tujuan { margin-bottom: 14px; line-height: 1.5; }
        table.identitas { width: 100%; border-collapse: collapse; margin: 8px 0 14px; }
        table.identitas td { padding: 3px 4px; vertical-align: top; }
        table.identitas td.lbl { width: 25%; }
        .alasan-list { margin: 6px 0 12px 22px; padding: 0; }
        .alasan-list li { margin-bottom: 4px; list-style: none; }
        table.ttd { width: 100%; border-collapse: collapse; margin-top: 28px; }
        table.ttd td { width: 50%; vertical-align: top; text-align: center; }
        .ttd-space { height: 74px; }
        .lampiran { margin-top: 34px; font-size: 9.5px; color: #334155; line-height: 1.5; border-top: 1px solid #cbd5e1; padding-top: 10px; }
        .lampiran ol { margin: 4px 0 6px 18px; padding: 0; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>Kementerian Pendidikan Tinggi, Sains, dan Teknologi</h1>
        <h2>Universitas Trunojoyo Madura</h2>
        <p>Jl. Raya Telang, PO Box 2 Kamal, Bangkalan - Madura</p>
        <p>Telp. (031) 3011146, Fax. (031) 3011506 | Website: www.trunojoyo.ac.id</p>
    </div>

    <div class="judul">
        <h3>SURAT PERMOHONAN</h3>
        <h3>BERHENTI STUDI SEMENTARA (BSS) / IZIN ORANG TUA</h3>
    </div>

    <div class="tujuan">
        Kepada Yth.<br>
        Kepala BAKK<br>
        Universitas Trunojoyo Madura<br>
        Di Bangkalan
    </div>

    <p style="margin: 10px 0 6px;">Dengan ini saya :</p>

    <table class="identitas">
        <tr>
            <td class="lbl">Nama</td>
            <td>: <strong>{{ $user->name }}</strong></td>
        </tr>
        <tr>
            <td class="lbl">NIM</td>
            <td>: {{ $profile->nim }}</td>
        </tr>
        <tr>
            <td class="lbl">Fakultas</td>
            <td>: {{ $profile->fakultas }}</td>
        </tr>
        <tr>
            <td class="lbl">Program Studi</td>
            <td>: {{ $profile->prodi }}</td>
        </tr>
        <tr>
            <td class="lbl">Alamat Rumah</td>
            <td>: ............................................................................................................</td>
        </tr>
    </table>

    <p style="margin: 10px 0 4px;">Mengajukan permohonan Berhenti Studi Sementara (BSS) / Cuti Kuliah dengan alasan * :</p>
    <ul class="alasan-list">
        <li>a. Sakit dan perlu istirahat / perawatan</li>
        <li>b. Kerja Praktek / Dinas</li>
        <li>c. Keperluan lain yang bersifat pribadi</li>
    </ul>

    <p style="margin: 10px 0;">
        untuk Semester Gasal / Genap Tahun Akademik 20....../20...... *
    </p>

    <p style="margin: 10px 0;">
        Demikian surat permohonan ini kami sampaikan dengan diketahui dan disetujui oleh Orang Tua / Wali, terima kasih.
    </p>

    {{-- Hanya 2 Tanda Tangan: Orang Tua/Wali dan Pemohon (Persetujuan Pimpinan Akademik dilakukan secara digital di SIAKAD) --}}
    <table class="ttd">
        <tr>
            <td>
                <br>
                Menyetujui,<br>
                <strong>Orang Tua / Wali</strong>
                <div class="ttd-space"></div>
                ( .................................................... )
            </td>
            <td>
                Bangkalan, .......................................<br>
                Hormat saya,<br>
                <strong>Pemohon,</strong>
                <div class="ttd-space"></div>
                <strong><u>{{ $user->name }}</u></strong><br>
                NIM. {{ $profile->nim }}
            </td>
        </tr>
    </table>

    <div class="lampiran">
        <strong>Keterangan Kelengkapan Unggah Dokumen Syarat Cuti di Portal SIAKAD UTM (To-Be):</strong>
        <ol>
            <li>Scan PDF Surat Permohonan BSS / Izin Orang Tua ini (telah ditandatangani Orang Tua/Wali &amp; Pemohon)</li>
            <li>Scan / File Kartu Tanda Mahasiswa (KTM)</li>
            <li>File Kartu Hasil Studi (KHS) (Telah menempuh minimal 2 semester aktif)</li>
        </ol>
        <div>* <em>Lingkari/coret salah satu dan lengkapi titik-titik sebelum dipindai menjadi PDF. Persetujuan DPA, Koorprodi, dan Dekan diproses secara digital terpadu melalui Portal SIAKAD UTM.</em></div>
    </div>
</body>
</html>
