<?php

use App\Http\Controllers\AdminSiakadController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KepalaBakkController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\PaymentGatewayController;
use App\Http\Controllers\PimpinanAkademikController;
use App\Http\Controllers\VerifikasiTteController;
use Illuminate\Support\Facades\Route;

// Autentikasi & Pemilihan Peran 1-Klik
Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/switch-role/{user}', [AuthController::class, 'switchRole'])->name('switch-role');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Publik: Verifikasi QR Code TTE Surat Cuti
Route::get('/verifikasi-tte/{hash}', [VerifikasiTteController::class, 'show'])->name('verifikasi.tte');

// Rute terautentikasi umum
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/notifikasi/{notifikasi}/baca', [DashboardController::class, 'bacaNotifikasi'])->name('notifikasi.baca');
    Route::post('/notifikasi/baca-semua', [DashboardController::class, 'bacaSemuaNotifikasi'])->name('notifikasi.baca-semua');
});

// Role 1: Mahasiswa
Route::middleware(['auth', 'role:mahasiswa'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('/', [MahasiswaController::class, 'dashboard'])->name('dashboard');
    Route::get('/pengajuan/baru', [MahasiswaController::class, 'createPengajuan'])->name('pengajuan.create');
    Route::get('/pengajuan/template-surat-izin', [MahasiswaController::class, 'unduhTemplateSuratIzin'])->name('pengajuan.template-izin');
    Route::post('/pengajuan', [MahasiswaController::class, 'storePengajuan'])->name('pengajuan.store');
    Route::get('/pengajuan/{pengajuan}', [MahasiswaController::class, 'showPengajuan'])->name('pengajuan.show');
    Route::post('/pengajuan/{pengajuan}/cek-ulang-tanggungan', [MahasiswaController::class, 'cekUlangTanggungan'])->name('pengajuan.cek-ulang');
    Route::post('/pengajuan/{pengajuan}/tanggungan/{tanggungan}/unggah-surat', [MahasiswaController::class, 'unggahSuratBebasTanggungan'])->name('pengajuan.unggah-bebas');
    Route::get('/tanggungan/{tanggungan}/surat-bebas', [MahasiswaController::class, 'unduhSuratBebasTanggungan'])->name('tanggungan.unduh-surat');
    Route::get('/pengajuan/{pengajuan}/surat-cuti', [MahasiswaController::class, 'unduhSuratCuti'])->name('pengajuan.unduh-surat');
    Route::get('/pengajuan/{pengajuan}/surat-izin', [MahasiswaController::class, 'unduhSuratIzin'])->name('pengajuan.unduh-izin');
    Route::get('/pengajuan/{pengajuan}/dokumen/{jenis}', [MahasiswaController::class, 'unduhDokumenSyarat'])->name('pengajuan.unduh-dokumen');

    // Simulasi Bayar VA via Bank Mitra
    Route::post('/tagihan/{tagihan}/simulasi-bayar', [PaymentGatewayController::class, 'simulasiBayarMahasiswa'])->name('tagihan.simulasi-bayar');

    // Aktif Kembali & KRS Online
    Route::get('/aktif-kembali', [MahasiswaController::class, 'aktifKembaliIndex'])->name('aktif-kembali.index');
    Route::post('/pengajuan/{pengajuan}/toggle-masa-cuti', [MahasiswaController::class, 'toggleMasaCutiSelesai'])->name('pengajuan.toggle-masa-cuti');
    Route::post('/pengajuan/{pengajuan}/aktif-kembali', [MahasiswaController::class, 'storeAktifKembali'])->name('aktif-kembali.store');
    Route::get('/krs', [MahasiswaController::class, 'krsIndex'])->name('krs.index');
    Route::post('/krs', [MahasiswaController::class, 'storeKrs'])->name('krs.store');
});

// Role 2: Pimpinan Akademik Terpadu (DPA, Koorprodi, Dekan dijadikan 1 persetujuan)
Route::middleware(['auth', 'role:pimpinan_akademik,dpa,kaprodi,dekan'])->prefix('akademik')->name('akademik.')->group(function () {
    Route::get('/', [PimpinanAkademikController::class, 'dashboard'])->name('dashboard');
    Route::get('/pengajuan/{pengajuan}', [PimpinanAkademikController::class, 'show'])->name('show');
    Route::post('/pengajuan/{pengajuan}/putuskan', [PimpinanAkademikController::class, 'putuskan'])->name('putuskan');
    Route::get('/pengajuan/{pengajuan}/surat-izin', [PimpinanAkademikController::class, 'unduhSuratIzin'])->name('unduh-izin');
    Route::get('/pengajuan/{pengajuan}/dokumen/{jenis}', [PimpinanAkademikController::class, 'unduhDokumenSyarat'])->name('unduh-dokumen');
});

// Role 5: Kepala BAKK
Route::middleware(['auth', 'role:kepala_bakk'])->prefix('bakk')->name('bakk.')->group(function () {
    Route::get('/', [KepalaBakkController::class, 'dashboard'])->name('dashboard');
    Route::get('/pengajuan/{pengajuan}', [KepalaBakkController::class, 'show'])->name('show');
    Route::get('/pengajuan/{pengajuan}/preview-surat', [KepalaBakkController::class, 'previewSurat'])->name('preview-surat');
    Route::post('/pengajuan/{pengajuan}/sahkan-tte', [KepalaBakkController::class, 'sahkanTte'])->name('sahkan-tte');
});

// Role 6: Admin SIAKAD & Simulator Payment Gateway Bank Mitra
Route::middleware(['auth', 'role:admin_siakad'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminSiakadController::class, 'dashboard'])->name('dashboard');
    Route::get('/pengajuan/{pengajuan}', [AdminSiakadController::class, 'showPengajuan'])->name('pengajuan.show');
    Route::get('/pengajuan/{pengajuan}/dokumen/{jenis}', [AdminSiakadController::class, 'unduhDokumenSyarat'])->name('pengajuan.unduh-dokumen');
    Route::post('/pengajuan/{pengajuan}/toggle-masa-cuti', [AdminSiakadController::class, 'toggleMasaCutiSelesai'])->name('pengajuan.toggle-masa-cuti');

    Route::get('/tanggungan', [AdminSiakadController::class, 'tanggunganIndex'])->name('tanggungan.index');
    Route::post('/tanggungan', [AdminSiakadController::class, 'tanggunganStore'])->name('tanggungan.store');
    Route::patch('/tanggungan/{tanggungan}/toggle', [AdminSiakadController::class, 'tanggunganToggle'])->name('tanggungan.toggle');
    Route::get('/tanggungan/{tanggungan}/surat-bebas', [AdminSiakadController::class, 'unduhSuratBebasTanggungan'])->name('tanggungan.unduh-surat');

    Route::get('/mahasiswa', [AdminSiakadController::class, 'mahasiswaIndex'])->name('mahasiswa.index');
    Route::put('/mahasiswa/{profile}', [AdminSiakadController::class, 'mahasiswaUpdate'])->name('mahasiswa.update');

    Route::get('/payment-simulator', [AdminSiakadController::class, 'paymentSimulatorIndex'])->name('payment-simulator.index');
    Route::post('/payment-simulator/{tagihan}/callback', [PaymentGatewayController::class, 'simulasiCallbackAdmin'])->name('payment-simulator.callback');
    Route::post('/payment-gateway/callback', [PaymentGatewayController::class, 'callback'])->name('payment-gateway.api-callback');
});
