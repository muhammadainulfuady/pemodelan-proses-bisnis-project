<?php

namespace App\Http\Controllers;

use App\Models\PengajuanCuti;
use App\Services\CutiWorkflowService;
use Illuminate\Http\Request;

class KeuanganController extends Controller
{
    public function index()
    {
        $pengajuan = PengajuanCuti::with('mahasiswa')->latest()->get();

        return view('keuangan.index', compact('pengajuan'));
    }

    public function previewBukti(PengajuanCuti $pengajuan, CutiWorkflowService $workflow)
    {
        return $workflow->previewStorageFile($pengajuan->bukti_bayar_path);
    }

    public function kirimTagihan(Request $request, PengajuanCuti $pengajuan, CutiWorkflowService $workflow)
    {
        if ($pengajuan->status !== 'PROSES_PARALEL') {
            return $request->expectsJson()
                ? abort(409, 'Pengajuan tidak berada pada tahap proses paralel.')
                : back()->withErrors(['status' => 'Pengajuan tidak berada pada tahap proses paralel.']);
        }

        $data = $request->validate([
            'nominal_tagihan_spp' => ['required', 'integer', 'min:0', 'max:50000000'],
            'catatan_keuangan' => ['nullable', 'string', 'max:500'],
            'simulasi_gagal_bayar' => ['nullable', 'boolean'],
        ]);

        $nominal = (int) $data['nominal_tagihan_spp'];
        $catatan = $data['catatan_keuangan'] ?: 'Tagihan perubahan SPP diterbitkan oleh Keuangan.';

        $pengajuan->update([
            'keuangan_status' => 'menunggu_bayar',
            'nominal_tagihan_spp' => $nominal,
            'simulasi_gagal_bayar' => (bool) ($data['simulasi_gagal_bayar'] ?? false),
            'catatan_keuangan' => $catatan,
        ]);

        if ($pengajuan->mahasiswa) {
            $formatted = 'Rp '.number_format($nominal, 0, ',', '.');
            $workflow->kirimNotifikasi(
                $pengajuan->mahasiswa,
                $pengajuan,
                'Tagihan Perubahan SPP Diterbitkan',
                "Keuangan menerbitkan tagihan perubahan SPP sebesar {$formatted}. Silakan lakukan pembayaran melalui Portal Mahasiswa.",
                $nominal > 0 ? 'warning' : 'info',
            );
        }

        return back()->with('success', 'Tagihan perubahan SPP berhasil dikirim ke mahasiswa.');
    }

    public function verifikasi(Request $request, PengajuanCuti $pengajuan, CutiWorkflowService $workflow)
    {
        if ($pengajuan->status !== 'PROSES_PARALEL') {
            return $request->expectsJson()
                ? abort(409, 'Pengajuan tidak berada pada tahap proses paralel.')
                : back()->withErrors(['status' => 'Pengajuan tidak berada pada tahap proses paralel.']);
        }

        $data = $request->validate([
            'hasil' => ['required', 'in:lunas,perlu_bayar_ulang'],
            'catatan_keuangan' => ['nullable', 'string', 'max:500'],
        ]);

        $pengajuan->loadMissing('mahasiswa');

        if ($data['hasil'] === 'perlu_bayar_ulang') {
            $catatan = $data['catatan_keuangan'] ?: 'Pembayaran SPP belum terverifikasi lunas. Mohon bayar ulang.';
            $pengajuan->update([
                'keuangan_status' => 'perlu_bayar_ulang',
                'catatan_keuangan' => $catatan,
            ]);

            if ($pengajuan->mahasiswa) {
                $workflow->kirimNotifikasi($pengajuan->mahasiswa, $pengajuan, 'Verifikasi SPP: Belum Lunas', $catatan, 'warning');
            }

            return back()->with('success', 'Status keuangan dikembalikan ke Perlu Bayar Ulang.');
        }

        $pengajuan->update([
            'keuangan_status' => 'lunas',
            'simulasi_gagal_bayar' => false,
            'catatan_keuangan' => $data['catatan_keuangan'] ?: 'Pembayaran SPP diverifikasi lunas oleh Keuangan.',
        ]);

        if ($pengajuan->mahasiswa) {
            $pengajuan->mahasiswa->update(['is_ukt_lunas' => true]);
            $workflow->kirimNotifikasi(
                $pengajuan->mahasiswa,
                $pengajuan,
                'Pembayaran SPP Diverifikasi Lunas',
                'Keuangan telah memverifikasi pembayaran perubahan SPP Anda sebagai lunas.',
                'success',
            );
        }

        $workflow->sinkronkanStatusParalel($pengajuan);

        return back()->with('success', 'Pembayaran SPP dinyatakan lunas.');
    }
}
