<?php

namespace App\Http\Controllers;

use App\Models\BerkasCuti;
use App\Models\Mahasiswa;
use App\Models\NotifikasiPortal;
use App\Models\PengajuanCuti;
use App\Models\User;
use App\Services\CutiWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MahasiswaController extends Controller
{
    private function mahasiswa(): Mahasiswa
    {
        $sessionUserId = session('auth_roles.mahasiswa');
        $user = $sessionUserId ? User::find($sessionUserId) : Auth::user();

        if (! $user || $user->role !== 'mahasiswa' || ! $user->mahasiswa_id) {
            abort(403, 'Akses khusus mahasiswa.');
        }

        return Mahasiswa::findOrFail($user->mahasiswa_id);
    }

    public function index(CutiWorkflowService $workflow)
    {
        $mahasiswa = $this->mahasiswa();
        $academicChecks = [
            ['Terdaftar sebagai mahasiswa aktif', $mahasiswa->status_akademik === 'aktif'],
            ['Menyelesaikan minimal 40 SKS', $mahasiswa->total_sks >= 40],
            ['Tidak memiliki pelanggaran akademik', ! $mahasiswa->is_pelanggaran],
            ['Alasan jelas dan minimal 15 karakter', true],
            ['Kuota cuti tersedia', $mahasiswa->jumlah_cuti < 2],
        ];

        $pengajuanAktif = $mahasiswa->pengajuan()
            ->with('berkas')
            ->whereIn('status', ['PROSES_PARALEL', 'MENUNGGU_DPA', 'UPLOAD_BERKAS', 'MENUNGGU_BAKK', 'REVISI_BERKAS'])
            ->latest()
            ->first();

        return view('mahasiswa.index', [
            'mahasiswa' => $mahasiswa,
            'pengajuanAktif' => $pengajuanAktif,
            'pengajuanCutiDisetujui' => $mahasiswa->pengajuan()->where('status', 'DISETUJUI_CUTI')->latest()->first(),
            'riwayat' => $mahasiswa->pengajuan()->with('berkas')->latest()->get(),
            'academicChecks' => $academicChecks,
            'notifikasi' => $mahasiswa->notifikasi()->latest()->limit(8)->get(),
            'unitStatus' => $workflow->tarikStatusUnit($mahasiswa),
        ]);
    }

    public function simulasi(Request $request)
    {
        $mahasiswa = $this->mahasiswa();
        $user = User::where('mahasiswa_id', $mahasiswa->id)->first();

        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'nim' => 'required|string|max:50|unique:mahasiswa,nim,'.$mahasiswa->id,
            'email' => 'required|email|max:255'.($user ? '|unique:users,email,'.$user->id : ''),
            'status_akademik' => 'required|in:aktif,cuti',
            'total_sks' => 'required|integer|min:0|max:300',
            'is_pelanggaran' => 'required|boolean',
            'jumlah_cuti' => 'required|integer|min:0|max:99',
            'is_ukt_lunas' => 'required|boolean',
            'is_krs_aktif' => 'required|boolean',
        ]);

        $mahasiswa->update($data);

        if ($user) {
            $user->update([
                'name' => $mahasiswa->nama,
                'email' => $mahasiswa->email,
            ]);
        }

        return back()->with('success', 'Data simulasi mahasiswa berhasil diperbarui.');
    }

    public function cekCuti(Request $request, CutiWorkflowService $workflow): JsonResponse
    {
        $data = $request->validate([
            'semester_cuti' => ['required', 'string', 'max:100'],
            'lama_cuti_semester' => ['required', 'integer', 'min:1', 'max:2'],
            'alasan' => ['required', 'string', 'min:15', 'max:3000'],
            'berkas' => ['required', 'array', 'size:3'],
            'berkas.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $m = $this->mahasiswa();

        if ($m->pengajuan()->whereIn('status', ['PROSES_PARALEL', 'MENUNGGU_DPA', 'UPLOAD_BERKAS', 'MENUNGGU_BAKK', 'REVISI_BERKAS'])->exists()) {
            return response()->json([
                'ok' => false,
                'stage' => 'akademik',
                'index' => 0,
                'message' => 'Anda masih memiliki pengajuan cuti yang sedang berjalan.',
            ], 422);
        }

        $checks = [
            ['label' => 'Terdaftar sebagai mahasiswa aktif', 'ok' => $m->status_akademik === 'aktif', 'msg' => 'Dilarang Cuti: mahasiswa tidak berstatus aktif.'],
            ['label' => 'Menyelesaikan minimal 40 SKS', 'ok' => $m->total_sks >= 40, 'msg' => 'Dilarang Cuti: SKS belum mencapai minimal 40.'],
            ['label' => 'Tidak memiliki pelanggaran akademik', 'ok' => ! $m->is_pelanggaran, 'msg' => 'Dilarang Cuti: terdapat pelanggaran akademik.'],
            ['label' => 'Alasan jelas dan minimal 15 karakter', 'ok' => mb_strlen(trim($data['alasan'])) >= 15, 'msg' => 'Dilarang Cuti: alasan minimal 15 karakter.'],
            ['label' => 'Kuota cuti tersedia', 'ok' => $m->jumlah_cuti < 2, 'msg' => 'Dilarang Cuti: kuota cuti maksimal 2 kali sudah terlampaui.'],
        ];

        foreach ($checks as $index => $check) {
            if (! $check['ok']) {
                $workflow->kirimNotifikasi($m, null, 'Notifikasi Tidak Diperbolehkan Cuti', $check['msg'], 'error');

                return response()->json([
                    'ok' => false,
                    'stage' => 'akademik',
                    'index' => $index,
                    'message' => $check['msg'],
                ], 422);
            }
        }

        $unitResult = $workflow->tarikStatusUnit($m);
        if ($unitResult['unit_error']) {
            return response()->json([
                'ok' => false,
                'stage' => 'unit',
                'message' => 'Status tunggakan Unit tidak dapat diperiksa. Pastikan koneksi db_unit_fasilitas aktif.',
            ], 503);
        }

        $files = $data['berkas'];
        $labels = CutiWorkflowService::REQUIRED_BERKAS;

        foreach ($labels as $i => $label) {
            if (! isset($files[$i])) {
                return response()->json([
                    'ok' => false,
                    'stage' => 'akademik',
                    'message' => 'Mohon unggah tiga berkas lampiran: Surat Pernyataan Orang Tua, Scan KTM, dan KHS/Transkrip.',
                ], 422);
            }
        }

        $pengajuan = DB::transaction(function () use ($m, $data, $files, $labels, $unitResult) {
            $pengajuan = PengajuanCuti::create([
                'mahasiswa_id' => $m->id,
                'semester_cuti' => trim($data['semester_cuti']),
                'lama_cuti_semester' => (int) $data['lama_cuti_semester'],
                'alasan' => trim($data['alasan']),
                'status' => 'PROSES_PARALEL',
                'dpa_status' => 'menunggu',
                'unit_status' => $unitResult['status'],
                'keuangan_status' => 'menunggu_tagihan',
            ]);

            foreach ($labels as $i => $label) {
                $path = $files[$i]->store('berkas', 'local');
                BerkasCuti::create([
                    'pengajuan_cuti_id' => $pengajuan->id,
                    'jenis_berkas' => $label,
                    'file_path' => $path,
                    'status_verifikasi' => 'menunggu',
                ]);
            }

            return $pengajuan;
        });

        if ($unitResult['status'] === 'ada_tunggakan') {
            $daftar = collect($unitResult['items'])->where('ok', false)->pluck('label')->implode(', ');
            $workflow->kirimNotifikasi(
                $m,
                $pengajuan,
                'Notifikasi Tunggakan Unit',
                "Sistem menarik status tunggakan dari Perpus/Lab/Fakultas: ditemukan {$daftar}. Mohon lunasi denda atau kembalikan pinjaman agar jalur Unit selesai.",
                'warning',
            );
        }

        $workflow->kirimNotifikasi(
            $m,
            $pengajuan,
            'Pengajuan Masuk 3 Jalur Paralel',
            '5 syarat kelayakan terpenuhi dan berkas awal telah tersimpan di penyimpanan privat. Pengajuan kini diproses paralel di DPA/Jurusan, Unit (Perpus/Lab/Fakultas), dan Keuangan (Tagihan Perubahan SPP).',
            'info',
        );

        return response()->json([
            'ok' => true,
            'id' => $pengajuan->id,
            'unit_status' => $unitResult['status'],
            'unit_items' => $unitResult['items'],
            'message' => '5 syarat kelayakan lolos & berkas tersimpan. Jalur paralel DPA, Unit, dan Keuangan telah dimulai.',
        ]);
    }

    public function tarikUlangUnit(PengajuanCuti $pengajuan, CutiWorkflowService $workflow)
    {
        $m = $this->mahasiswa();
        abort_unless($pengajuan->mahasiswa_id === $m->id && $pengajuan->status === 'PROSES_PARALEL', 404);

        $unitResult = $workflow->tarikStatusUnit($m);

        if ($unitResult['unit_error']) {
            return back()->withErrors(['unit' => 'Gagal terhubung ke database Unit (db_unit_fasilitas).']);
        }

        $pengajuan->update(['unit_status' => $unitResult['status']]);

        if ($unitResult['status'] === 'selesai') {
            $workflow->kirimNotifikasi(
                $m,
                $pengajuan,
                'Tanggungan Unit Sudah Selesai',
                'Status tanggungan Perpustakaan, Laboratorium, dan Fakultas dinyatakan bersih.',
                'success',
            );
            $workflow->sinkronkanStatusParalel($pengajuan);

            return back()->with('success', 'Status tanggungan unit diperbarui: seluruh tanggungan sudah selesai.');
        }

        return back()->withErrors(['unit' => 'Masih terdapat tunggakan pada unit Perpus/Lab/Fakultas. Silakan lunasi terlebih dahulu pada layanan Unit.']);
    }

    public function bayarSpp(Request $request, PengajuanCuti $pengajuan, CutiWorkflowService $workflow)
    {
        $m = $this->mahasiswa();
        abort_unless(
            $pengajuan->mahasiswa_id === $m->id
                && $pengajuan->status === 'PROSES_PARALEL'
                && in_array($pengajuan->keuangan_status, ['menunggu_bayar', 'perlu_bayar_ulang']),
            404
        );

        $data = $request->validate([
            'bukti_bayar' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        if (isset($data['bukti_bayar'])) {
            $workflow->deleteStoredFile($pengajuan->bukti_bayar_path);
            $pengajuan->bukti_bayar_path = $data['bukti_bayar']->store('bukti-spp', 'local');
        }

        if ($pengajuan->simulasi_gagal_bayar) {
            $pengajuan->update([
                'keuangan_status' => 'perlu_bayar_ulang',
                'simulasi_gagal_bayar' => false,
                'bukti_bayar_path' => $pengajuan->bukti_bayar_path,
                'catatan_keuangan' => 'Verifikasi otomatis: pembayaran belum tercatat lunas di data keuangan. Silakan lakukan pembayaran ulang.',
            ]);

            $workflow->kirimNotifikasi(
                $m,
                $pengajuan,
                'Pembayaran SPP Belum Terverifikasi Lunas',
                'Sistem keuangan mendeteksi pembayaran perubahan SPP belum lunas. Mohon lakukan pembayaran tagihan SPP kembali.',
                'warning',
            );

            return back()->withErrors(['spp' => 'Verifikasi otomatis data keuangan: pembayaran belum lunas. Silakan bayar ulang.']);
        }

        $pengajuan->update([
            'keuangan_status' => 'lunas',
            'bukti_bayar_path' => $pengajuan->bukti_bayar_path,
            'catatan_keuangan' => 'Terverifikasi lunas otomatis oleh sistem keuangan.',
        ]);

        $m->update(['is_ukt_lunas' => true]);

        $workflow->kirimNotifikasi(
            $m,
            $pengajuan,
            'Pembayaran Tagihan SPP Lunas',
            'Verifikasi pembayaran perubahan SPP lunas otomatis berhasil.',
            'success',
        );

        $workflow->sinkronkanStatusParalel($pengajuan);

        return back()->with('success', 'Pembayaran tagihan SPP berhasil diverifikasi lunas.');
    }

    public function resetPengajuan(CutiWorkflowService $workflow): JsonResponse
    {
        $mahasiswa = $this->mahasiswa();
        $pengajuan = $mahasiswa->pengajuan()->with('berkas')->get();
        $cutiCount = $pengajuan->whereIn('status', ['DISETUJUI_CUTI', 'SELESAI_AKTIF'])->count();

        DB::transaction(function () use ($pengajuan, $mahasiswa, $cutiCount, $workflow) {
            foreach ($pengajuan as $item) {
                foreach ($item->berkas as $berkas) {
                    $workflow->deleteStoredFile($berkas->file_path);
                    $berkas->delete();
                }

                $workflow->deleteStoredFile($item->bukti_bayar_path);
                $item->delete();
            }

            NotifikasiPortal::where('mahasiswa_id', $mahasiswa->id)->delete();

            if ($cutiCount > 0) {
                $mahasiswa->decrement('jumlah_cuti', min($cutiCount, (int) $mahasiswa->jumlah_cuti));
                $mahasiswa->update(['status_akademik' => 'aktif']);
            }
        });

        return response()->json(['message' => 'Riwayat pengajuan simulasi berhasil direset. Status mahasiswa dikembalikan aktif jika sebelumnya sudah cuti.']);
    }

    public function upload(Request $request, PengajuanCuti $pengajuan, CutiWorkflowService $workflow): JsonResponse
    {
        $m = $this->mahasiswa();
        abort_unless($pengajuan->mahasiswa_id === $m->id && in_array($pengajuan->status, ['UPLOAD_BERKAS', 'REVISI_BERKAS']), 404);

        $files = $request->validate([
            'berkas' => ['required', 'array'],
            'berkas.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ])['berkas'];

        $labels = CutiWorkflowService::REQUIRED_BERKAS;
        foreach ($labels as $i => $label) {
            $existing = $pengajuan->berkas()->where('jenis_berkas', $label)->first();
            if (! isset($files[$i]) && (! $existing || $existing->status_verifikasi === 'perlu_revisi')) {
                return response()->json([
                    'message' => "Mohon unggah berkas {$label} yang diminta.",
                ], 422);
            }
        }

        DB::transaction(function () use ($files, $labels, $pengajuan, $workflow) {
            foreach ($labels as $i => $label) {
                if (isset($files[$i])) {
                    $old = $pengajuan->berkas()->where('jenis_berkas', $label)->first();
                    if ($old) {
                        $workflow->deleteStoredFile($old->file_path);
                    }
                    $path = $files[$i]->store('berkas', 'local');
                    BerkasCuti::updateOrCreate(
                        ['pengajuan_cuti_id' => $pengajuan->id, 'jenis_berkas' => $label],
                        ['file_path' => $path, 'status_verifikasi' => 'menunggu']
                    );
                }
            }
            $pengajuan->update(['status' => 'MENUNGGU_BAKK', 'catatan_bakk' => null]);
        });

        $workflow->kirimNotifikasi(
            $m,
            $pengajuan,
            'Berkas Kelengkapan Dikirim Ulang',
            'Berkas perbaikan telah dikirim ke Petugas BAKK untuk diperiksa kembali.',
            'info',
        );

        return response()->json(['message' => 'Berkas berhasil dikirim ke BAKK untuk diverifikasi.']);
    }

    public function akhiriMasaCuti(PengajuanCuti $pengajuan)
    {
        $m = $this->mahasiswa();
        abort_unless($pengajuan->mahasiswa_id === $m->id && $pengajuan->status === 'DISETUJUI_CUTI', 404);
        $pengajuan->update(['cuti_berakhir_at' => now()->subMinute()]);

        return back()->with('success', 'Simulasi timer masa cuti selesai. Anda dapat mengajukan aktif kuliah sekarang.');
    }

    public function ajukanAktif(Request $request, CutiWorkflowService $workflow): JsonResponse
    {
        $data = $request->validate(['nama' => 'required|string|max:150', 'nim' => 'required|string|max:50']);
        $m = $this->mahasiswa();

        if ($m->status_akademik !== 'cuti') {
            return response()->json(['message' => 'Pengajuan aktif kuliah hanya tersedia saat status mahasiswa cuti.'], 422);
        }

        /** @var PengajuanCuti|null $pengajuan */
        $pengajuan = $m->pengajuan()->where('status', 'DISETUJUI_CUTI')->latest()->first();
        if (! $pengajuan) {
            return response()->json(['message' => 'Data pengajuan cuti disetujui tidak ditemukan.'], 422);
        }

        if ($pengajuan->cuti_berakhir_at && $pengajuan->cuti_berakhir_at->isFuture()) {
            return response()->json([
                'message' => 'Masa cuti masih berjalan sampai '.$pengajuan->cuti_berakhir_at->format('d M Y').'. Gunakan tombol "Simulasikan Masa Cuti Selesai" untuk menguji pengajuan aktif kuliah sekarang.',
            ], 422);
        }

        if (mb_strtolower(trim($data['nama'])) !== mb_strtolower(trim($m->nama)) || trim($data['nim']) !== trim($m->nim)) {
            $msg = 'Validasi gagal: Nama atau NIM tidak sesuai data SIAKAD. Silakan lakukan perbaikan data lalu ajukan kembali.';
            $pengajuan->update(['catatan_aktif' => $msg]);
            $workflow->kirimNotifikasi($m, $pengajuan, 'Perbaikan Data Aktif Kuliah', $msg, 'warning');

            return response()->json(['message' => $msg], 422);
        }

        if (! $m->is_krs_aktif) {
            $msg = 'Validasi KRS & status gagal: Anda belum mengisi KRS aktif. Silakan lakukan perbaikan data KRS (via Panel Simulasi Data) lalu ajukan ulang.';
            $pengajuan->update(['catatan_aktif' => $msg]);
            $workflow->kirimNotifikasi($m, $pengajuan, 'Perbaikan Data Aktif Kuliah (KRS)', $msg, 'warning');

            return response()->json(['message' => $msg], 422);
        }

        $nomor = 'AKT/'.now()->format('Ymd').'/'.str_pad((string) $pengajuan->id, 4, '0', STR_PAD_LEFT);
        DB::transaction(function () use ($m, $pengajuan, $nomor) {
            $m->update(['status_akademik' => 'aktif']);
            $pengajuan->update([
                'status' => 'SELESAI_AKTIF',
                'nomor_surat_aktif' => $nomor,
                'catatan_aktif' => null,
            ]);
        });

        $workflow->kirimSuratKePortalDanEmail($pengajuan->fresh(), 'aktif');

        return response()->json([
            'message' => 'Validasi KRS & status berhasil. Surat Aktif Kuliah dengan e-Sign telah dikirim ke portal & email.',
            'url' => route('surat.aktif', $pengajuan),
        ]);
    }

    public function surat(PengajuanCuti $pengajuan, string $jenis, CutiWorkflowService $workflow)
    {
        $m = $this->mahasiswa();
        abort_unless(
            $pengajuan->mahasiswa_id === $m->id
                && (($jenis === 'cuti' && in_array($pengajuan->status, ['DISETUJUI_CUTI', 'SELESAI_AKTIF']))
                    || ($jenis === 'aktif' && $pengajuan->status === 'SELESAI_AKTIF')),
            404
        );

        $pdf = $workflow->buildPdfBytes($pengajuan, $jenis);
        $filename = 'surat-'.($jenis === 'cuti' ? 'izin-cuti' : 'aktif-kuliah').'-'.$pengajuan->mahasiswa->nim.'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
