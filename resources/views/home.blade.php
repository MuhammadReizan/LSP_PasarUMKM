<x-layouts.app>
    {{-- ================= HERO ================= --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(60rem_30rem_at_80%_-10%,var(--color-brand-100),transparent),radial-gradient(40rem_20rem_at_0%_100%,var(--color-accent-50),transparent)]"></div>

        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 pt-10 pb-16 sm:px-6 lg:grid-cols-12 lg:px-8 lg:pt-16 lg:pb-24">
            <div class="animate-fade-up lg:col-span-6">
                <span class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-white px-3 py-1 text-xs font-semibold text-brand-700 shadow-xs">
                    <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-brand-400 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-brand-500"></span></span>
                    {{ $stats['umkm'] }} UMKM lokal sudah bergabung
                </span>

                <h1 class="mt-5 text-4xl leading-[1.08] font-extrabold tracking-tight text-ink sm:text-5xl lg:text-[3.6rem]">
                    Belanja produk lokal,<br>
                    <span class="relative whitespace-nowrap text-brand-600">
                        langsung dari UMKM
                        <svg class="absolute -bottom-2 left-0 w-full text-accent-400" viewBox="0 0 300 12" fill="none" preserveAspectRatio="none"><path d="M2 9C60 3 140 2 298 7" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>
                    </span>
                </h1>

                <p class="mt-6 max-w-lg text-lg leading-relaxed text-stone-600">
                    Kopi Semendo, pempek kapal selam, hingga tas anyaman purun — semua dibuat tangan oleh pelaku usaha lokal. Setiap pesanan & pembayaran diverifikasi admin agar transaksi aman.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('products.index') }}" class="btn btn-primary btn-lg">
                        Jelajahi Produk <x-icon name="arrow-right" class="size-4.5" />
                    </a>
                    @guest
                        <a href="{{ route('register') }}" class="btn btn-outline btn-lg">Daftar Gratis</a>
                    @endguest
                </div>

                <dl class="mt-10 grid max-w-md grid-cols-3 gap-6 border-t border-stone-200 pt-6">
                    <div>
                        <dt class="text-xs font-medium text-stone-500">Produk</dt>
                        <dd class="mt-1 text-2xl font-extrabold">{{ $stats['products'] }}+</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-stone-500">Pembeli aktif</dt>
                        <dd class="mt-1 text-2xl font-extrabold">{{ $stats['buyers'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-stone-500">Transaksi sukses</dt>
                        <dd class="mt-1 text-2xl font-extrabold">{{ $stats['orders'] }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Kolase gambar --}}
            <div class="relative lg:col-span-6">
                <div class="grid grid-cols-5 grid-rows-6 gap-3 sm:gap-4" style="height: 30rem">
                    <div class="col-span-3 row-span-6 overflow-hidden rounded-3xl shadow-lift">
                        <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?w=900&h=1200&fit=crop&q=80" alt="Pasar produk lokal" class="size-full object-cover">
                    </div>
                    <div class="col-span-2 row-span-3 overflow-hidden rounded-3xl shadow-soft">
                        <img src="https://images.unsplash.com/photo-1590874103328-eac38a683ce7?w=600&h=600&fit=crop&q=80" alt="Tas anyaman" class="size-full object-cover">
                    </div>
                    <div class="col-span-2 row-span-3 overflow-hidden rounded-3xl shadow-soft">
                        <img src="https://images.unsplash.com/photo-1447933601403-0c6688de566e?w=600&h=600&fit=crop&q=80" alt="Biji kopi" class="size-full object-cover">
                    </div>
                </div>

                <div class="absolute -bottom-5 -left-3 flex items-center gap-3 rounded-2xl border border-stone-100 bg-white p-3 pr-5 shadow-lift sm:-left-6">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600"><x-icon name="shield" class="size-5" /></span>
                    <div>
                        <p class="text-sm font-bold">Pembayaran terverifikasi</p>
                        <p class="text-xs text-stone-500">Dicek manual oleh admin</p>
                    </div>
                </div>
                <div class="absolute top-6 -right-2 hidden items-center gap-2 rounded-2xl bg-ink px-4 py-2.5 text-white shadow-lift sm:flex">
                    <x-icon name="truck" class="size-4.5 text-accent-400" />
                    <span class="text-xs font-semibold">Gratis ongkir min. {{ rupiah(config('umkm.shipping.free_min')) }}</span>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= KATEGORI ================= --}}
    <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($categories as $category)
                <a href="{{ route('products.index', ['kategori' => $category->slug]) }}"
                    class="group flex items-center gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-soft">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-paper text-2xl transition group-hover:scale-110">{{ $category->icon }}</span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-bold">{{ $category->name }}</span>
                        <span class="text-xs text-stone-500">{{ $category->products_count }} produk</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ================= PRODUK UNGGULAN ================= --}}
    <section class="mx-auto mt-20 max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold tracking-wide text-accent-600 uppercase">Pilihan Kurator</p>
                <h2 class="mt-1 text-3xl font-extrabold tracking-tight">Produk Unggulan</h2>
            </div>
            <a href="{{ route('products.index') }}" class="btn btn-ghost hidden sm:inline-flex">Lihat semua <x-icon name="arrow-right" class="size-4" /></a>
        </div>

        <div class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
            @forelse ($featured as $product)
                <x-product-card :product="$product" />
            @empty
                <x-empty-state class="col-span-full" title="Belum ada produk unggulan" />
            @endforelse
        </div>
    </section>

    {{-- ================= VIDEO & CARA BELANJA ================= --}}
    <section class="mt-24 bg-brand-950 py-20 text-white">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <p class="text-sm font-bold tracking-wide text-accent-400 uppercase">Kisah di balik produk</p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">Setiap pembelian menghidupi dapur & bengkel kerja UMKM</h2>
                <p class="mt-4 text-white/70">Lihat bagaimana produk lokal dibuat dengan tangan, lalu ikuti 4 langkah mudah untuk mulai berbelanja.</p>

                <ol class="mt-8 space-y-5">
                    @foreach ([
                        ['user-check', 'Daftar & tunggu verifikasi', 'Isi data diri. Admin memverifikasi akun Anda maksimal 1×24 jam.'],
                        ['cart', 'Pesan produk favorit', 'Masukkan ke keranjang dan checkout. Admin mengecek stok pesanan.'],
                        ['wallet', 'Transfer & konfirmasi', 'Bayar ke rekening resmi lalu unggah bukti transfer.'],
                        ['truck', 'Pesanan dikirim', 'Pantau status pesanan secara real-time hingga tiba di rumah.'],
                    ] as $i => [$icon, $title, $desc])
                        <li class="flex gap-4">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/10 text-accent-400">
                                <x-icon :name="$icon" class="size-5" />
                            </span>
                            <div>
                                <p class="font-bold"><span class="text-white/40">0{{ $i + 1 }}.</span> {{ $title }}</p>
                                <p class="mt-0.5 text-sm text-white/60">{{ $desc }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="relative">
                <div class="absolute -inset-4 -z-0 rounded-[2rem] bg-gradient-to-tr from-accent-500/30 to-brand-400/20 blur-2xl"></div>
                <div class="relative aspect-video overflow-hidden rounded-3xl border border-white/10 bg-black shadow-2xl"
                    x-data="{ play: false }">
                    <template x-if="play">
                        <iframe src="{{ youtube_embed(config('umkm.hero_video')) }}&autoplay=1" class="size-full" title="Video profil UMKM"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </template>
                    <button x-show="!play" @click="play = true" class="group absolute inset-0 flex items-center justify-center" aria-label="Putar video">
                        <img src="https://images.unsplash.com/photo-1488459716781-31db52582fe9?w=1200&h=700&fit=crop&q=80" alt="" class="absolute inset-0 size-full object-cover opacity-70 transition group-hover:opacity-60">
                        <span class="relative flex size-20 items-center justify-center rounded-full bg-white text-brand-700 shadow-2xl transition group-hover:scale-110">
                            <x-icon name="play" class="ml-1 size-8" />
                        </span>
                        <span class="absolute bottom-4 left-4 rounded-full bg-black/50 px-3 py-1.5 text-xs font-semibold backdrop-blur">▶ Tonton video profil UMKM</span>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= TERLARIS ================= --}}
    <section class="mx-auto mt-20 max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <p class="text-sm font-bold tracking-wide text-accent-600 uppercase">Paling diminati</p>
            <h2 class="mt-1 text-3xl font-extrabold tracking-tight">Produk Terlaris</h2>
        </div>
        <div class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
            @foreach ($bestSellers as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </section>

    {{-- ================= PENGUMUMAN ================= --}}
    @if ($announcements->isNotEmpty())
        <section class="mx-auto mt-20 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-8 flex items-end justify-between">
                <div>
                    <p class="text-sm font-bold tracking-wide text-accent-600 uppercase">Kabar terbaru</p>
                    <h2 class="mt-1 text-3xl font-extrabold tracking-tight">Pengumuman</h2>
                </div>
                <a href="{{ route('announcements.index') }}" class="btn btn-ghost">Semua <x-icon name="arrow-right" class="size-4" /></a>
            </div>
            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($announcements as $announcement)
                    @include('announcements._card', ['announcement' => $announcement])
                @endforeach
            </div>
        </section>
    @endif

    {{-- ================= CTA ================= --}}
    @guest
        <section class="mx-auto mt-20 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="relative overflow-hidden rounded-3xl bg-accent-500 px-8 py-12 text-white sm:px-12">
                <div class="absolute -top-20 -right-20 size-72 rounded-full bg-white/10"></div>
                <div class="absolute -right-10 -bottom-24 size-56 rounded-full bg-white/10"></div>
                <div class="relative flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
                    <div>
                        <h2 class="text-2xl font-extrabold sm:text-3xl">Siap mendukung UMKM lokal?</h2>
                        <p class="mt-2 text-white/85">Daftar sekarang, gratis. Sudah mendaftar? Cek status verifikasi akun Anda.</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('register') }}" class="btn btn-lg bg-white text-accent-700 hover:bg-accent-50">Daftar Akun</a>
                        <a href="{{ route('registration.check') }}" class="btn btn-lg border border-white/40 text-white hover:bg-white/10">Cek Status</a>
                    </div>
                </div>
            </div>
        </section>
    @endguest
</x-layouts.app>
