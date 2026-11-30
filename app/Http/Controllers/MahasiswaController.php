<?php

namespace App\Http\Controllers;

use App\Models\BerkasCuti;
use App\Models\Mahasiswa;
use App\Models\PengaturanJurusan;
use App\Models\PengajuanCuti;
use App\Models\TunggakanUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MahasiswaController extends Controller
{
    private function mahasiswa(): Mahasiswa { return Mahasiswa::findOrFail(1); }

    public function index()
    {
        $mahasiswa = $this->mahasiswa();
        $academicChecks = [
            ['Terdaftar sebagai mahasiswa aktif', $mahasiswa->status_akademik === 'aktif'],
            ['Menyelesaikan minimal 40 SKS', $mahasiswa->total_sks >= 40],
            ['Tidak memiliki pelanggaran akademik', ! $mahasiswa->is_pelanggaran],
            ['Alasan jelas dan minimal 15 karakter', true],
            ['Kuota cuti tersedia', $mahasiswa->jumlah_cuti < 2],
        ];

        return view('mahasiswa.index', [
            'mahasiswa' => $mahasiswa,
            'pengajuanAktif' => $mahasiswa->pengajuan()->whereIn('status', ['MENUNGGU_DPA','UPLOAD_BERKAS','MENUNGGU_BAKK','REVISI_BERKAS'])->latest()->first(),
            'riwayat' => $mahasiswa->pengajuan()->with('berkas')->latest()->get(),
            'academicChecks' => $academicChecks,
        ]);
    }

    public function simulasi(Request $request)
    {
        $data = $request->validate(['nama'=>'required|string|max:150','nim'=>'required|string|max:50','status_akademik'=>'required|in:aktif,cuti','total_sks'=>'required|integer|min:0|max:300','is_pelanggaran'=>'required|boolean','jumlah_cuti'=>'required|integer|min:0|max:99','is_ukt_lunas'=>'required|boolean','is_krs_aktif'=>'required|boolean']);
        $this->mahasiswa()->update($data);
        return back()->with('success','Data simulasi mahasiswa berhasil diperbarui.');
    }

    public function cekCuti(Request $request): JsonResponse
    {
        $data = $request->validate(['alasan'=>'required|string|min:15|max:3000']);
        $m = $this->mahasiswa();
        if ($m->status_akademik !== 'aktif') {
            return response()->json(['ok'=>false,'stage'=>'akademik','index'=>0,'message'=>'Dilarang Cuti: mahasiswa tidak berstatus aktif.'], 422);
        }

        if ($m->total_sks < 40) {
            return response()->json(['ok'=>false,'stage'=>'akademik','index'=>1,'message'=>'Dilarang Cuti: SKS belum mencapai minimal 40.'], 422);
        }

        if ($m->is_pelanggaran) {
            return response()->json(['ok'=>false,'stage'=>'akademik','index'=>2,'message'=>'Dilarang Cuti: terdapat pelanggaran akademik.'], 422);
        }

        if (mb_strlen(trim($data['alasan'])) < 15) {
            return response()->json(['ok'=>false,'stage'=>'akademik','index'=>3,'message'=>'Dilarang Cuti: alasan minimal 15 karakter.'], 422);
        }

        if ($m->jumlah_cuti >= 2) {
            return response()->json(['ok'=>false,'stage'=>'akademik','index'=>4,'message'=>'Dilarang Cuti: kuota cuti maksimal 2 kali sudah terlampaui.'], 422);
        }

        $checks = [
            ['label'=>'Terdaftar sebagai mahasiswa aktif','ok'=>$m->status_akademik === 'aktif'],
            ['label'=>'Telah menyelesaikan minimal 40 SKS','ok'=>$m->total_sks >= 40],
            ['label'=>'Tidak memiliki pelanggaran akademik','ok'=>!$m->is_pelanggaran],
            ['label'=>'Alasan cuti jelas dan minimal 15 karakter','ok'=>mb_strlen(trim($data['alasan'])) >= 15],
            ['label'=>'Kuota cuti masih tersedia (maksimal 2 kali)','ok'=>$m->jumlah_cuti < 2],
        ];
        foreach ($checks as $index => $check) if (!$check['ok']) return response()->json(['ok'=>false,'stage'=>'akademik','index'=>$index,'message'=>'Dilarang Cuti: '.$check['label'].'.'], 422);
        try {
            $unit = TunggakanUnit::where('mahasiswa_id', $m->id)->first();
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json(['ok'=>false,'stage'=>'tunggakan','index'=>1,'message'=>'Status tunggakan Unit tidak dapat diperiksa. Pastikan koneksi db_unit_fasilitas aktif, lalu coba lagi.'], 503);
        }

        $debtChecks = [
            ['label'=>'Tagihan SPP / UKT', 'ok'=>(bool) $m->is_ukt_lunas, 'message'=>'UKT belum dibayar, mohon lunaskan terlebih dahulu.'],
            ['label'=>'Tunggakan Perpustakaan', 'ok'=>! (bool) ($unit?->tunggakan_perpus), 'message'=>'Terdapat tunggakan Perpustakaan, mohon lunasi terlebih dahulu.'],
            ['label'=>'Tunggakan Laboratorium', 'ok'=>! (bool) ($unit?->tunggakan_lab), 'message'=>'Terdapat tunggakan Laboratorium, mohon lunasi terlebih dahulu.'],
            ['label'=>'Tunggakan Fakultas', 'ok'=>! (bool) ($unit?->tunggakan_fakultas), 'message'=>'Terdapat tunggakan Fakultas, mohon lunasi terlebih dahulu.'],
        ];

        foreach ($debtChecks as $index => $check) {
            if (! $check['ok']) {
                return response()->json([
                    'ok' => false,
                    'stage' => 'tunggakan',
                    'index' => $index,
                    'message' => $check['message'],
                    'checks' => $debtChecks,
                ], 422);
            }
        }

        $pengajuan = PengajuanCuti::create(['mahasiswa_id'=>$m->id,'alasan'=>trim($data['alasan']),'status'=>'MENUNGGU_DPA']);
        return response()->json(['ok'=>true,'id'=>$pengajuan->id,'checks'=>$debtChecks,'message'=>'Semua syarat akademik dan tunggakan dinyatakan aman.']);
    }

    public function resetPengajuan(): JsonResponse
    {
        $mahasiswa = $this->mahasiswa();
        $pengajuan = $mahasiswa->pengajuan()
            ->with('berkas')
            ->get();
        $cutiCount = $pengajuan->whereIn('status', ['DISETUJUI_CUTI', 'SELESAI_AKTIF'])->count();

        DB::transaction(function () use ($pengajuan, $mahasiswa, $cutiCount) {
            foreach ($pengajuan as $item) {
                foreach ($item->berkas as $berkas) {
                    Storage::disk('public')->delete($berkas->file_path);
                    $berkas->delete();
                }

                $item->delete();
            }

            if ($cutiCount > 0) {
                $mahasiswa->decrement('jumlah_cuti', min($cutiCount, (int) $mahasiswa->jumlah_cuti));
                $mahasiswa->update(['status_akademik' => 'aktif']);
            }
        });

        return response()->json(['message' => 'Riwayat pengajuan simulasi berhasil direset. Status mahasiswa dikembalikan aktif jika sebelumnya sudah cuti.']);
    }

    public function upload(Request $request, PengajuanCuti $pengajuan): JsonResponse
    {
        abort_unless($pengajuan->mahasiswa_id === 1 && in_array($pengajuan->status,['UPLOAD_BERKAS','REVISI_BERKAS']),404);
        $files=$request->validate(['berkas'=>['required','array'],'berkas.*'=>['required','file','mimes:pdf,jpg,jpeg,png','max:10240']])['berkas'];
        $labels=['Surat Pernyataan Orang Tua','Scan KTM','KHS/Transkrip'];
        foreach ($labels as $i=>$label) {
            if (!isset($files[$i]) && !$pengajuan->berkas()->where('jenis_berkas',$label)->exists()) return response()->json(['message'=>'Mohon unggah tiga berkas: Surat Pernyataan Orang Tua, Scan KTM, dan KHS/Transkrip.'],422);
        }
        DB::transaction(function () use ($files,$labels,$pengajuan) {
            foreach ($labels as $i=>$label) if (isset($files[$i])) {
                $old=$pengajuan->berkas()->where('jenis_berkas',$label)->first();
                if ($old) Storage::disk('public')->delete($old->file_path);
                $path=$files[$i]->store('berkas','public');
                BerkasCuti::updateOrCreate(['pengajuan_cuti_id'=>$pengajuan->id,'jenis_berkas'=>$label],['file_path'=>$path,'status_verifikasi'=>'menunggu']);
            }
            $pengajuan->update(['status'=>'MENUNGGU_BAKK','catatan_bakk'=>null]);
        });
        return response()->json(['message'=>'Berkas berhasil dikirim ke BAKK untuk diverifikasi.']);
    }

    public function ajukanAktif(Request $request): JsonResponse
    {
        $data=$request->validate(['nama'=>'required|string|max:150','nim'=>'required|string|max:50']);
        $m=$this->mahasiswa();
        if ($m->status_akademik !== 'cuti') return response()->json(['message'=>'Pengajuan aktif kuliah hanya tersedia saat status mahasiswa cuti.'],422);
        if (mb_strtolower(trim($data['nama'])) !== mb_strtolower(trim($m->nama)) || trim($data['nim']) !== trim($m->nim)) return response()->json(['message'=>'Nama atau NIM tidak sesuai. Silakan gunakan data akun mahasiswa yang benar.'],422);
        if (!$m->is_krs_aktif) return response()->json(['message'=>'Anda belum melakukan KRS. Silakan isi KRS terlebih dahulu.'],422);
        /** @var PengajuanCuti|null $pengajuan */
        $pengajuan=$m->pengajuan()->where('status','DISETUJUI_CUTI')->latest()->first();
        if (!$pengajuan) return response()->json(['message'=>'Data pengajuan cuti disetujui tidak ditemukan.'],422);
        $nomor='AKT/'.now()->format('Ymd').'/'.str_pad((string)$pengajuan->id,4,'0',STR_PAD_LEFT);
        DB::transaction(function () use ($m,$pengajuan,$nomor) { $m->update(['status_akademik'=>'aktif']); $pengajuan->update(['status'=>'SELESAI_AKTIF','nomor_surat_aktif'=>$nomor]); });
        return response()->json(['message'=>'Pengajuan Aktif Kuliah Diterima.','url'=>route('surat.aktif',$pengajuan)]);
    }

    public function surat(PengajuanCuti $pengajuan,string $jenis)
    {
        abort_unless($pengajuan->mahasiswa_id===1 && (($jenis==='cuti' && $pengajuan->status==='DISETUJUI_CUTI') || ($jenis==='aktif' && $pengajuan->status==='SELESAI_AKTIF')),404);
        $pengajuan->load('mahasiswa');
        $pejabat=PengaturanJurusan::find(1);
        return app('dompdf.wrapper')->loadView('pdf.surat',compact('pengajuan','pejabat','jenis'))->setPaper('a4')->download('surat-'.($jenis==='cuti'?'izin-cuti':'aktif-kuliah').'-'.$pengajuan->mahasiswa->nim.'.pdf');
    }
}