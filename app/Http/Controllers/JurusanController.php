<?php

namespace App\Http\Controllers;

use App\Models\PengajuanCuti;
use App\Models\PengaturanJurusan;
use App\Services\CutiWorkflowService;
use Illuminate\Http\Request;

class JurusanController extends Controller
{
    public function index()
    {
        return view('jurusan.index', [
            'pejabat' => PengaturanJurusan::find(1),
            'pengajuan' => PengajuanCuti::with('mahasiswa', 'berkas')->latest()->get(),
        ]);
    }

    public function tandaTanganPage()
    {
        return view('jurusan.tanda-tangan', ['pejabat' => PengaturanJurusan::find(1)]);
    }

    public function updateProfil(Request $request, CutiWorkflowService $workflow)
    {
        $data = $request->validate([
            'nama_pejabat' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'string', 'max:50'],
            'jabatan' => ['required', 'string', 'max:150'],
        ]);

        $workflow->updateProfilPejabat(PengaturanJurusan::findOrFail(1), $data);

        return back()->with('success', 'Identitas pejabat Jurusan berhasil diperbarui.');
    }

    public function aksi(Request $request, PengajuanCuti $pengajuan, CutiWorkflowService $workflow)
    {
        $data = $request->validate([
            'aksi' => 'required|in:setujui,tolak',
            'catatan_dpa' => 'nullable|string|max:500',
        ]);

        if (! (in_array($pengajuan->status, ['PROSES_PARALEL', 'MENUNGGU_DPA']) && $pengajuan->dpa_status === 'menunggu')) {
            return $request->expectsJson()
                ? abort(409, 'Persetujuan DPA untuk pengajuan ini sudah diproses.')
                : back()->withErrors(['status' => 'Persetujuan DPA untuk pengajuan ini sudah diproses sebelumnya.']);
        }

        if ($data['aksi'] === 'tolak') {
            $request->validate(['catatan_dpa' => 'required|string|max:500']);
            $pengajuan->update([
                'dpa_status' => 'ditolak',
                'status' => 'DITOLAK_DPA',
                'catatan_dpa' => $data['catatan_dpa'],
            ]);

            if ($pengajuan->mahasiswa) {
                $workflow->kirimNotifikasi(
                    $pengajuan->mahasiswa,
                    $pengajuan,
                    'Pengajuan Cuti Ditolak DPA/Jurusan',
                    'Pengajuan cuti Anda ditolak DPA dengan catatan: '.$data['catatan_dpa'],
                    'error',
                );
            }

            return back()->with('success', 'Pengajuan ditolak oleh DPA/Jurusan.');
        }

        if ($pengajuan->status === 'MENUNGGU_DPA') {
            $pengajuan->update([
                'dpa_status' => 'disetujui',
                'status' => 'UPLOAD_BERKAS',
                'catatan_dpa' => null,
            ]);

            return back()->with('success', 'Pengajuan disetujui DPA.');
        }

        $pengajuan->update([
            'dpa_status' => 'disetujui',
            'catatan_dpa' => null,
        ]);

        if ($pengajuan->mahasiswa) {
            $workflow->kirimNotifikasi(
                $pengajuan->mahasiswa,
                $pengajuan,
                'Persetujuan DPA Diberikan',
                'DPA/Jurusan telah menyetujui pengajuan cuti Anda secara digital.',
                'success',
            );
        }

        $workflow->sinkronkanStatusParalel($pengajuan);

        return back()->with('success', 'Persetujuan DPA disimpan. Pengajuan otomatis ke BAKK jika jalur Unit & Keuangan juga selesai.');
    }

    public function tandaTangan(Request $request, CutiWorkflowService $workflow)
    {
        $data = $request->validate(['ttd_digital' => 'required|string|max:5000000']);
        $pejabat = PengaturanJurusan::findOrFail(1);

        if (! $workflow->simpanTandaTanganBase64($pejabat, $data['ttd_digital'])) {
            return back()->withErrors(['ttd_digital' => 'Tanda tangan harus berupa PNG Base64 yang valid.']);
        }

        return back()->with('success', 'Tanda tangan digital Jurusan berhasil disimpan.');
    }

    public function uploadTandaTangan(Request $request, CutiWorkflowService $workflow)
    {
        $file = $request->validate(['ttd_file' => 'required|image|mimes:png|max:3072'])['ttd_file'];
        $workflow->simpanTandaTanganFile(PengaturanJurusan::findOrFail(1), $file);

        return back()->with('success', 'Tanda tangan PNG Jurusan berhasil disimpan.');
    }

    public function detail(PengajuanCuti $pengajuan)
    {
        return response()->json($pengajuan->load('mahasiswa', 'berkas'));
    }
}
