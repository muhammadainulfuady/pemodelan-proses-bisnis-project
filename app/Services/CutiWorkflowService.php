<?php

namespace App\Services;

use App\Mail\SuratAkademikMail;
use App\Models\Mahasiswa;
use App\Models\NotifikasiPortal;
use App\Models\PengajuanCuti;
use App\Models\PengaturanBakk;
use App\Models\PengaturanJurusan;
use App\Models\TunggakanUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\File;

class CutiWorkflowService
{
    public const REQUIRED_BERKAS = [
        'Surat Pernyataan Orang Tua',
        'Scan KTM',
        'KHS/Transkrip',
    ];

    public function kirimNotifikasi(
        Mahasiswa $mahasiswa,
        ?PengajuanCuti $pengajuan,
        string $judul,
        string $pesan,
        string $tipe = 'info',
        string $channel = 'portal',
        ?string $lampiranJenis = null,
    ): NotifikasiPortal {
        return NotifikasiPortal::create([
            'mahasiswa_id' => $mahasiswa->id,
            'pengajuan_cuti_id' => $pengajuan?->id,
            'judul' => $judul,
            'pesan' => $pesan,
            'tipe' => $tipe,
            'channel' => $channel,
            'email_tujuan' => $channel === 'portal_email' ? $mahasiswa->email : null,
            'lampiran_jenis' => $lampiranJenis,
            'is_read' => false,
        ]);
    }

    /**
     * Tarik status tunggakan Perpus, Lab, dan Fakultas dari database Unit.
     *
     * @return array{ok:bool,status:string,unit_error:bool,items:array<int,array{label:string,ok:bool,message:string}>}
     */
    public function tarikStatusUnit(Mahasiswa $mahasiswa): array
    {
        try {
            $unit = TunggakanUnit::where('mahasiswa_id', $mahasiswa->id)->first();
        } catch (\Throwable $exception) {
            report($exception);

            return [
                'ok' => false,
                'status' => 'ada_tunggakan',
                'unit_error' => true,
                'items' => [],
            ];
        }

        $items = [
            [
                'label' => 'Tunggakan Perpustakaan',
                'ok' => ! (bool) ($unit?->tunggakan_perpus),
                'message' => 'Terdapat tunggakan Perpustakaan (denda/pinjaman).',
            ],
            [
                'label' => 'Tunggakan Laboratorium',
                'ok' => ! (bool) ($unit?->tunggakan_lab),
                'message' => 'Terdapat tunggakan Laboratorium.',
            ],
            [
                'label' => 'Tunggakan Fakultas',
                'ok' => ! (bool) ($unit?->tunggakan_fakultas),
                'message' => 'Terdapat tunggakan Fakultas.',
            ],
        ];

        $adaTunggakan = collect($items)->contains(fn (array $item): bool => ! $item['ok']);

        return [
            'ok' => ! $adaTunggakan,
            'status' => $adaTunggakan ? 'ada_tunggakan' : 'selesai',
            'unit_error' => false,
            'items' => $items,
        ];
    }

    /**
     * Sinkronisasi 3 jalur paralel (DPA, Unit, Keuangan) menuju BAKK.
     */
    public function sinkronkanStatusParalel(PengajuanCuti $pengajuan): bool
    {
        $pengajuan->refresh();

        if ($pengajuan->status !== 'PROSES_PARALEL' || ! $pengajuan->isParalelSelesai()) {
            return false;
        }

        $pengajuan->update(['status' => 'MENUNGGU_BAKK']);

        if ($pengajuan->mahasiswa) {
            $this->kirimNotifikasi(
                $pengajuan->mahasiswa,
                $pengajuan,
                'Seluruh Syarat Terpenuhi',
                'Persetujuan DPA, bebas tunggakan unit (Perpus/Lab/Fakultas), dan pelunasan SPP telah terpenuhi. Pengajuan diteruskan ke Petugas BAKK untuk pemeriksaan berkas digital.',
                'info',
            );
        }

        return true;
    }

