<x-layouts.app :title="$product->name">
    @php
        $user = auth()->user();
        $canBuy = $user && $user->isBuyer() && $user->isApproved();
    @endphp

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <nav class="mb-6 flex items-center gap-1.5 overflow-hidden text-sm whitespace-nowrap text-stone-500">
            <a href="{{ route('home') }}" class="hover:text-ink">Beranda</a>
            <x-icon name="chevron-right" class="size-3.5 shrink-0" />
            <a href="{{ route('products.index') }}" class="hover:text-ink">Produk</a>
            <x-icon name="chevron-right" class="size-3.5 shrink-0" />
            <a href="{{ route('products.index', ['kategori' => $product->category->slug]) }}" class="hover:text-ink">{{ $product->category->name }}</a>
            <x-icon name="chevron-right" class="size-3.5 shrink-0" />
            <span class="truncate text-ink">{{ $product->name }}</span>
        </nav>

        <div class="grid gap-10 lg:grid-cols-2" x-data="{ tab: 'foto' }">
            {{-- ===== Media: foto & video ===== --}}
            <div>
                <div class="relative aspect-square overflow-hidden rounded-3xl border border-stone-200 bg-stone-100 shadow-soft">
                    <div x-show="tab === 'foto'" class="size-full">
                        @if ($product->imageUrl())
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-full object-cover">
                        @else
                            <div class="flex size-full items-center justify-center text-8xl">{{ $product->category->icon }}</div>
                        @endif
                    </div>
                    @if ($product->hasVideo())
                        <div x-show="tab === 'video'" x-cloak class="flex size-full items-center bg-black">
                            <template x-if="tab === 'video'">
                                <div class="size-full">
                                    @if ($product->video_path)
                                        <video src="{{ $product->videoUrl() }}" controls autoplay playsinline class="size-full object-contain" poster="{{ $product->imageUrl() }}">
                                            Browser Anda tidak mendukung pemutar video.
                                        </video>
                                    @else
                                        <iframe src="{{ $product->youtubeEmbed() }}&autoplay=1" class="size-full" title="Video {{ $product->name }}"
                                            allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                    @endif
                                </div>
                            </template>
                        </div>
                    @endif
                </div>

                @if ($product->hasVideo())
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <button @click="tab = 'foto'" class="flex items-center justify-center gap-2 rounded-xl border-2 px-4 py-3 text-sm font-semibold transition"
                            :class="tab === 'foto' ? 'border-brand-500 bg-brand-50 text-brand-800' : 'border-stone-200 bg-white text-stone-600 hover:border-stone-300'">
                            <x-icon name="image" class="size-4.5" /> Foto Produk
                        </button>
                        <button @click="tab = 'video'" class="flex items-center justify-center gap-2 rounded-xl border-2 px-4 py-3 text-sm font-semibold transition"
                            :class="tab === 'video' ? 'border-brand-500 bg-brand-50 text-brand-800' : 'border-stone-200 bg-white text-stone-600 hover:border-stone-300'">
                            <x-icon name="video" class="size-4.5" /> Video Produk
                        </button>
                    </div>
                @endif
            </div>

            {{-- ===== Informasi produk ===== --}}
            <div class="lg:py-2">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge color="brand">{{ $product->category->icon }} {{ $product->category->name }}</x-badge>
                    @if ($product->is_featured)
                        <x-badge color="accent">Unggulan</x-badge>
                    @endif
                </div>

                <h1 class="mt-4 text-3xl leading-tight font-extrabold tracking-tight sm:text-4xl">{{ $product->name }}</h1>

                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-stone-500">
                    <span class="inline-flex items-center gap-1.5"><x-icon name="trending" class="size-4" /> {{ $product->sold_count }} terjual</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="package" class="size-4" /> {{ number_format($product->weight) }} gram</span>
                </div>

                <p class="mt-6 text-4xl font-extrabold tracking-tight text-ink">{{ rupiah($product->price) }} <span class="text-base font-medium text-stone-500">/ {{ $product->unit }}</span></p>

                {{-- Info UMKM --}}
                <div class="mt-6 flex items-center gap-4 rounded-2xl border border-stone-200 bg-white p-4">
                    <span class="flex size-12 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-icon name="store" class="size-6" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-stone-500">Diproduksi oleh</p>
                        <p class="truncate font-bold">{{ $product->umkm_name }}</p>
                        @if ($product->umkm_city)
                            <p class="flex items-center gap-1 text-xs text-stone-500"><x-icon name="map-pin" class="size-3.5" /> {{ $product->umkm_city }}</p>
                        @endif
                    </div>
                    <x-badge color="emerald">UMKM Terverifikasi</x-badge>
                </div>

                {{-- Aksi beli --}}
                <div class="mt-6 rounded-2xl border border-stone-200 bg-white p-5">
                    <div class="mb-4 flex items-center justify-between text-sm">
                        <span class="text-stone-500">Ketersediaan</span>
                        @if (! $product->isInStock())
                            <x-badge color="rose">Stok habis</x-badge>
                        @elseif ($product->isLowStock())
                            <x-badge color="amber">Tersisa {{ $product->stock }} {{ $product->unit }}</x-badge>
                        @else
                            <x-badge color="emerald">Tersedia {{ $product->stock }} {{ $product->unit }}</x-badge>
                        @endif
                    </div>

                    @if ($canBuy && $product->isInStock())
                        <form method="POST" action="{{ route('cart.store', $product) }}" x-data="{ qty: 1, max: {{ $product->stock }} }" data-no-loading>
                            @csrf
                            <div class="flex flex-wrap items-center gap-3">
                                <div class="flex items-center rounded-xl border border-stone-300 bg-white">
                                    <button type="button" @click="qty = Math.max(1, qty - 1)" class="btn-icon rounded-r-none" aria-label="Kurangi"><x-icon name="minus" class="size-4" /></button>
                                    <input type="number" name="quantity" x-model.number="qty" min="1" :max="max" class="w-14 border-0 text-center text-sm font-semibold focus:ring-0" aria-label="Jumlah">
                                    <button type="button" @click="qty = Math.min(max, qty + 1)" class="btn-icon rounded-l-none" aria-label="Tambah"><x-icon name="plus" class="size-4" /></button>
                                </div>
                                <p class="text-sm text-stone-500">Subtotal <span class="font-bold text-ink" x-text="'Rp ' + (qty * {{ $product->price }}).toLocaleString('id-ID')"></span></p>
                            </div>
                            <div class="mt-4 grid grid-cols-2 gap-3">
                                <button type="submit" class="btn btn-outline btn-lg"><x-icon name="cart" class="size-4.5" /> Keranjang</button>
                                <button type="submit" name="buy_now" value="1" class="btn btn-primary btn-lg">Beli Sekarang</button>
                            </div>
                        </form>
                    @elseif (! $user)
                        <x-alert type="info" title="Masuk untuk membeli">
                            Silakan <a href="{{ route('login') }}" class="font-bold underline">masuk</a> atau <a href="{{ route('register') }}" class="font-bold underline">daftar akun</a> untuk memesan produk ini.
                        </x-alert>
                    @elseif ($user->isAdmin())
                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline w-full"><x-icon name="edit" class="size-4" /> Edit produk (Admin)</a>
                    @elseif (! $user->isApproved())
                        <x-alert type="warning" title="Akun belum diverifikasi">
                            Anda dapat memesan setelah pendaftaran diterima admin. <a href="{{ route('account.status') }}" class="font-bold underline">Lihat status</a>
                        </x-alert>
                    @else
                        <button disabled class="btn btn-lg w-full bg-stone-200 text-stone-500">Stok sedang habis</button>
                    @endif
                </div>

                <div class="mt-8">
                    <h2 class="text-lg font-bold">Deskripsi Produk</h2>
                    <div class="mt-3 leading-relaxed whitespace-pre-line text-stone-700">{{ $product->description }}</div>
                </div>

                <div class="mt-8 grid grid-cols-3 gap-3 text-center text-xs">
                    <div class="rounded-xl bg-white p-3 ring-1 ring-stone-200"><x-icon name="shield" class="mx-auto mb-1.5 size-5 text-brand-600" />Pembayaran diverifikasi</div>
                    <div class="rounded-xl bg-white p-3 ring-1 ring-stone-200"><x-icon name="truck" class="mx-auto mb-1.5 size-5 text-brand-600" />Gratis ongkir min. {{ rupiah(config('umkm.shipping.free_min')) }}</div>
                    <div class="rounded-xl bg-white p-3 ring-1 ring-stone-200"><x-icon name="heart" class="mx-auto mb-1.5 size-5 text-brand-600" />Mendukung UMKM lokal</div>
                </div>
            </div>
        </div>

        @if ($related->isNotEmpty())
            <section class="mt-20">
                <h2 class="mb-6 text-2xl font-extrabold tracking-tight">Produk Serupa</h2>
                <div class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
