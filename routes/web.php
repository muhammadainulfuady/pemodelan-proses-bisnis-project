<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BakkController;
use App\Http\Controllers\JurusanController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\UnitController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'portal')->name('portal');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['role:mahasiswa'])->group(function (): void {
    Route::get('/mahasiswa', [MahasiswaController::class, 'index'])->name('mahasiswa');
    Route::put('/mahasiswa/simulasi', [MahasiswaController::class, 'simulasi'])->name('mahasiswa.simulasi');
    Route::post('/mahasiswa/cek-cuti', [MahasiswaController::class, 'cekCuti'])->name('mahasiswa.cek-cuti');
    Route::delete('/mahasiswa/pengajuan/reset', [MahasiswaController::class, 'resetPengajuan'])->name('mahasiswa.reset-pengajuan');
    Route::post('/mahasiswa/{pengajuan}/berkas', [MahasiswaController::class, 'upload'])->name('mahasiswa.berkas');
    Route::post('/mahasiswa/{pengajuan}/tarik-unit', [MahasiswaController::class, 'tarikUlangUnit'])->name('mahasiswa.tarik-unit');
    Route::post('/mahasiswa/{pengajuan}/bayar-spp', [MahasiswaController::class, 'bayarSpp'])->name('mahasiswa.bayar-spp');
    Route::post('/mahasiswa/{pengajuan}/selesai-timer', [MahasiswaController::class, 'akhiriMasaCuti'])->name('mahasiswa.selesai-timer');
    Route::post('/mahasiswa/aktif', [MahasiswaController::class, 'ajukanAktif'])->name('mahasiswa.aktif');
    Route::get('/surat/{pengajuan}/{jenis}', [MahasiswaController::class, 'surat'])->whereIn('jenis', ['cuti', 'aktif'])->name('surat');
    Route::get('/surat/{pengajuan}/cuti', [MahasiswaController::class, 'surat'])->defaults('jenis', 'cuti')->name('surat.cuti');
    Route::get('/surat/{pengajuan}/aktif', [MahasiswaController::class, 'surat'])->defaults('jenis', 'aktif')->name('surat.aktif');
});

Route::middleware(['role:unit'])->group(function (): void {
    Route::get('/unit', [UnitController::class, 'index'])->name('unit');
    Route::post('/unit/tunggakan', [UnitController::class, 'toggle'])->name('unit.toggle');
});

Route::middleware(['role:keuangan'])->group(function (): void {
    Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan');
    Route::get('/keuangan/pengajuan/{pengajuan}/bukti', [KeuanganController::class, 'previewBukti'])->name('keuangan.bukti.preview');
    Route::post('/keuangan/pengajuan/{pengajuan}/tagihan', [KeuanganController::class, 'kirimTagihan'])->name('keuangan.tagihan');
    Route::post('/keuangan/pengajuan/{pengajuan}/verifikasi', [KeuanganController::class, 'verifikasi'])->name('keuangan.verifikasi');
});

Route::middleware(['role:jurusan'])->group(function (): void {
    Route::get('/jurusan', [JurusanController::class, 'index'])->name('jurusan');
    Route::get('/jurusan/tanda-tangan', [JurusanController::class, 'tandaTanganPage'])->name('jurusan.tanda-tangan.page');
    Route::post('/jurusan/profil', [JurusanController::class, 'updateProfil'])->name('jurusan.profil');
    Route::post('/jurusan/pengajuan/{pengajuan}', [JurusanController::class, 'aksi'])->name('jurusan.aksi');
    Route::get('/jurusan/pengajuan/{pengajuan}/detail', [JurusanController::class, 'detail'])->name('jurusan.detail');
    Route::post('/jurusan/tanda-tangan', [JurusanController::class, 'tandaTangan'])->name('jurusan.tanda-tangan');
    Route::post('/jurusan/tanda-tangan/upload', [JurusanController::class, 'uploadTandaTangan'])->name('jurusan.tanda-tangan.upload');
});

Route::middleware(['role:bakk,jurusan'])->group(function (): void {
    Route::get('/bakk/berkas/{berkas}/preview', [BakkController::class, 'preview'])->name('bakk.berkas.preview');
});

Route::middleware(['role:bakk'])->group(function (): void {
    Route::get('/bakk', [BakkController::class, 'index'])->name('bakk');
    Route::get('/bakk/tanda-tangan', [BakkController::class, 'tandaTanganPage'])->name('bakk.tanda-tangan.page');
    Route::post('/bakk/profil', [BakkController::class, 'updateProfil'])->name('bakk.profil');
    Route::post('/bakk/tanda-tangan', [BakkController::class, 'tandaTangan'])->name('bakk.tanda-tangan');
    Route::post('/bakk/tanda-tangan/upload', [BakkController::class, 'uploadTandaTangan'])->name('bakk.tanda-tangan.upload');
    Route::post('/bakk/berkas/{berkas}/verifikasi', [BakkController::class, 'verifikasiBerkas'])->name('bakk.berkas.verifikasi');
    Route::post('/bakk/pengajuan/{pengajuan}', [BakkController::class, 'aksi'])->name('bakk.aksi');
});
