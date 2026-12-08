<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIAKAD UTM - Layanan Cuti Kuliah')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased font-sans">
@auth
    @php
        $user = auth()->user();
        $unreadNotifs = $user->notifikasis()->where('dibaca', false)->latest()->limit(6)->get();
        $unreadCount = $unreadNotifs->count();

        $navItems = match ($user->role) {
            'mahasiswa' => [
                ['label' => 'Dashboard', 'route' => 'mahasiswa.dashboard', 'pattern' => 'mahasiswa.dashboard', 'icon' => 'home'],
                ['label' => 'Pengajuan Cuti', 'route' => 'mahasiswa.pengajuan.create', 'pattern' => 'mahasiswa.pengajuan.*', 'icon' => 'file-plus'],
                ['label' => 'Aktif Kembali', 'route' => 'mahasiswa.aktif-kembali.index', 'pattern' => 'mahasiswa.aktif-kembali.*', 'icon' => 'refresh'],
                ['label' => 'KRS Online', 'route' => 'mahasiswa.krs.index', 'pattern' => 'mahasiswa.krs.*', 'icon' => 'book-open'],
            ],
            'pimpinan_akademik', 'dpa', 'kaprodi', 'dekan' => [
                ['label' => 'Persetujuan Cuti', 'route' => 'akademik.dashboard', 'pattern' => 'akademik.*', 'icon' => 'clipboard-check'],
            ],
            'kepala_bakk' => [
                ['label' => 'Pengesahan TTE', 'route' => 'bakk.dashboard', 'pattern' => 'bakk.*', 'icon' => 'shield-check'],
            ],
            'admin_siakad' => [
                ['label' => 'Monitoring Cuti', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard|admin.pengajuan.*', 'icon' => 'home'],
                ['label' => 'Tanggungan Unit', 'route' => 'admin.tanggungan.index', 'pattern' => 'admin.tanggungan.*', 'icon' => 'building'],
                ['label' => 'Data Mahasiswa', 'route' => 'admin.mahasiswa.index', 'pattern' => 'admin.mahasiswa.*', 'icon' => 'users'],
                ['label' => 'Simulator Bank Mitra', 'route' => 'admin.payment-simulator.index', 'pattern' => 'admin.payment-simulator.*', 'icon' => 'credit-card'],
            ],
            default => [],
        };
    @endphp

    <div class="min-h-screen flex" x-data="{ sidebarOpen: false }">
        {{-- Mobile backdrop --}}
        <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 bg-slate-900/40 z-30 lg:hidden" style="display: none;"></div>

        {{-- Sidebar --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-40 w-72 bg-white border-r border-slate-200 flex flex-col transition-transform duration-150 lg:translate-x-0 lg:static lg:inset-auto shrink-0">
            <div class="h-16 px-6 flex items-center justify-between border-b border-slate-200">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-blue-700 text-white flex items-center justify-center text-xs font-bold tracking-wide">
                        UTM
                    </div>
                    <div class="leading-tight">
                        <div class="text-sm font-bold text-slate-900">SIAKAD Cuti</div>
                        <div class="text-xs text-slate-500">Universitas Trunojoyo Madura</div>
                    </div>
                </a>
                <button @click="sidebarOpen = false" type="button" class="lg:hidden p-1.5 text-slate-500 hover:text-slate-800">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70">
                <div class="text-sm font-medium text-slate-900 truncate">{{ $user->name }}</div>
                <div class="text-xs text-slate-500 truncate mt-1">{{ $user->roleLabel() }}</div>
            </div>

            <nav class="flex-1 px-4 py-5 space-y-1.5 overflow-y-auto">
                @foreach($navItems as $item)
                    @php
                        $patterns = explode('|', $item['pattern']);
                        $isActive = collect($patterns)->contains(fn ($p) => request()->routeIs($p));
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition {{ $isActive ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        <x-icon :name="$item['icon']" class="w-4 h-4 shrink-0 {{ $isActive ? 'text-blue-700' : 'text-slate-400' }}" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="p-4 border-t border-slate-200">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition cursor-pointer">
                        <x-icon name="log-out" class="w-4 h-4 text-slate-400" />
                        <span>Halaman Pilih Peran</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content area --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-20 h-16 bg-white border-b border-slate-200 px-6 lg:px-10 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="sidebarOpen = true" type="button" class="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100">
                        <x-icon name="menu" class="w-5 h-5" />
                    </button>
                    <h1 class="text-base font-semibold text-slate-900 truncate">@yield('page_title', 'Portal Layanan Cuti Kuliah')</h1>
                </div>

                <div class="flex items-center gap-3">
                    {{-- 1-Klik Ganti Peran Dropdown --}}
                    @if(isset($switcherAccounts) && $switcherAccounts->isNotEmpty())
                        <div class="relative" x-data="{ openRole: false }">
                            <button @click="openRole = !openRole" type="button"
                                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 transition cursor-pointer">
                                <x-icon name="users" class="w-4 h-4 text-blue-700" />
                                <span class="hidden sm:inline">Ganti Peran</span>
                                <span class="text-slate-400">|</span>
                                <span class="font-semibold text-slate-900 max-w-[130px] truncate">{{ $user->roleLabel() }}</span>
                            </button>

                            <div x-show="openRole" @click.away="openRole = false"
                                 class="absolute right-0 mt-2 w-80 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden z-40"
                                 style="display: none;">
                                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200">
                                    <p class="text-xs font-semibold text-slate-800">Pindah Peran (1-Klik)</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Langsung berpindah akun tanpa login ulang.</p>
                                </div>
                                <div class="max-h-96 overflow-y-auto divide-y divide-slate-100">
                                    @foreach($switcherAccounts as $acc)
                                        <form method="POST" action="{{ route('switch-role', $acc) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="w-full text-left px-4 py-2.5 hover:bg-slate-50 transition flex items-center justify-between gap-2 cursor-pointer {{ $acc->id === $user->id ? 'bg-blue-50/70' : '' }}">
                                                <div class="min-w-0">
                                                    <div class="text-xs font-medium text-slate-900 truncate">{{ $acc->name }}</div>
                                                    <div class="text-[11px] text-slate-500 truncate">{{ $acc->roleLabel() }}</div>
                                                </div>
                                                @if($acc->id === $user->id)
                                                    <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-700 text-[10px] font-semibold shrink-0">Aktif</span>
                                                @endif
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Notifications dropdown --}}
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" type="button" class="relative p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition cursor-pointer" aria-label="Notifikasi">
                            <x-icon name="bell" class="w-5 h-5" />
                            @if($unreadCount > 0)
                                <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-blue-700"></span>
                            @endif
                        </button>

                        <div x-show="open" @click.away="open = false" class="absolute right-0 mt-2 w-80 sm:w-96 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden z-30" style="display: none;">
                            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-700">Notifikasi ({{ $unreadCount }})</span>
                                @if($unreadCount > 0)
                                    <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                                        @csrf
                                        <button type="submit" class="text-xs font-medium text-blue-700 hover:underline cursor-pointer">Tandai dibaca</button>
                                    </form>
                                @endif
                            </div>
                            <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                                @forelse($unreadNotifs as $notif)
                                    <div class="p-4 hover:bg-slate-50">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="text-xs font-semibold text-slate-900">{{ $notif->judul }}</p>
                                            <form method="POST" action="{{ route('notifikasi.baca', $notif) }}">
                                                @csrf
                                                <button type="submit" class="text-[11px] text-slate-400 hover:text-slate-700 cursor-pointer">Tutup</button>
                                            </form>
                                        </div>
                                        <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">{{ $notif->pesan }}</p>
                                        <p class="text-[11px] text-slate-400 mt-1.5">{{ $notif->created_at->diffForHumans() }}</p>
                                    </div>
                                @empty
                                    <div class="p-6 text-center text-xs text-slate-500">Tidak ada notifikasi baru.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-6 py-8 lg:px-10 lg:py-9 max-w-7xl w-full mx-auto space-y-8">
                @if(session('success'))
                    <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
                        <x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
                        <x-icon name="alert-circle" class="w-5 h-5 text-red-600 shrink-0 mt-0.5" />
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
                        <div class="flex items-center gap-2 font-semibold">
                            <x-icon name="alert-circle" class="w-5 h-5 text-red-600" />
                            <span>Terdapat kesalahan pada data yang dikirimkan:</span>
                        </div>
                        <ul class="list-disc list-inside mt-2 space-y-1 text-xs">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
@else
    <main class="min-h-screen flex flex-col">
        @yield('content')
    </main>
@endauth
</body>
</html>
