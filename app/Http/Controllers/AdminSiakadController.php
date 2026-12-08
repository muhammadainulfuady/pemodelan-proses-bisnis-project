<?php

namespace App\Http\Controllers;

use App\Models\MahasiswaProfile;
use App\Models\PengajuanCuti;
use App\Models\TagihanVa;
use App\Models\TanggunganUnit;
use App\Services\CutiWorkflowService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminSiakadController extends Controller
{
    public function __construct(private readonly CutiWorkflowService $workflow) {}

    public function dashboard(Request $request): View
    {
        $statusFilter = $request->query('status');

        $query = PengajuanCuti::with([
            'mahasiswaProfile.user',
            'persetujuanAkademiks',
            'tagihanVaCuti',
            'arsipSuratCuti',
            'pengajuanAktifKembali.tagihanVaAktif',
        ])->latest();

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $pengajuanList = $query->get();

        $all = PengajuanCuti::all();
        $stats = [
            'total' => $all->count(),
            'berjalan' => $all->filter(fn (PengajuanCuti $p) => !$p->isTerminal())->count(),
            'menunggu_va' => TagihanVa::where('status', TagihanVa::STATUS_BELUM_BAYAR)->count(),
            'cuti_aktif' => MahasiswaProfile::where('status_akademik', 'Cuti')->count(),
            'selesai' => $all->where('status', PengajuanCuti::STATUS_SELESAI)->count(),
        ];

        return view('admin.dashboard', compact('pengajuanList', 'stats', 'statusFilter'));
    }

    public function showPengajuan(PengajuanCuti $pengajuan): View
    {
        $pengajuan->load([
            'mahasiswaProfile.user',
            'mahasiswaProfile.dpa',
            'persetujuanAkademiks.penyetuju',
            'tagihanVas',
            'arsipSuratCuti.pengesah',
            'pengajuanAktifKembali.tagihanVaAktif',
            'aktivitasLogs.actor',
        ]);

        $tanggunganUnits = TanggunganUnit::where('mahasiswa_profile_id', $pengajuan->mahasiswa_profile_id)
            ->orderBy('status')
            ->orderBy('unit')
            ->get();

        return view('admin.pengajuan-show', compact('pengajuan', 'tanggunganUnits'));
    }

    public function unduhDokumenSyarat(PengajuanCuti $pengajuan, string $jenis)
    {
        [$path, $nama, $label] = match ($jenis) {
            'izin' => [$pengajuan->surat_izin_ortu_path, $pengajuan->surat_izin_ortu_nama, 'Surat Izin Orang Tua'],
            'ktm' => [$pengajuan->ktm_path, $pengajuan->ktm_nama, 'Kartu Tanda Mahasiswa (KTM)'],
            'khs' => [$pengajuan->khs_path, $pengajuan->khs_nama, 'Kartu Hasil Studi (KHS)'],
            default => abort(404),
        };

        if (!$path || !Storage::disk('public')->exists($path)) {
            abort(404, "Dokumen {$label} tidak ditemukan.");
        }

        return Storage::disk('public')->download($path, $nama);
    }

    public function toggleMasaCutiSelesai(Request $request, PengajuanCuti $pengajuan): RedirectResponse
    {
        try {
            $target = $request->boolean('selesai');
            $this->workflow->toggleMasaCutiSelesai($pengajuan, $target, $request->user());

            return back()->with('success', $target
                ? 'Timer Masa Cuti Selesai diaktifkan untuk mahasiswa ini.'
                : 'Timer Masa Cuti Selesai dinonaktifkan.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function tanggunganIndex(): View
    {
        $tanggunganList = TanggunganUnit::with(['mahasiswaProfile.user', 'updater'])
            ->orderBy('status')
            ->latest()
            ->get();

        $mahasiswaProfiles = MahasiswaProfile::with('user')->orderBy('nim')->get();

        return view('admin.tanggungan', compact('tanggunganList', 'mahasiswaProfiles'));
    }

    public function tanggunganStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mahasiswa_profile_id' => ['required', 'exists:mahasiswa_profiles,id'],
            'unit' => ['required', 'in:perpustakaan,laboratorium,fakultas'],
            'deskripsi' => ['required', 'string', 'max:255'],
            'nominal' => ['required', 'integer', 'min:0'],
        ]);

        TanggunganUnit::create([
            'mahasiswa_profile_id' => $validated['mahasiswa_profile_id'],
            'unit' => $validated['unit'],
            'deskripsi' => $validated['deskripsi'],
            'nominal' => $validated['nominal'],
            'status' => TanggunganUnit::STATUS_AKTIF,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Data tanggungan unit berhasil ditambahkan.');
    }

    public function tanggunganToggle(Request $request, TanggunganUnit $tanggungan): RedirectResponse
    {
        try {
            $updated = $this->workflow->verifikasiStatusTanggunganOlehAdmin($tanggungan, $request->user());

            $msg = $updated->status === TanggunganUnit::STATUS_BEBAS
                ? "Surat Bebas Tanggungan {$updated->unitLabel()} berhasil diverifikasi dan status diubah menjadi Bebas. Sistem otomatis mengecek ulang status tanggungan pengajuan cuti mahasiswa."
                : "Status tanggungan {$updated->unitLabel()} dikembalikan menjadi Aktif.";

            return back()->with('success', $msg);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function unduhSuratBebasTanggungan(TanggunganUnit $tanggungan)
    {
        if (!$tanggungan->surat_bebas_path || !Storage::disk('public')->exists($tanggungan->surat_bebas_path)) {
            abort(404, 'Dokumen Surat Bebas Tanggungan belum diunggah mahasiswa.');
        }

        return Storage::disk('public')->download($tanggungan->surat_bebas_path, $tanggungan->surat_bebas_nama);
    }

    public function mahasiswaIndex(): View
    {
        $profiles = MahasiswaProfile::with(['user', 'dpa'])
            ->orderBy('nim')
            ->get();

        return view('admin.mahasiswa', compact('profiles'));
    }

    public function mahasiswaUpdate(Request $request, MahasiswaProfile $profile): RedirectResponse
    {
        $validated = $request->validate([
            'status_akademik' => ['required', 'in:Aktif,Cuti,Nonaktif'],
            'semester_studi_tempuh' => ['required', 'integer', 'min:1', 'max:14'],
            'total_cuti_diambil' => ['required', 'integer', 'min:0', 'max:4'],
            'max_kuota_cuti' => ['required', 'integer', 'min:1', 'max:4'],
            'nominal_ukt' => ['required', 'integer', 'min:0'],
        ]);

        $profile->update([
            'status_akademik' => $validated['status_akademik'],
            'semester_studi_tempuh' => $validated['semester_studi_tempuh'],
            'total_cuti_diambil' => $validated['total_cuti_diambil'],
            'max_kuota_cuti' => $validated['max_kuota_cuti'],
            'nominal_ukt' => $validated['nominal_ukt'],
            'akses_krs' => $request->boolean('akses_krs'),
        ]);

        return back()->with('success', "Data akademik mahasiswa {$profile->user->name} ({$profile->nim}) berhasil diperbarui.");
    }

    public function paymentSimulatorIndex(): View
    {
        $tagihanList = TagihanVa::with(['mahasiswaProfile.user', 'pengajuanCuti', 'pengajuanAktifKembali', 'verifier'])
            ->orderByRaw("CASE status WHEN 'belum_bayar' THEN 1 ELSE 2 END")
            ->latest()
            ->get();

        return view('admin.payment-simulator', compact('tagihanList'));
    }
}
