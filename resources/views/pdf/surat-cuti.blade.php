<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $isDraf ? 'Draf Surat Cuti Digital' : 'Surat Cuti Resmi (TTE)' }} - {{ $arsip->nomor_surat }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; line-height: 1.55; margin: 22px 34px; position: relative; }
        .watermark { position: fixed; top: 38%; left: 16%; font-size: 56px; color: rgba(185, 28, 28, 0.14); transform: rotate(-28deg); font-weight: bold; z-index: -1; }
        .kop { text-align: center; border-bottom: 3px double #0f172a; padding-bottom: 10px; margin-bottom: 18px; }
        .kop h1 { font-size: 12px; margin: 0; text-transform: uppercase; font-weight: normal; }
        .kop h2 { font-size: 14px; margin: 2px 0; text-transform: uppercase; }
        .kop p { font-size: 9px; margin: 2px 0 0; color: #475569; }
        .judul { text-align: center; margin-bottom: 16px; }
        .judul h3 { font-size: 13px; margin: 0; text-transform: uppercase; text-decoration: underline; }
        .judul .nomor { font-size: 11px; margin-top: 4px; font-weight: bold; }
        .status-tag { display: inline-block; margin-top: 6px; padding: 2px 10px; font-size: 9px; font-weight: bold; border-radius: 3px; }
        .tag-draf { background: #fef3c7; color: #92400e; border: 1px solid #d97706; }
        .tag-terbit { background: #ecfdf5; color: #065f46; border: 1px solid #059669; }
        table.info { width: 100%; border-collapse: collapse; margin: 12px 0 14px; }
        table.info td { padding: 4px 6px; vertical-align: top; }
        table.info td.lbl { width: 32%; font-weight: bold; }
        table.persetujuan { width: 100%; border-collapse: collapse; margin: 10px 0 16px; font-size: 10px; }
        table.persetujuan th, table.persetujuan td { border: 1px solid #cbd5e1; padding: 5px 8px; text-align: left; }
        table.persetujuan th { background: #f1f5f9; }
        .tte-box { margin-top: 18px; border: 1px solid #cbd5e1; padding: 12px; background: #f8fafc; }
        .tte-table { width: 100%; border-collapse: collapse; }
        .hash { font-family: DejaVu Sans Mono, monospace; font-size: 8px; color: #475569; word-break: break-all; margin-top: 6px; }
        .tembusan { margin-top: 16px; font-size: 10px; }
        .footer { margin-top: 18px; font-size: 8.5px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 6px; }
    </style>
</head>
<body>
    @if($isDraf)
        <div class="watermark">DRAF SURAT CUTI</div>
    @endif

    @php
        $pengajuan = $arsip->pengajuanCuti;
        $profile = $pengajuan->mahasiswaProfile;
        $mhs = $profile->user;
    @endphp

    <div class="kop">
        <h1>Kementerian Pendidikan Tinggi, Sains, dan Teknologi</h1>
        <h2>Universitas Trunojoyo Madura</h2>
        <p>Biro Administrasi Akademik, Kemahasiswaan, dan Kerja Sama (BAKK) | Jl. Raya Telang PO Box 2 Kamal, Bangkalan</p>
    </div>

    <div class="judul">
        <h3>Surat Keterangan Izin Cuti Kuliah</h3>
        <div class="nomor">Nomor: {{ $arsip->nomor_surat }}</div>
        @if($isDraf)
            <span class="status-tag tag-draf">DRAF - MENUNGGU PENGESAHAN TTE KEPALA BAKK</span>
        @else
            <span class="status-tag tag-terbit">DISAHKAN SECARA ELEKTRONIK (TTE RESMI)</span>
        @endif
    </div>

    <p style="text-align: justify;">
        Berdasarkan validasi otomatis Basis Data SIAKAD Terintegrasi, persetujuan digital pimpinan akademik (DPA, Koordinator Program Studi, dan Dekan), keterangan bebas tanggungan unit (Perpustakaan, Laboratorium, dan Fakultas), serta verifikasi pembayaran Virtual Account SPP Cuti (25%) Host-to-Host Bank Mitra, dengan ini memberikan izin cuti kuliah kepada:
    </p>

    <table class="info">
        <tr><td class="lbl">Nama Mahasiswa</td><td>: <strong>{{ $mhs->name }}</strong></td></tr>
        <tr><td class="lbl">Nomor Induk Mahasiswa (NIM)</td><td>: {{ $profile->nim }}</td></tr>
        <tr><td class="lbl">Program Studi / Fakultas</td><td>: {{ $profile->prodi }} / {{ $profile->fakultas }}</td></tr>
        <tr><td class="lbl">Semester Cuti Kuliah</td><td>: <strong>{{ $pengajuan->semester_target }}</strong> ({{ $pengajuan->jumlah_semester }} semester)</td></tr>
        <tr><td class="lbl">Kode Pengajuan</td><td>: {{ $pengajuan->kode_pengajuan }}</td></tr>
        <tr><td class="lbl">Alasan Pengajuan</td><td>: {{ $pengajuan->alasan_cuti }}</td></tr>
    </table>

    <table class="persetujuan">
        <thead>
            <tr>
                <th>Jabatan Pimpinan Akademik</th>
                <th>Pejabat Penyetuju</th>
                <th>Status</th>
                <th>Waktu Persetujuan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pengajuan->persetujuanAkademiks as $pa)
                <tr>
                    <td>{{ $pa->roleLabel() }}</td>
                    <td>{{ $pa->penyetuju?->name ?? '-' }}</td>
                    <td>{{ ucfirst($pa->status) }}</td>
                    <td>{{ optional($pa->diputuskan_at)->format('d/m/Y H:i') ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="tte-box">
        <table class="tte-table">
            <tr>
                <td style="width: 24%; text-align: center; vertical-align: middle;">
                    @if(!$isDraf && $qrDataUri)
                        <img src="{{ $qrDataUri }}" alt="QR TTE" style="width: 102px; height: 102px;">
                    @else
                        <div style="width: 92px; height: 92px; border: 1px dashed #94a3b8; line-height: 92px; font-size: 9px; color: #64748b; margin: 0 auto;">QR TTE</div>
                    @endif
                </td>
                <td style="width: 76%; padding-left: 12px; vertical-align: middle;">
                    Bangkalan, {{ $isDraf ? 'Menunggu Pengesahan' : optional($arsip->disahkan_at)->format('d F Y') }}<br>
                    <strong>Kepala Biro Administrasi Akademik, Kemahasiswaan dan Kerja Sama (BAKK)</strong>
                    <div style="margin-top: 8px;">
                        <strong>{{ $arsip->pengesah?->name ?? 'Dra. Sri Wahyuni, M.Si.' }}</strong><br>
                        NIP. {{ $arsip->pengesah?->nip_nim ?? '197005141996032001' }}
                    </div>
                    @if(!$isDraf && $arsip->tte_hash)
                        <div class="hash">
                            Ditandatangani secara elektronik (TTE) | SHA-256:<br>{{ $arsip->tte_hash }}
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="tembusan">
        <strong>Tembusan Digital:</strong>
        <ol style="margin: 4px 0 0 18px; padding: 0;">
            <li>Dekan {{ $profile->fakultas }} Universitas Trunojoyo Madura</li>
            <li>Koordinator Program Studi {{ $profile->prodi }}</li>
            <li>Repositori Arsip Digital SIAKAD UTM</li>
        </ol>
    </div>

    <div class="footer">
        Dokumen ini diterbitkan secara elektronik oleh Sistem Layanan Pengajuan Cuti Kuliah dan Aktif Kembali UTM (To-Be). Pindai QR Code untuk verifikasi keabsahan dokumen.
    </div>
</body>
</html>
