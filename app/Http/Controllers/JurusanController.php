<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\PengaturanJurusan;
use App\Models\PengajuanCuti;
use Illuminate\Http\Request;

class JurusanController extends Controller
{
    public function index()
    {
        return view('jurusan.index', ['pejabat' => PengaturanJurusan::find(1), 'pengajuan' => PengajuanCuti::with('mahasiswa','berkas')->latest()->get()]);
    }

    public function tandaTanganPage()
    {
        return view('jurusan.tanda-tangan', ['pejabat' => PengaturanJurusan::find(1)]);
    }

    public function aksi(Request $request,PengajuanCuti $pengajuan)
    {
        $data=$request->validate(['aksi'=>'required|in:setujui,tolak','catatan_dpa'=>'nullable|string|max:500']);
        abort_unless($pengajuan->status==='MENUNGGU_DPA',409,'Pengajuan ini sudah diproses.');
        if($data['aksi']==='tolak') $request->validate(['catatan_dpa'=>'required|string|max:500']);
        $pengajuan->update(['status'=>$data['aksi']==='setujui'?'UPLOAD_BERKAS':'DITOLAK_DPA','catatan_dpa'=>$data['aksi']==='tolak'?$data['catatan_dpa']:null]);
        return back()->with('success','Pengajuan berhasil diproses.');
    }

    public function tandaTangan(Request $request)
    {
        $data=$request->validate(['ttd_digital'=>'required|string|max:5000000']);
        $signature=$data['ttd_digital'];
        if (!preg_match('/^data:image\/png;base64,[A-Za-z0-9+\/=]+$/',$signature)) return back()->withErrors(['ttd_digital'=>'Tanda tangan harus berupa PNG Base64 yang valid.']);
        PengaturanJurusan::findOrFail(1)->update(['ttd_digital'=>$signature]);
        return back()->with('success','Tanda tangan digital berhasil disimpan.');
    }

    public function uploadTandaTangan(Request $request)
    {
        $file=$request->validate(['ttd_file'=>'required|image|mimes:png|max:3072'])['ttd_file'];
        PengaturanJurusan::findOrFail(1)->update(['ttd_digital'=>'data:image/png;base64,'.base64_encode(file_get_contents($file->getRealPath()))]);
        return back()->with('success','Tanda tangan PNG berhasil disimpan.');
    }

    public function detail(PengajuanCuti $pengajuan)
    {
        abort_unless($pengajuan->mahasiswa_id===1,404);
        return response()->json($pengajuan->load('mahasiswa','berkas'));
    }
}