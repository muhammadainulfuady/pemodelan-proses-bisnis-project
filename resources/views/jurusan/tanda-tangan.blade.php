@extends('layouts.app')
@section('title', 'Tanda Tangan Jurusan')
@section('body')
<x-shell :menu="[['Pengajuan', route('jurusan')], ['Tanda Tangan', route('jurusan.tanda-tangan.page')]]" section="Tanda Tangan" :identity="$pejabat?->nama_pejabat ?? 'Dosen / Pejabat Jurusan'">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.18em] text-[#0a4d33]">SIAKAD · Jurusan / Prodi</p>
        <h2 class="mt-2 text-2xl font-extrabold">Identitas &amp; Tanda Tangan Jurusan</h2>
        <p class="mt-2 text-sm text-gray-500">Data pejabat dan tanda tangan tersimpan akan digunakan bersama Kepala BAKK pada surat cuti dan aktif kuliah.</p>
    </div>

    @if (session('success'))
        <div class="rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    <x-signature-manager
        :pejabat="$pejabat"
        :save-route="route('jurusan.tanda-tangan')"
        :upload-route="route('jurusan.tanda-tangan.upload')"
        :profil-route="route('jurusan.profil')"
        title="Kelola tanda tangan Ketua Program Studi / Jurusan"
    />
</x-shell>
@endsection
