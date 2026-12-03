<?php

namespace App\Http\Controllers;

use App\Models\ArsipSuratCuti;
use App\Models\PengajuanCuti;
use App\Models\PersetujuanAkademik;
use App\Models\User;
use App\Services\CutiWorkflowService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PimpinanAkademikController extends Controller
{
    public function __construct(private readonly CutiWorkflowService $workflow) {}

    public function dashboard(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $query = PengajuanCuti::with(['mahasiswaProfile.user', 'mahasiswaProfile.dpa', 'persetujuanAkademiks.penyetuju', 'arsipSuratCuti'])
            ->whereHas('mahasiswaProfile', function ($q) use ($user) {
                if ($user->role === User::ROLE_DPA) {
                    $q->where('dpa_id', $user->id);
                } elseif ($user->role === User::ROLE_KAPRODI) {
                    $q->where('prodi', $user->prodi);
                } elseif ($user->role === User::ROLE_DEKAN) {
                    $q->where('fakultas', $user->fakultas);
                }
            })
            ->latest();

        $semua = $query->get();

        $menungguSaya = $semua->filter(function (PengajuanCuti $p) use ($user) {
            if ($p->status !== PengajuanCuti::STATUS_MENUNGGU_AKADEMIK) {
                return false;
            }
            $mine = $p->persetujuanAkademiks->firstWhere('role_penyetuju', $user->role);

            return $mine && $mine->status === PersetujuanAkademik::STATUS_MENUNGGU;
        });

        $riwayat = $semua->filter(function (PengajuanCuti $p) use ($user) {
            $mine = $p->persetujuanAkademiks->firstWhere('role_penyetuju', $user->role);

            return $mine && $mine->status !== PersetujuanAkademik::STATUS_MENUNGGU;
        });

        // Tembusan digital untuk Kaprodi & Dekan
        $tembusanSurat = in_array($user->role, [User::ROLE_KAPRODI, User::ROLE_DEKAN], true)
            ? ArsipSuratCuti::with(['pengajuanCuti.mahasiswaProfile.user', 'pengesah'])
                ->whereNotNull('tembusan_fakultas_at')
                ->whereHas('pengajuanCuti.mahasiswaProfile', function ($q) use ($user) {
                    if ($user->role === User::ROLE_KAPRODI) {
                        $q->where('prodi', $user->prodi);
                    } else {
                        $q->where('fakultas', $user->fakultas);
                    }
                })
                ->latest('tembusan_fakultas_at')
                ->get()
            : collect();

        return view('akademik.dashboard', compact('user', 'menungguSaya', 'riwayat', 'tembusanSurat'));
    }

    public function show(PengajuanCuti $pengajuan): View
    {
        Gate::authorize('view', $pengajuan);

        $user = Auth::user();
        $pengajuan->load([
            'mahasiswaProfile.user',
            'mahasiswaProfile.dpa',
            'persetujuanAkademiks.penyetuju',
            'arsipSuratCuti.pengesah',
            'aktivitasLogs.actor',
        ]);

        $persetujuanSaya = $pengajuan->persetujuanAkademiks->firstWhere('role_penyetuju', $user->role);
        $bisaPutuskan = Gate::allows('decideAcademic', $pengajuan)
            && $persetujuanSaya
            && $persetujuanSaya->status === PersetujuanAkademik::STATUS_MENUNGGU;

        return view('akademik.show', compact('user', 'pengajuan', 'persetujuanSaya', 'bisaPutuskan'));
    }

    public function putuskan(Request $request, PengajuanCuti $pengajuan): RedirectResponse
    {
        Gate::authorize('decideAcademic', $pengajuan);

        $validated = $request->validate([
            'keputusan' => ['required', 'in:disetujui,ditolak'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $updated = $this->workflow->prosesPersetujuanAkademik(
                $pengajuan,
                $request->user(),
                $validated['keputusan'],
                $validated['catatan'] ?? null
            );

            $msg = match ($updated->status) {
                PengajuanCuti::STATUS_DITOLAK_FAKULTAS => "Pengajuan {$updated->kode_pengajuan} ditolak. Status pengajuan menjadi Ditolak Fakultas dan notifikasi telah dikirim ke mahasiswa.",
                PengajuanCuti::STATUS_MENUNGGU_TANGGUNGAN => "Seluruh pimpinan akademik telah menyetujui {$updated->kode_pengajuan}. Sistem mengecek unit terintegrasi dan menemukan tanggungan yang harus diselesaikan mahasiswa.",
                PengajuanCuti::STATUS_MENUNGGU_VA_CUTI => "Seluruh pimpinan akademik telah menyetujui {$updated->kode_pengajuan} dan mahasiswa bebas tanggungan. VA SPP 25% otomatis diterbitkan.",
                default => "Keputusan persetujuan untuk {$updated->kode_pengajuan} berhasil disimpan. Menunggu pimpinan akademik lainnya.",
            };

            return redirect()->route('akademik.dashboard')->with('success', $msg);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function unduhSuratIzin(PengajuanCuti $pengajuan)
    {
        Gate::authorize('view', $pengajuan);

        if (!$pengajuan->surat_izin_ortu_path || !Storage::disk('public')->exists($pengajuan->surat_izin_ortu_path)) {
            abort(404, 'Dokumen Surat Izin Orang Tua tidak ditemukan.');
        }

        return Storage::disk('public')->download($pengajuan->surat_izin_ortu_path, $pengajuan->surat_izin_ortu_nama);
    }
}
