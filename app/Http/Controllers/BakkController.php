<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\PengajuanCuti;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BakkController extends Controller
{
    public function index()
    {
        return view('bakk.index',['pengajuan'=>PengajuanCuti::with('mahasiswa','berkas')->latest()->get()]);
    }

    public function aksi(Request $request,PengajuanCuti $pengajuan)
    {
        abort_unless($pengajuan->status==='MENUNGGU_BAKK',409,'Pengajuan ini sudah diproses.');
        $data=$request->validate(['aksi'=>'required|in:setujui,revisi','catatan_bakk'=>'nullable|string|max:1000']);
        if($data['aksi']==='revisi') {
            $request->validate(['catatan_bakk'=>'required|string|max:1000']);
            $pengajuan->update(['status'=>'REVISI_BERKAS','catatan_bakk'=>$data['catatan_bakk']]);
            return back()->with('success','Catatan revisi dikirim kepada mahasiswa.');
        }
        $required = ['Surat Pernyataan Orang Tua', 'Scan KTM', 'KHS/Transkrip'];
        abort_unless($pengajuan->berkas()->whereIn('jenis_berkas', $required)->count() === 3,422,'Tiga jenis berkas wajib belum lengkap.');
        $nomor='CUTI/'.now()->format('Ymd').'/'.str_pad((string)$pengajuan->id,4,'0',STR_PAD_LEFT);
        DB::transaction(function () use($pengajuan,$nomor) {
            $pengajuan->update(['status'=>'DISETUJUI_CUTI','nomor_surat_cuti'=>$nomor,'catatan_bakk'=>null]);
            Mahasiswa::findOrFail($pengajuan->mahasiswa_id)->increment('jumlah_cuti');
            Mahasiswa::findOrFail($pengajuan->mahasiswa_id)->update(['status_akademik'=>'cuti']);
        });
        return back()->with('success','Cuti disetujui. Surat izin cuti sudah dapat diunduh mahasiswa.');
    }
}