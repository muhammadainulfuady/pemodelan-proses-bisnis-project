<?php

namespace App\Http\Controllers;

use App\Models\ArsipSuratCuti;
use App\Models\PengajuanCuti;
use App\Services\CutiWorkflowService;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KepalaBakkController extends Controller
{
    public function __construct(
        private readonly CutiWorkflowService $workflow,
        private readonly QrCodeService $qrCodeService
    ) {}

    public function dashboard(): View
    {
        $menungguTte = PengajuanCuti::with(['mahasiswaProfile.user', 'arsipSuratCuti', 'tagihanVaCuti'])
            ->where('status', PengajuanCuti::STATUS_MENUNGGU_TTE)
            ->latest()
            ->get();

        $arsipTerbit = ArsipSuratCuti::with(['pengajuanCuti.mahasiswaProfile.user', 'pengesah'])
            ->where('status', ArsipSuratCuti::STATUS_TERBIT)
            ->latest('disahkan_at')
            ->get();

        return view('bakk.dashboard', compact('menungguTte', 'arsipTerbit'));
    }

    public function show(PengajuanCuti $pengajuan): View
    {
        Gate::authorize('view', $pengajuan);

        $pengajuan->load([
            'mahasiswaProfile.user',
            'mahasiswaProfile.dpa',
            'persetujuanAkademiks.penyetuju',
            'tagihanVaCuti',
            'arsipSuratCuti.pengesah',
            'aktivitasLogs.actor',
        ]);

        $qrDataUri = $pengajuan->arsipSuratCuti?->tte_hash
            ? $this->qrCodeService->toDataUri(route('verifikasi.tte', ['hash' => $pengajuan->arsipSuratCuti->tte_hash]), 120)
            : null;

        return view('bakk.show', compact('pengajuan', 'qrDataUri'));
    }

    public function previewSurat(PengajuanCuti $pengajuan): Response
    {
        Gate::authorize('view', $pengajuan);

        $arsip = $pengajuan->arsipSuratCuti;
        if (!$arsip) {
            abort(404, 'Draf Surat Cuti tidak ditemukan.');
        }

        $arsip->load(['pengajuanCuti.mahasiswaProfile.user', 'pengajuanCuti.persetujuanAkademiks.penyetuju', 'pengesah']);
        $isDraf = $arsip->status !== ArsipSuratCuti::STATUS_TERBIT;
        $qrDataUri = $arsip->tte_hash
            ? $this->qrCodeService->toDataUri(route('verifikasi.tte', ['hash' => $arsip->tte_hash]), 120)
            : null;

        $pdf = Pdf::loadView('pdf.surat-cuti', compact('arsip', 'qrDataUri', 'isDraf'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("Surat_Cuti_{$pengajuan->kode_pengajuan}.pdf");
    }

    public function sahkanTte(Request $request, PengajuanCuti $pengajuan): RedirectResponse
    {
        Gate::authorize('signTte', $pengajuan);

        try {
            $arsip = $this->workflow->sahkanTteKepalaBakk($pengajuan, $request->user());

            return redirect()
                ->route('bakk.show', $pengajuan)
                ->with('success', "Surat Cuti {$arsip->nomor_surat} berhasil disahkan dengan TTE. Dokumen otomatis diarsipkan, ditembuskan ke fakultas, dan diterbitkan ke portal mahasiswa.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
