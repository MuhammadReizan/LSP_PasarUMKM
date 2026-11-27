<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="flex min-h-screen flex-col">
    @php
        $user = auth()->user();
        $nav = [
            ['Beranda', 'home', 'home'],
            ['Produk', 'products.index', 'products.*'],
            ['Pengumuman', 'announcements.index', 'announcements.*'],
        ];
    @endphp

    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Lewati ke konten</a>

    {{-- Banner status akun pembeli yang belum diverifikasi --}}
    @if ($user && $user->isBuyer() && ! $user->isApproved())
        <div class="{{ $user->status->value === 'rejected' ? 'bg-rose-600' : 'bg-amber-400 text-amber-950' }} text-sm font-medium {{ $user->status->value === 'rejected' ? 'text-white' : '' }}">
            <div class="mx-auto flex max-w-7xl items-center justify-center gap-2 px-4 py-2 text-center">
                <x-icon :name="$user->status->value === 'rejected' ? 'x-circle' : 'clock'" class="size-4 shrink-0" />
                <span>
                    {{ $user->status->value === 'rejected' ? 'Pendaftaran akun Anda ditolak.' : 'Akun Anda sedang menunggu verifikasi admin — fitur belanja akan aktif setelah diterima.' }}
                    <a href="{{ route('account.status') }}" class="font-bold underline underline-offset-2">Lihat status</a>
                </span>
            </div>
        </div>
    @endif

    <header class="sticky top-0 z-40 border-b border-stone-200/70 bg-paper/85 backdrop-blur-lg" x-data="{ mobile: false }">
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="Beranda Pasar UMKM">@include('partials.logo')</a>

            <nav class="ml-6 hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
                @foreach ($nav as [$label, $route, $pattern])
                    <a href="{{ route($route) }}" @class([
                        'rounded-lg px-3 py-2 text-sm font-semibold transition',
                        'text-brand-700 bg-brand-50' => request()->routeIs($pattern),
                        'text-stone-600 hover:text-ink hover:bg-stone-100' => ! request()->routeIs($pattern),
                    ])>{{ $label }}</a>
                @endforeach
            </nav>

            <form action="{{ route('products.index') }}" method="GET" class="ml-auto hidden max-w-xs flex-1 lg:block" data-no-loading role="search">
                <label class="relative block">
                    <span class="sr-only">Cari produk</span>
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kopi, pempek, anyaman…"
                        class="w-full rounded-full border-stone-200 bg-white py-2 pr-4 pl-9 text-sm shadow-xs focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                </label>
            </form>

            <div class="ml-auto flex items-center gap-1 lg:ml-2">
                @auth
                    @if ($user->isBuyer() && $user->isApproved())
                        <a href="{{ route('cart.index') }}" class="btn-icon relative" aria-label="Keranjang"
                            x-data="{ count: {{ $cartCount ?? 0 }} }" @cart-updated.window="count = $event.detail">
                            <x-icon name="cart" class="size-5" />
                            <span x-show="count > 0" x-text="count" x-cloak
                                class="absolute -top-0.5 -right-0.5 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-brand-600 px-1 text-[10px] font-bold text-white ring-2 ring-white"></span>
                        </a>
                    @endif

                    @include('partials.notification-bell')

                    <div class="relative ml-1" x-data="{ open: false }" @keydown.escape.window="open = false">
                        <button @click="open = !open" class="flex items-center gap-2 rounded-full p-0.5 pr-2 transition hover:bg-stone-100" aria-label="Menu akun">
                            @if ($user->avatarUrl())
                                <img src="{{ $user->avatarUrl() }}" class="size-8 rounded-full object-cover" alt="">
                            @else
                                <span class="flex size-8 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">{{ $user->initials() }}</span>
                            @endif
                            <x-icon name="chevron-down" class="hidden size-4 text-stone-400 sm:block" />
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false" x-transition
                            class="absolute right-0 z-50 mt-2 w-60 overflow-hidden rounded-2xl border border-stone-200 bg-white p-1.5 shadow-lift">
                            <div class="px-3 py-2.5">
                                <p class="truncate text-sm font-bold">{{ $user->name }}</p>
                                <p class="truncate text-xs text-stone-500">{{ $user->email }}</p>
                            </div>
                            <div class="my-1 h-px bg-stone-100"></div>
                            @if ($user->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-stone-50"><x-icon name="dashboard" class="size-4 text-stone-400" /> Dashboard Admin</a>
                            @else
                                @if ($user->isApproved())
                                    <a href="{{ route('orders.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-stone-50"><x-icon name="receipt" class="size-4 text-stone-400" /> Pesanan Saya</a>
                                @endif
                                <a href="{{ route('account.status') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-stone-50"><x-icon name="shield" class="size-4 text-stone-400" /> Status Akun</a>
                            @endif
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-stone-50"><x-icon name="user" class="size-4 text-stone-400" /> Profil Saya</a>
                            <div class="my-1 h-px bg-stone-100"></div>
                            <form method="POST" action="{{ route('logout') }}" data-no-loading>
                                @csrf
                                <button class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50"><x-icon name="logout" class="size-4" /> Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost hidden sm:inline-flex">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Daftar</a>
                @endauth

                <button class="btn-icon md:hidden" @click="mobile = !mobile" aria-label="Buka menu"><x-icon name="menu" /></button>
            </div>
        </div>

        {{-- Menu mobile --}}
        <div x-show="mobile" x-collapse x-cloak class="border-t border-stone-200 bg-white md:hidden">
            <div class="space-y-1 px-4 py-3">
                <form action="{{ route('products.index') }}" method="GET" class="mb-2" data-no-loading>
                    <input type="search" name="q" placeholder="Cari produk…" class="input">
                </form>
                @foreach ($nav as [$label, $route, $pattern])
                    <a href="{{ route($route) }}" class="block rounded-lg px-3 py-2 text-sm font-semibold {{ request()->routeIs($pattern) ? 'bg-brand-50 text-brand-700' : 'text-stone-700' }}">{{ $label }}</a>
                @endforeach
                @guest
                    <a href="{{ route('registration.check') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-stone-700">Cek Status Pendaftaran</a>
                    <a href="{{ route('login') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-stone-700">Masuk</a>
                @endguest
            </div>
        </div>
    </header>

    <main id="konten" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="mt-20 bg-brand-950 text-white/70">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-2 lg:grid-cols-4 lg:px-8">
            <div class="lg:col-span-2">
                @include('partials.logo', ['dark' => true])
                <p class="mt-4 max-w-sm text-sm leading-relaxed">
                    {{ config('umkm.store.tagline') }}. Kami menghubungkan pembeli dengan ratusan pelaku UMKM — setiap transaksi diverifikasi admin untuk menjamin keamanan.
                </p>
                <div class="mt-5 flex flex-wrap gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5"><x-icon name="shield" class="size-3.5" /> Transaksi terverifikasi</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5"><x-icon name="leaf" class="size-3.5" /> 100% produk lokal</span>
                </div>
            </div>
            <div>
                <p class="text-sm font-bold text-white">Jelajahi</p>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('products.index') }}" class="hover:text-white">Katalog Produk</a></li>
                    <li><a href="{{ route('announcements.index') }}" class="hover:text-white">Pengumuman</a></li>
                    <li><a href="{{ route('registration.check') }}" class="hover:text-white">Cek Status Pendaftaran</a></li>
                    <li><a href="{{ route('register') }}" class="hover:text-white">Daftar Akun</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-bold text-white">Hubungi Kami</p>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li class="flex gap-2"><x-icon name="map-pin" class="mt-0.5 size-4 shrink-0" /> {{ config('umkm.store.address') }}</li>
                    <li class="flex gap-2"><x-icon name="phone" class="mt-0.5 size-4 shrink-0" /> {{ config('umkm.store.phone') }}</li>
                    <li class="flex gap-2"><x-icon name="mail" class="mt-0.5 size-4 shrink-0" /> {{ config('umkm.store.email') }}</li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <p class="mx-auto max-w-7xl px-4 py-5 text-xs sm:px-6 lg:px-8">© {{ date('Y') }} {{ config('app.name') }} · Dibangun dengan Laravel {{ app()->version() }} & Tailwind CSS</p>
        </div>
    </footer>
</body>
</html>
