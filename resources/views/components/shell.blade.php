<div class="min-h-screen md:flex">
    <aside class="flex w-full flex-col bg-[#043622] px-5 py-8 text-white md:fixed md:inset-y-0 md:w-64">
        <a href="/" class="mb-12 flex items-center gap-3 px-2">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 font-bold">S</span>
            <span>
                <span class="block text-sm font-bold">SIAKAD</span>
                <span class="text-xs text-white/55">Layanan akademik</span>
            </span>
        </a>
        <span class="mb-5 px-3 text-[10px] font-bold uppercase tracking-[.2em] text-white/45">Menu utama</span>
        <nav class="flex flex-col gap-3">
            @foreach($menu as $item)
                <a href="{{$item[1]}}" class="rounded-xl px-4 py-3.5 text-sm font-semibold transition {{request()->is(ltrim(parse_url($item[1], PHP_URL_PATH) ?? '', '/'))?'bg-white/15 text-white':'text-white/70 hover:bg-white/10 hover:text-white'}}">{{$item[0]}}</a>
            @endforeach
        </nav>
        <div class="mt-auto hidden rounded-2xl border border-white/10 p-4 text-xs leading-5 text-white/55 md:block">
            Portal layanan akademik<br>Universitas · SIAKAD
        </div>
    </aside>
    <div class="min-h-screen md:ml-64">
        <header class="flex min-h-[88px] flex-wrap items-center justify-between gap-4 border-b border-gray-200 bg-white px-6 py-4 sm:px-10">
            <div>
                <p class="text-xs font-medium text-gray-400">Ruang layanan / <span class="text-gray-600">{{$section}}</span></p>
                <h1 class="mt-1 text-base font-bold text-gray-900 sm:text-lg">{{$identity}}</h1>
            </div>
            <div class="flex items-center gap-3">
                @if(isset($headerAction)){{$headerAction}}@endif
                <a href="/" class="rounded-xl border border-gray-200 px-4 py-2.5 text-xs font-semibold text-gray-600 hover:bg-gray-50">Portal ↗</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <input type="hidden" name="role" value="{{ request()->segment(1) }}">
                    <button class="rounded-xl border border-red-200 px-4 py-2.5 text-xs font-semibold text-red-800 hover:bg-red-50">Keluar</button>
                </form>
            </div>
        </header>
        <main class="mx-auto max-w-7xl space-y-6 px-5 py-8 sm:px-9 sm:py-10">{{$slot}}</main>
    </div>
</div>
