<?php

namespace App\Http\Controllers;

use App\Models\BerkasCuti;
use App\Models\Mahasiswa;
use App\Models\PengajuanCuti;
use App\Models\PengaturanBakk;
use App\Services\CutiWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BakkController extends Controller
{
    public function index()
    {
        return view('bakk.index', [
            'pejabatBakk' => PengaturanBakk::find(1),
            'pengajuan' => PengajuanCuti::with('mahasiswa', 'berkas')->latest()->get(),
        ]);
    }

    public function tandaTanganPage()
    {
        return view('bakk.tanda-tangan', [
            'pejabat' => PengaturanBakk::find(1),
        ]);
    }

    public function updateProfil(Request $request, CutiWorkflowService $workflow)
    {
        $data = $request->validate([
            'nama_pejabat' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'string', 'max:50'],
            'jabatan' => ['required', 'string', 'max:150'],
        ]);

        $workflow->updateProfilPejabat(PengaturanBakk::findOrFail(1), $data);

        return back()->with('success', 'Identitas pejabat BAKK berhasil diperbarui.');
    }

    public function tandaTangan(Request $request, CutiWorkflowService $workflow)
    {
        $data = $request->validate(['ttd_digital' => 'required|string|max:5000000']);
        $pejabat = PengaturanBakk::findOrFail(1);

        if (! $workflow->simpanTandaTanganBase64($pejabat, $data['ttd_digital'])) {
            return back()->withErrors(['ttd_digital' => 'Tanda tangan harus berupa PNG Base64 yang valid.']);
        }

        return back()->with('success', 'Tanda tangan digital Kepala BAKK berhasil disimpan.');
    }

    public function uploadTandaTangan(Request $request, CutiWorkflowService $workflow)
    {
        $file = $request->validate(['ttd_file' => 'required|image|mimes:png|max:3072'])['ttd_file'];
        $workflow->simpanTandaTanganFile(PengaturanBakk::findOrFail(1), $file);

        return back()->with('success', 'Tanda tangan PNG Kepala BAKK berhasil disimpan.');
    }

    public function preview(BerkasCuti $berkas, CutiWorkflowService $workflow)
    {
        return $workflow->previewStorageFile($berkas->file_path);
    }

    public function verifikasiBerkas(Request $request, BerkasCuti $berkas)
    {
        $data = $request->validate([
            'status_verifikasi' => ['required', 'in:valid,perlu_revisi'],
        ]);

        $berkas->loadMissing('pengajuan');
        if (! $berkas->pengajuan || $berkas->pengajuan->status !== 'MENUNGGU_BAKK') {
            return $request->expectsJson()
                ? abort(409, 'Berkas tidak berada pada tahap verifikasi BAKK.')
                : back()->withErrors(['status' => 'Berkas tidak berada pada tahap verifikasi BAKK.']);
        }

        $berkas->update(['status_verifikasi' => $data['status_verifikasi']]);

        return back()->with('success', "Status berkas {$berkas->jenis_berkas} diperbarui menjadi {$data['status_verifikasi']}.");
    }

    public function aksi(Request $request, PengajuanCuti $pengajuan, CutiWorkflowService $workflow)
    {
        if ($pengajuan->status !== 'MENUNGGU_BAKK') {
            return $request->expectsJson()
                ? abort(409, 'Pengajuan ini sudah diproses.')
                : back()->withErrors(['status' => 'Pengajuan ini sudah diproses sebelumnya (status saat ini: '.str_replace('_', ' ', $pengajuan->status).').']);
        }

        $aksi = $request->validate([
            'aksi' => ['required', 'in:setujui,revisi'],
        ])['aksi'];

        $pengajuan->loadMissing('mahasiswa');

        if ($aksi === 'revisi') {
            $catatan = $request->validate([
                'catatan_bakk' => ['required', 'string', 'max:1000'],
            ])['catatan_bakk'];

            $pengajuan->update(['status' => 'REVISI_BERKAS', 'catatan_bakk' => $catatan]);

            if ($pengajuan->mahasiswa) {
                $workflow->kirimNotifikasi(
                    $pengajuan->mahasiswa,
                    $pengajuan,
                    'Notifikasi Kekurangan Berkas (Satu Pintu)',
                    'Petugas BAKK meminta kelengkapan/revisi berkas: '.$catatan,
                    'warning',
                );
            }

            return back()->with('success', 'Notifikasi kekurangan berkas (satu pintu) dikirim kepada mahasiswa.');
        }

        $required = CutiWorkflowService::REQUIRED_BERKAS;
        if ($pengajuan->berkas()->whereIn('jenis_berkas', $required)->count() !== 3) {
            abort(422, 'Tiga jenis berkas wajib belum lengkap.');
        }

        if ($pengajuan->berkas()->where('status_verifikasi', 'perlu_revisi')->exists()) {
            return back()->withErrors(['berkas' => 'Masih ada berkas yang ditandai "Perlu Revisi". Gunakan tombol "Minta Lengkapi Berkas" atau tandai berkas sebagai Valid terlebih dahulu.']);
        }

        $nomor = 'CUTI/'.now()->format('Ymd').'/'.str_pad((string) $pengajuan->id, 4, '0', STR_PAD_LEFT);
        $lamaSemester = max(1, (int) ($pengajuan->lama_cuti_semester ?: 1));

        DB::transaction(function () use ($pengajuan, $nomor, $lamaSemester) {
            $pengajuan->berkas()->update(['status_verifikasi' => 'valid']);
            $pengajuan->update([
                'status' => 'DISETUJUI_CUTI',
                'nomor_surat_cuti' => $nomor,
                'catatan_bakk' => null,
                'cuti_berakhir_at' => now()->addMonths(6 * $lamaSemester),
            ]);
            $mahasiswa = Mahasiswa::findOrFail($pengajuan->mahasiswa_id);
            $mahasiswa->increment('jumlah_cuti');
            $mahasiswa->update(['status_akademik' => 'cuti']);
        });

        $workflow->kirimSuratKePortalDanEmail($pengajuan->fresh(), 'cuti');

        return back()->with('success', 'Cuti disetujui. Status mahasiswa menjadi cuti & PDF surat bertanda tangan digital telah dikirim ke portal dan email.');
    }
}
