<?php

use App\Http\Controllers\BakkController;
use App\Http\Controllers\JurusanController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\UnitController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'portal')->name('portal');
Route::get('/mahasiswa', [MahasiswaController::class, 'index'])->name('mahasiswa');
Route::put('/mahasiswa/simulasi', [MahasiswaController::class, 'simulasi'])->name('mahasiswa.simulasi');
Route::post('/mahasiswa/cek-cuti', [MahasiswaController::class, 'cekCuti'])->name('mahasiswa.cek-cuti');
Route::delete('/mahasiswa/pengajuan/reset', [MahasiswaController::class, 'resetPengajuan'])->name('mahasiswa.reset-pengajuan');
Route::post('/mahasiswa/{pengajuan}/berkas', [MahasiswaController::class, 'upload'])->name('mahasiswa.berkas');
Route::post('/mahasiswa/aktif', [MahasiswaController::class, 'ajukanAktif'])->name('mahasiswa.aktif');
Route::get('/surat/{pengajuan}/{jenis}', [MahasiswaController::class, 'surat'])->whereIn('jenis', ['cuti','aktif'])->name('surat');
Route::get('/surat/{pengajuan}/cuti', [MahasiswaController::class, 'surat'])->defaults('jenis', 'cuti')->name('surat.cuti');
Route::get('/surat/{pengajuan}/aktif', [MahasiswaController::class, 'surat'])->defaults('jenis', 'aktif')->name('surat.aktif');
Route::get('/unit', [UnitController::class, 'index'])->name('unit');
Route::post('/unit/tunggakan', [UnitController::class, 'toggle'])->name('unit.toggle');
Route::get('/jurusan', [JurusanController::class, 'index'])->name('jurusan');
Route::get('/jurusan/tanda-tangan', [JurusanController::class, 'tandaTanganPage'])->name('jurusan.tanda-tangan.page');
Route::post('/jurusan/pengajuan/{pengajuan}', [JurusanController::class, 'aksi'])->name('jurusan.aksi');
Route::get('/jurusan/pengajuan/{pengajuan}/detail', [JurusanController::class, 'detail'])->name('jurusan.detail');
Route::post('/jurusan/tanda-tangan', [JurusanController::class, 'tandaTangan'])->name('jurusan.tanda-tangan');
Route::post('/jurusan/tanda-tangan/upload', [JurusanController::class, 'uploadTandaTangan'])->name('jurusan.tanda-tangan.upload');
Route::get('/bakk', [BakkController::class, 'index'])->name('bakk');
Route::get('/bakk/berkas/{berkas}/preview', [BakkController::class, 'preview'])->name('bakk.berkas.preview');
Route::post('/bakk/pengajuan/{pengajuan}', [BakkController::class, 'aksi'])->name('bakk.aksi');