    public function buildPdfBytes(PengajuanCuti $pengajuan, string $jenis): string
    {
        $pengajuan->loadMissing('mahasiswa');
        $pejabat = PengaturanJurusan::find(1);
        $pejabatBakk = PengaturanBakk::find(1);

        return app('dompdf.wrapper')
            ->loadView('pdf.surat', compact('pengajuan', 'pejabat', 'pejabatBakk', 'jenis'))
            ->setPaper('a4')
            ->output();
    }

    public function kirimSuratKePortalDanEmail(PengajuanCuti $pengajuan, string $jenis): void
    {
        $pengajuan->loadMissing('mahasiswa');
        $mahasiswa = $pengajuan->mahasiswa;

        if (! $mahasiswa) {
            return;
        }

        $filename = 'surat-'.($jenis === 'cuti' ? 'izin-cuti' : 'aktif-kuliah').'-'.$mahasiswa->nim.'.pdf';
        $pdfBytes = $this->buildPdfBytes($pengajuan, $jenis);

        try {
            if ($mahasiswa->email) {
                Mail::to($mahasiswa->email)->send(new SuratAkademikMail($pengajuan, $jenis, $pdfBytes, $filename));
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        $judul = $jenis === 'cuti'
            ? 'PDF Surat Izin Cuti Dikirim ke Portal & Email'
            : 'PDF Surat Aktif Kuliah Dikirim ke Portal & Email';

        $nomor = $jenis === 'cuti' ? $pengajuan->nomor_surat_cuti : $pengajuan->nomor_surat_aktif;
        $pesan = $jenis === 'cuti'
            ? "Surat Izin Cuti ({$nomor}) bertanda tangan digital (Kepala BAKK & Jurusan) telah dikirim ke portal dan email {$mahasiswa->email}."
            : "Surat Izin Aktif Kuliah ({$nomor}) bertanda tangan digital (Kepala BAKK & Jurusan) telah dikirim ke portal dan email {$mahasiswa->email}.";

        $this->kirimNotifikasi($mahasiswa, $pengajuan, $judul, $pesan, 'success', 'portal_email', $jenis);
    }

    public function previewStorageFile(?string $filePath): BinaryFileResponse
    {
        if (! $filePath) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        $localDisk = Storage::disk('local');
        if ($localDisk->exists($filePath)) {
            $path = $localDisk->path($filePath);
        } else {
            $publicDisk = Storage::disk('public');
            if (! $publicDisk->exists($filePath)) {
                abort(404, 'Berkas tidak ditemukan di penyimpanan aplikasi.');
            }
            $path = $publicDisk->path($filePath);
        }

        $mimeType = (new File($path))->getMimeType() ?: 'application/octet-stream';

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function deleteStoredFile(?string $filePath): void
    {
        if (! $filePath) {
            return;
        }

        Storage::disk('local')->delete($filePath);
        Storage::disk('public')->delete($filePath);
    }

    public function simpanTandaTanganBase64(Model $pejabat, string $signature): bool
    {
        if (! preg_match('/^data:image\/png;base64,[A-Za-z0-9+\/=]+$/', $signature)) {
            return false;
        }

        $pejabat->update(['ttd_digital' => $signature]);

        return true;
    }

    public function simpanTandaTanganFile(Model $pejabat, UploadedFile $file): void
    {
        $encoded = 'data:image/png;base64,'.base64_encode(file_get_contents($file->getRealPath()));
        $pejabat->update(['ttd_digital' => $encoded]);
    }

    /**
     * @param  array{nama_pejabat:string,nip:string,jabatan:string}  $data
     */
    public function updateProfilPejabat(Model $pejabat, array $data): void
    {
        $pejabat->update([
            'nama_pejabat' => trim($data['nama_pejabat']),
            'nip' => trim($data['nip']),
            'jabatan' => trim($data['jabatan']),
        ]);
    }
}
