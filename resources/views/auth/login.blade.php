@extends('layouts.app')
@section('title', 'Masuk SIAKAD')
@section('body')
<main class="mx-auto flex min-h-screen max-w-5xl items-center px-6 py-12">
    <div class="grid w-full gap-8 lg:grid-cols-[1.1fr_0.9fr]">
        <section class="soft rounded-3xl border border-gray-200 bg-white p-8">
            <div class="mb-6 flex items-center justify-between">
                <a href="{{ route('portal') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#043622] font-bold text-white">S</span>
                    <span class="text-sm font-bold text-gray-900">SIAKAD · Portal Masuk</span>
                </a>
                <a href="{{ route('portal') }}" class="text-xs font-semibold text-gray-500 hover:text-gray-800">← Portal</a>
            </div>

            <h1 class="text-2xl font-extrabold text-gray-900">Masuk ke Dashboard Layanan</h1>
            <p class="mt-2 text-sm text-gray-500">Gunakan akun sesuai peran (Mahasiswa, Unit, Keuangan, Jurusan/DPA, atau BAKK).</p>

            @if ($errors->any())
                <div class="mt-5 rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="mt-6 space-y-4">
                @csrf
                <label class="block text-xs font-semibold text-gray-600">
                    Email
                    <input id="loginEmail" type="email" name="email" value="{{ old('email') }}" required autofocus class="mt-1.5 w-full rounded-xl border border-gray-200 p-3.5 text-sm outline-none focus:border-[#0a4d33]" placeholder="email@siakad.ac.id">
                </label>
                <label class="block text-xs font-semibold text-gray-600">
                    Kata Sandi
                    <input id="loginPassword" type="password" name="password" required class="mt-1.5 w-full rounded-xl border border-gray-200 p-3.5 text-sm outline-none focus:border-[#0a4d33]" placeholder="••••••••">
                </label>
                <button class="w-full rounded-xl bg-[#0a4d33] p-3.5 text-sm font-semibold text-white hover:bg-[#043622]">Masuk</button>
            </form>

            <p class="mt-6 text-center text-xs text-gray-500">
                Mahasiswa baru?
                <a href="{{ route('register') }}" class="font-bold text-[#0a4d33] underline">Daftar Akun Mahasiswa</a>
            </p>
        </section>

        <section class="soft rounded-3xl border border-gray-200 bg-white p-8">
            <h2 class="font-bold text-gray-900">Akun Demo Tersedia</h2>
            <p class="mt-1 text-xs text-gray-500">Kata sandi seluruh akun demo: <code class="rounded bg-gray-100 px-1.5 py-0.5 font-semibold">password</code>. Klik untuk isi otomatis:</p>
            <div class="mt-5 space-y-2.5">
                @foreach ($demoAccounts as $acc)
                    <button
                        type="button"
                        onclick="fillDemo('{{ $acc['email'] }}')"
                        class="flex w-full items-center justify-between rounded-2xl border p-3.5 text-left transition {{ $role === $acc['role'] ? 'border-[#0a4d33] bg-[#eef4ef]' : 'border-gray-200 hover:border-[#0a4d33]/40' }}"
                    >
                        <div>
                            <p class="text-xs font-bold text-gray-900">{{ $acc['label'] }}</p>
                            <p class="mt-0.5 text-[11px] text-gray-500">{{ $acc['email'] }}</p>
                        </div>
                        <span class="text-xs font-semibold text-[#0a4d33]">Pilih →</span>
                    </button>
                @endforeach
            </div>
        </section>
    </div>
</main>
@endsection
@push('scripts')
<script>
function fillDemo(email) {
    document.getElementById('loginEmail').value = email;
    document.getElementById('loginPassword').value = 'password';
}
</script>
@endpush
