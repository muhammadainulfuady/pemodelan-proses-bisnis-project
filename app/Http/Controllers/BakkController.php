<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\BerkasCuti;
use App\Models\PengajuanCuti;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\File\File;

class BakkController extends Controller
{
    public function index()
    {
        return view('bakk.index',['pengajuan'=>PengajuanCuti::with('mahasiswa','berkas')->latest()->get()]);
    }

    public function preview(BerkasCuti $berkas)
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($berkas->file_path)) {
            abort(404, 'Berkas tidak ditemukan di penyimpanan aplikasi.');
        }

        $path = $disk->path($berkas->file_path);
        $mimeType = (new File($path))->getMimeType() ?: 'application/octet-stream';

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function aksi(Request $request,PengajuanCuti $pengajuan)
    {
        if ($pengajuan->status !== 'MENUNGGU_BAKK') {
            abort(409, 'Pengajuan ini sudah diproses.');
        }

        $aksi = $request->validate([
            'aksi' => ['required', 'in:setujui,revisi'],
        ])['aksi'];

        if ($aksi === 'revisi') {
            $catatan = $request->validate([
                'catatan_bakk' => ['required', 'string', 'max:1000'],
            ])['catatan_bakk'];

            $pengajuan->update(['status' => 'REVISI_BERKAS', 'catatan_bakk' => $catatan]);
            return back()->with('success','Catatan revisi dikirim kepada mahasiswa.');
        }
        $required = ['Surat Pernyataan Orang Tua', 'Scan KTM', 'KHS/Transkrip'];
        if ($pengajuan->berkas()->whereIn('jenis_berkas', $required)->count() !== 3) {
            abort(422, 'Tiga jenis berkas wajib belum lengkap.');
        }
        $nomor='CUTI/'.now()->format('Ymd').'/'.str_pad((string)$pengajuan->id,4,'0',STR_PAD_LEFT);
        DB::transaction(function () use($pengajuan,$nomor) {
            $pengajuan->update(['status'=>'DISETUJUI_CUTI','nomor_surat_cuti'=>$nomor,'catatan_bakk'=>null]);
            Mahasiswa::findOrFail($pengajuan->mahasiswa_id)->increment('jumlah_cuti');
            Mahasiswa::findOrFail($pengajuan->mahasiswa_id)->update(['status_akademik'=>'cuti']);
        });
        return back()->with('success','Cuti disetujui. Surat izin cuti sudah dapat diunduh mahasiswa.');
    }
}