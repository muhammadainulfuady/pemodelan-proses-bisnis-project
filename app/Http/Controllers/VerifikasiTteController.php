<?php

namespace App\Http\Controllers;

use App\Models\ArsipSuratCuti;
use App\Services\QrCodeService;
use Illuminate\View\View;

class VerifikasiTteController extends Controller
{
    public function show(string $hash, QrCodeService $qrCodeService): View
    {
        $arsip = ArsipSuratCuti::with(['pengajuanCuti.mahasiswaProfile.user', 'pengesah'])
            ->where('tte_hash', $hash)
            ->first();

        $qrDataUri = $arsip
            ? $qrCodeService->toDataUri(route('verifikasi.tte', ['hash' => $arsip->tte_hash]), 140)
            : null;

        return view('verifikasi.tte', compact('arsip', 'hash', 'qrDataUri'));
    }
}
