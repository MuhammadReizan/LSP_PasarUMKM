<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="bg-[#f5f4f0]" x-data="{ sidebar: false }">
    @php
        $menu = [
            'Utama' => [
                ['Dashboard', 'admin.dashboard', 'admin.dashboard', 'dashboard', null],
            ],
            'Verifikasi' => [
                ['Pendaftaran Akun', 'admin.registrations.index', 'admin.registrations.*', 'user-check', 'registrations'],
                ['Pesanan', 'admin.orders.index', 'admin.orders.*', 'receipt', 'orders'],
                ['Pembayaran', 'admin.payments.index', 'admin.payments.*', 'wallet', 'payments'],
            ],
            'Kelola Konten' => [
                ['Produk', 'admin.products.index', 'admin.products.*', 'package', null],
                ['Kategori', 'admin.categories.index', 'admin.categories.*', 'tag', null],
                ['Pengumuman', 'admin.announcements.index', 'admin.announcements.*', 'megaphone', null],
            ],
            'Sistem' => [
                ['Monitoring & Alert', 'admin.system.index', 'admin.system.*', 'activity', 'alerts'],
            ],
        ];
    @endphp

    {{-- Overlay mobile --}}
    <div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-40 bg-ink/40 backdrop-blur-sm lg:hidden"></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-50 flex w-68 -translate-x-full flex-col bg-brand-950 text-white/70 transition-transform duration-300 lg:translate-x-0"
        :class="sidebar && 'translate-x-0'" x-data="notifier('{{ route('notifications.poll') }}', 20000, true)">
        <div class="flex h-16 items-center justify-between px-5">
            <a href="{{ route('admin.dashboard') }}">@include('partials.logo', ['dark' => true])</a>
            <button class="btn-icon text-white/60 hover:bg-white/10 hover:text-white lg:hidden" @click="sidebar = false"><x-icon name="x" /></button>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
            @foreach ($menu as $group => $items)
                <div>
                    <p class="mb-2 px-3 text-[11px] font-bold tracking-wider text-white/35 uppercase">{{ $group }}</p>
                    <div class="space-y-0.5">
                        @foreach ($items as [$label, $route, $pattern, $icon, $badge])
                            <a href="{{ route($route) }}" @class([
                                'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                                'bg-white/10 text-white' => request()->routeIs($pattern),
                                'hover:bg-white/5 hover:text-white' => ! request()->routeIs($pattern),
                            ])>
                                <x-icon :name="$icon" class="size-[18px] {{ request()->routeIs($pattern) ? 'text-accent-400' : 'text-white/45 group-hover:text-white/80' }}" />
                                <span class="flex-1">{{ $label }}</span>
                                @if ($badge)
                                    <span x-show="badges.{{ $badge }} > 0" x-cloak x-text="badges.{{ $badge }}"
                                        class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $badge === 'alerts' ? 'bg-rose-500 text-white' : 'bg-accent-500 text-white' }}"></span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-3">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-white/5 hover:text-white">
                <x-icon name="external" class="size-[18px] text-white/45" /> Lihat Toko
            </a>
        </div>
    </aside>

    <div class="lg:pl-68">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-stone-200 bg-white/85 px-4 backdrop-blur-lg sm:px-6">
            <button class="btn-icon lg:hidden" @click="sidebar = true" aria-label="Buka menu"><x-icon name="menu" /></button>

            <div class="min-w-0 flex-1">
                @isset($breadcrumb)
                    <div class="flex items-center gap-1.5 truncate text-sm text-stone-500">{{ $breadcrumb }}</div>
                @else
                    <p class="truncate text-sm font-semibold text-stone-700">{{ $title ?? 'Dashboard' }}</p>
                @endisset
            </div>

            @include('partials.notification-bell')

            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open" class="flex items-center gap-2.5 rounded-xl p-1 pr-2 hover:bg-stone-100">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-brand-600 text-xs font-bold text-white">{{ auth()->user()->initials() }}</span>
                    <span class="hidden text-left sm:block">
                        <span class="block text-sm leading-tight font-semibold">{{ auth()->user()->name }}</span>
                        <span class="block text-[11px] text-stone-500">Administrator</span>
                    </span>
                    <x-icon name="chevron-down" class="size-4 text-stone-400" />
                </button>
                <div x-show="open" x-cloak @click.outside="open = false" x-transition class="absolute right-0 z-50 mt-2 w-52 rounded-2xl border border-stone-200 bg-white p-1.5 shadow-lift">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-stone-50"><x-icon name="user" class="size-4 text-stone-400" /> Profil</a>
                    <form method="POST" action="{{ route('logout') }}" data-no-loading>
                        @csrf
                        <button class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50"><x-icon name="logout" class="size-4" /> Keluar</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:py-8">
            {{ $slot }}
        </main>
    </div>
</body>
</html>
