<?php

namespace App\Http\Controllers;

use App\Models\TagihanVa;
use App\Services\CutiWorkflowService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentGatewayController extends Controller
{
    public function __construct(private readonly CutiWorkflowService $workflow) {}

    /**
     * Simulasi pembayaran VA dari sisi Mahasiswa (meneruskan verifikasi ke Bank Mitra Host-to-Host).
     */
    public function simulasiBayarMahasiswa(Request $request, TagihanVa $tagihan): RedirectResponse
    {
        if ($tagihan->mahasiswaProfile->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak berhak memproses tagihan VA mahasiswa lain.');
        }

        try {
            $updated = $this->workflow->verifikasiPembayaranVa(
                $tagihan,
                $request->user(),
                'Simulasi Bank Mitra (Portal Mahasiswa)'
            );

            $msg = $updated->jenis === TagihanVa::JENIS_SPP_CUTI_25
                ? "Pembayaran VA {$updated->kode_va} terverifikasi lunas (Ref: {$updated->bank_reference}). Status akademik otomatis menjadi Cuti dan Draf Surat Cuti diteruskan ke Kepala BAKK."
                : "Pembayaran VA {$updated->kode_va} terverifikasi lunas (Ref: {$updated->bank_reference}). Status akademik otomatis menjadi Aktif dan menu KRS Online terbuka.";

            return back()->with('success', $msg);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Simulasi callback Bank Mitra (Host-to-Host) dari console Admin SIAKAD.
     */
    public function simulasiCallbackAdmin(Request $request, TagihanVa $tagihan): RedirectResponse
    {
        try {
            $updated = $this->workflow->verifikasiPembayaranVa(
                $tagihan,
                $request->user(),
                'Bank Mitra Host-to-Host Callback (Admin Simulator)'
            );

            return back()->with('success', "Callback Bank Mitra untuk VA {$updated->kode_va} berhasil diproses (Ref: {$updated->bank_reference}).");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Endpoint JSON callback Payment Gateway Bank Mitra (untuk integrasi / pengujian otomatis).
     */
    public function callback(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_va' => ['required', 'string', 'exists:tagihan_vas,kode_va'],
            'channel' => ['nullable', 'string', 'max:60'],
        ]);

        $tagihan = TagihanVa::where('kode_va', $validated['kode_va'])->firstOrFail();

        try {
            $updated = $this->workflow->verifikasiPembayaranVa(
                $tagihan,
                $request->user(),
                $validated['channel'] ?? 'Bank Mitra Host-to-Host API'
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Pembayaran VA terverifikasi Host-to-Host.',
                'data' => [
                    'kode_va' => $updated->kode_va,
                    'jenis' => $updated->jenis,
                    'status' => $updated->status,
                    'bank_reference' => $updated->bank_reference,
                    'paid_at' => optional($updated->paid_at)->toIso8601String(),
                ],
            ]);
        } catch (DomainException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
