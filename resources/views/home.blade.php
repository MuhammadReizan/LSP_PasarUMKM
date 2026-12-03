<x-layouts.app>
    {{-- ================= HERO ================= --}}
    <section class="border-b border-stone-200/70">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 pt-10 pb-14 sm:px-6 lg:grid-cols-12 lg:gap-12 lg:px-8 lg:pt-16 lg:pb-20">
            <div class="lg:col-span-6">
                <p class="text-sm font-semibold text-brand-700">{{ $stats['umkm'] }} UMKM dari Sumatera Selatan</p>

                <h1 class="mt-3 text-4xl leading-[1.1] font-extrabold tracking-tight text-ink sm:text-5xl lg:text-[3.4rem]">
                    Belanja produk lokal, langsung dari <span class="text-brand-600">pembuatnya</span>.
                </h1>

                <p class="mt-5 max-w-lg text-lg leading-relaxed text-stone-600">
                    Kopi Semendo, pempek kapal selam, hingga tas anyaman purun dibuat oleh pelaku usaha lokal. Setiap pesanan dan pembayaran diperiksa admin sebelum diproses.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('products.index') }}" class="btn btn-primary btn-lg">
                        Lihat Katalog <x-icon name="arrow-right" class="size-4.5" />
                    </a>
                    @guest
                        <a href="{{ route('register') }}" class="btn btn-outline btn-lg">Daftar Akun</a>
                    @endguest
                </div>

                <dl class="mt-10 grid max-w-md grid-cols-3 gap-6 border-t border-stone-200 pt-6">
                    <div>
                        <dt class="text-xs font-medium text-stone-500">Produk aktif</dt>
                        <dd class="mt-1 text-2xl font-extrabold tabular-nums">{{ $stats['products'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-stone-500">Pembeli terdaftar</dt>
                        <dd class="mt-1 text-2xl font-extrabold tabular-nums">{{ $stats['buyers'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-stone-500">Pesanan lunas</dt>
                        <dd class="mt-1 text-2xl font-extrabold tabular-nums">{{ $stats['orders'] }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Kolase foto produk --}}
            <figure class="lg:col-span-6">
                <div class="grid h-80 grid-cols-5 grid-rows-2 gap-3 sm:h-[28rem]">
                    <div class="col-span-3 row-span-2 overflow-hidden rounded-2xl bg-stone-200">
                        <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?w=900&h=1200&fit=crop&q=80" alt="Lapak sayur dan hasil bumi" class="size-full object-cover">
                    </div>
                    <div class="col-span-2 overflow-hidden rounded-2xl bg-stone-200">
                        <img src="https://images.unsplash.com/photo-1590874103328-eac38a683ce7?w=600&h=600&fit=crop&q=80" alt="Tas anyaman purun" class="size-full object-cover">
                    </div>
                    <div class="col-span-2 overflow-hidden rounded-2xl bg-stone-200">
                        <img src="https://images.unsplash.com/photo-1447933601403-0c6688de566e?w=600&h=600&fit=crop&q=80" alt="Biji kopi robusta" class="size-full object-cover">
                    </div>
                </div>
                <figcaption class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-stone-600">
                    <span class="inline-flex items-center gap-1.5"><x-icon name="truck" class="size-4 text-stone-400" /> Gratis ongkir mulai {{ rupiah(config('umkm.shipping.free_min')) }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="shield" class="size-4 text-stone-400" /> Pembayaran dicek manual oleh admin</span>
                </figcaption>
            </figure>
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
                <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Produk Pilihan</h2>
                <p class="mt-1 text-stone-600">Produk unggulan pilihan admin dan produk terbaru dari mitra UMKM.</p>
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
                <h2 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Setiap pembelian menghidupi dapur & bengkel kerja UMKM</h2>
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
                <div class="relative aspect-video overflow-hidden rounded-2xl border border-white/10 bg-black"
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
                        <span class="absolute bottom-4 left-4 rounded-full bg-black/50 px-3 py-1.5 text-xs font-semibold">Putar video profil UMKM</span>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= TERLARIS ================= --}}
    <section class="mx-auto mt-20 max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Produk Terlaris</h2>
            <p class="mt-1 text-stone-600">Berdasarkan jumlah terjual sepanjang waktu.</p>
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
                    <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Pengumuman</h2>
                    <p class="mt-1 text-stone-600">Promo dan informasi terbaru dari admin.</p>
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
            <div class="relative overflow-hidden rounded-2xl bg-brand-700 px-8 py-10 text-white sm:px-12">
                <div class="relative flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
                    <div>
                        <h2 class="text-2xl font-extrabold sm:text-3xl">Siap mendukung UMKM lokal?</h2>
                        <p class="mt-2 text-white/85">Daftar sekarang, gratis. Sudah mendaftar? Cek status verifikasi akun Anda.</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('register') }}" class="btn btn-lg bg-white text-brand-800 hover:bg-brand-50">Daftar Akun</a>
                        <a href="{{ route('registration.check') }}" class="btn btn-lg border border-white/40 text-white hover:bg-white/10">Cek Status</a>
                    </div>
                </div>
            </div>
        </section>
    @endguest
</x-layouts.app>
