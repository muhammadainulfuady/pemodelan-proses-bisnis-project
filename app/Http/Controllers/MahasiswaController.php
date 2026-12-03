<?php

namespace App\Http\Controllers;

use App\Models\KrsRecord;
use App\Models\MataKuliah;
use App\Models\PengajuanAktifKembali;
use App\Models\PengajuanCuti;
use App\Models\TanggunganUnit;
use App\Services\CutiWorkflowService;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    public function __construct(
        private readonly CutiWorkflowService $workflow,
        private readonly QrCodeService $qrCodeService
    ) {}

    public function dashboard(): View
    {
        $user = Auth::user();
        $profile = $user->mahasiswaProfile()->with(['dpa', 'tanggunganUnits'])->firstOrFail();

        $kelayakan = $this->workflow->cekKelayakanAwal($profile);
        $pengajuanList = $profile->pengajuanCutis()
            ->with(['persetujuanAkademiks', 'tagihanVaCuti', 'arsipSuratCuti', 'pengajuanAktifKembali'])
            ->latest()
            ->get();

        $pengajuanBerjalan = $pengajuanList->first(fn (PengajuanCuti $p) => !$p->isTerminal());
        $notifikasis = $user->notifikasis()->latest()->limit(6)->get();

        return view('mahasiswa.dashboard', compact(
            'user',
            'profile',
            'kelayakan',
            'pengajuanList',
            'pengajuanBerjalan',
            'notifikasis'
        ));
    }

    public function createPengajuan(): View
    {
        $profile = Auth::user()->mahasiswaProfile()->with('dpa')->firstOrFail();
        $kelayakan = $this->workflow->cekKelayakanAwal($profile);

        return view('mahasiswa.pengajuan-create', compact('profile', 'kelayakan'));
    }

    public function storePengajuan(Request $request): RedirectResponse
    {
        $profile = $request->user()->mahasiswaProfile()->firstOrFail();
        $kelayakan = $this->workflow->cekKelayakanAwal($profile);

        if (!$kelayakan['eligible']) {
            return redirect()
                ->route('mahasiswa.pengajuan.create')
                ->with('error', 'Pengajuan ditolak otomatis: ' . implode(' ', $kelayakan['alasan']));
        }

        $maxSemester = max(1, $profile->sisaKuotaCuti());

        $validated = $request->validate([
            'semester_target' => ['required', 'string', 'max:50'],
            'jumlah_semester' => ['required', 'integer', 'min:1', "max:{$maxSemester}"],
            'alasan_cuti' => ['required', 'string', 'min:15', 'max:2000'],
            'surat_izin_ortu' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:2048'],
        ], [
            'surat_izin_ortu.required' => 'Dokumen Izin Orang Tua (PDF) wajib diunggah.',
            'surat_izin_ortu.mimes' => 'Dokumen Izin Orang Tua harus berformat PDF.',
            'surat_izin_ortu.mimetypes' => 'Tipe MIME file harus application/pdf.',
            'surat_izin_ortu.max' => 'Ukuran file PDF maksimal 2 MB.',
            'jumlah_semester.max' => "Jumlah semester tidak boleh melebihi sisa kuota cuti Anda ({$maxSemester} semester).",
        ]);

        $file = $request->file('surat_izin_ortu');
        $path = $file->store('surat_izin_ortu', 'public');

        try {
            $pengajuan = $this->workflow->ajukanCuti(
                $profile,
                $validated['semester_target'],
                (int) $validated['jumlah_semester'],
                $validated['alasan_cuti'],
                $path,
                $file->getClientOriginalName()
            );

            return redirect()
                ->route('mahasiswa.pengajuan.show', $pengajuan)
                ->with('success', "Pengajuan cuti {$pengajuan->kode_pengajuan} berhasil dikirim ke DPA, Kaprodi, dan Dekan secara paralel.");
        } catch (DomainException $e) {
            Storage::disk('public')->delete($path);

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function showPengajuan(PengajuanCuti $pengajuan): View
    {
        Gate::authorize('view', $pengajuan);

        $pengajuan->load([
            'mahasiswaProfile.user',
            'mahasiswaProfile.dpa',
            'persetujuanAkademiks.penyetuju',
            'tagihanVaCuti',
            'arsipSuratCuti.pengesah',
            'pengajuanAktifKembali.tagihanVaAktif',
            'aktivitasLogs.actor',
        ]);

        $tanggunganUnits = TanggunganUnit::where('mahasiswa_profile_id', $pengajuan->mahasiswa_profile_id)
            ->orderBy('status')
            ->orderBy('unit')
            ->get();

        $qrDataUri = $pengajuan->arsipSuratCuti?->tte_hash
            ? $this->qrCodeService->toDataUri(route('verifikasi.tte', ['hash' => $pengajuan->arsipSuratCuti->tte_hash]), 120)
            : null;

        return view('mahasiswa.pengajuan-show', compact('pengajuan', 'tanggunganUnits', 'qrDataUri'));
    }

    public function cekUlangTanggungan(Request $request, PengajuanCuti $pengajuan): RedirectResponse
    {
        Gate::authorize('view', $pengajuan);

        try {
            $updated = $this->workflow->periksaBebasTanggungan($pengajuan, $request->user());

            if ($updated->status === PengajuanCuti::STATUS_MENUNGGU_VA_CUTI) {
                return back()->with('success', 'Seluruh unit (Perpustakaan, Laboratorium, Fakultas) bebas tanggungan. Virtual Account SPP 25% telah diterbitkan.');
            }

            return back()->with('error', 'Pengecekan ulang selesai: masih terdapat tanggungan unit yang berstatus aktif. Selesaikan tanggungan lalu cek ulang kembali.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function unduhSuratCuti(PengajuanCuti $pengajuan): Response
    {
        Gate::authorize('view', $pengajuan);

        $arsip = $pengajuan->arsipSuratCuti;
        if (!$arsip || $arsip->status !== 'terbit' || !$arsip->tte_hash) {
            abort(404, 'Surat Cuti Resmi belum diterbitkan.');
        }

        if (!$arsip->diunduh_mahasiswa_at) {
            $arsip->update(['diunduh_mahasiswa_at' => now()]);
        }

        $arsip->load(['pengajuanCuti.mahasiswaProfile.user', 'pengajuanCuti.persetujuanAkademiks.penyetuju', 'pengesah']);
        $qrDataUri = $this->qrCodeService->toDataUri(route('verifikasi.tte', ['hash' => $arsip->tte_hash]), 120);
        $isDraf = false;

        $pdf = Pdf::loadView('pdf.surat-cuti', compact('arsip', 'qrDataUri', 'isDraf'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("Surat_Cuti_Resmi_{$pengajuan->kode_pengajuan}.pdf");
    }

    public function unduhSuratIzin(PengajuanCuti $pengajuan)
    {
        Gate::authorize('view', $pengajuan);

        if (!$pengajuan->surat_izin_ortu_path || !Storage::disk('public')->exists($pengajuan->surat_izin_ortu_path)) {
            abort(404, 'Dokumen Surat Izin Orang Tua tidak ditemukan.');
        }

        return Storage::disk('public')->download($pengajuan->surat_izin_ortu_path, $pengajuan->surat_izin_ortu_nama);
    }

    public function aktifKembaliIndex(): View
    {
        $profile = Auth::user()->mahasiswaProfile()->with('dpa')->firstOrFail();

        $pengajuanCutiAktif = $profile->pengajuanCutis()
            ->with(['arsipSuratCuti.pengesah', 'pengajuanAktifKembali.tagihanVaAktif'])
            ->whereIn('status', [PengajuanCuti::STATUS_SURAT_TERBIT, PengajuanCuti::STATUS_MENUNGGU_AKTIF])
            ->latest()
            ->first();

        $riwayatAktif = $profile->pengajuanAktifKembalis()
            ->with(['pengajuanCuti', 'tagihanVaAktif'])
            ->latest()
            ->get();

        return view('mahasiswa.aktif-kembali', compact('profile', 'pengajuanCutiAktif', 'riwayatAktif'));
    }

    public function toggleMasaCutiSelesai(Request $request, PengajuanCuti $pengajuan): RedirectResponse
    {
        Gate::authorize('view', $pengajuan);

        try {
            $target = $request->boolean('selesai');
            $this->workflow->toggleMasaCutiSelesai($pengajuan, $target, $request->user());

            return back()->with('success', $target
                ? 'Simulasi Masa Cuti Selesai diaktifkan. Anda sekarang dapat mengajukan Aktif Kembali Online.'
                : 'Simulasi Masa Cuti Selesai dinonaktifkan.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeAktifKembali(Request $request, PengajuanCuti $pengajuan): RedirectResponse
    {
        Gate::authorize('view', $pengajuan);

        $validated = $request->validate([
            'semester_aktif_target' => ['required', 'string', 'max:50'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $aktif = $this->workflow->ajukanAktifKembali(
                $pengajuan,
                $validated['semester_aktif_target'],
                $validated['catatan'] ?? null
            );

            return redirect()
                ->route('mahasiswa.aktif-kembali.index')
                ->with('success', "Permohonan aktif kembali {$aktif->kode_aktif} diterima. Virtual Account SPP Semester Aktif ({$aktif->tagihanVaAktif->kode_va}) telah diterbitkan.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function krsIndex(): View
    {
        $profile = Auth::user()->mahasiswaProfile()->with('dpa')->firstOrFail();

        $aktifSiapKrs = $profile->pengajuanAktifKembalis()
            ->where('status', PengajuanAktifKembali::STATUS_SIAP_KRS)
            ->latest()
            ->first();

        $semesterTarget = $aktifSiapKrs?->semester_aktif_target ?? $profile->semester_berjalan;
        $mataKuliahs = MataKuliah::orderBy('kode')->get();
        $krsTersimpan = KrsRecord::where('mahasiswa_profile_id', $profile->id)
            ->where('semester', $semesterTarget)
            ->with('mataKuliah')
            ->get();

        $selectedIds = $krsTersimpan->pluck('mata_kuliah_id')->all();

        return view('mahasiswa.krs', compact(
            'profile',
            'aktifSiapKrs',
            'semesterTarget',
            'mataKuliahs',
            'krsTersimpan',
            'selectedIds'
        ));
    }

    public function storeKrs(Request $request): RedirectResponse
    {
        $profile = $request->user()->mahasiswaProfile()->firstOrFail();

        $validated = $request->validate([
            'mata_kuliah_ids' => ['required', 'array', 'min:1'],
            'mata_kuliah_ids.*' => ['integer', 'exists:mata_kuliahs,id'],
        ], [
            'mata_kuliah_ids.required' => 'Pilih minimal satu mata kuliah untuk disimpan ke KRS.',
        ]);

        try {
            $totalSks = $this->workflow->simpanKrsOnline($profile, $validated['mata_kuliah_ids']);

            return redirect()
                ->route('mahasiswa.krs.index')
                ->with('success', "KRS Online berhasil disimpan ({$totalSks} SKS). Status mahasiswa aktif kembali telah selesai.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
