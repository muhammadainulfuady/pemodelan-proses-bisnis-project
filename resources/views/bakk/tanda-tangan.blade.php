@extends('layouts.app')
@section('title', 'Tanda Tangan Kepala BAKK')
@section('body')
<x-shell :menu="[['Pengajuan', route('bakk')], ['Tanda Tangan', route('bakk.tanda-tangan.page')]]" section="Tanda Tangan Kepala BAKK" :identity="$pejabat?->nama_pejabat ?? 'Kepala BAKK'">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.18em] text-[#0a4d33]">SIAKAD · Kepala BAKK</p>
        <h2 class="mt-2 text-2xl font-extrabold">Identitas &amp; Tanda Tangan Kepala BAKK</h2>
        <p class="mt-2 text-sm text-gray-500">Identitas dan tanda tangan Kepala BAKK bersama Ketua Jurusan akan disematkan pada surat cuti dan aktif kuliah.</p>
    </div>

    @if (session('success'))
        <div class="rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    <x-signature-manager
        :pejabat="$pejabat"
        :save-route="route('bakk.tanda-tangan')"
        :upload-route="route('bakk.tanda-tangan.upload')"
        :profil-route="route('bakk.profil')"
        title="Kelola tanda tangan Kepala BAKK"
    />
</x-shell>
@endsection
