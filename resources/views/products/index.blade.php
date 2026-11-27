<x-layouts.app title="Katalog Produk">
    <section class="border-b border-stone-200/70 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-1.5 text-sm text-stone-500">
                <a href="{{ route('home') }}" class="hover:text-ink">Beranda</a>
                <x-icon name="chevron-right" class="size-3.5" />
                <span class="text-ink">Produk</span>
            </nav>
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">Katalog Produk UMKM</h1>
            <p class="mt-2 text-stone-600">Temukan {{ $products->total() }} produk lokal pilihan dari pengrajin dan produsen Sumatera Selatan.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8" x-data="{ filters: false }">
        <div class="flex flex-col gap-8 lg:flex-row">
            {{-- ===== Sidebar filter ===== --}}
            <aside class="lg:w-64 lg:shrink-0">
                <button @click="filters = !filters" class="btn btn-outline w-full lg:hidden"><x-icon name="sliders" class="size-4" /> Filter & Urutkan</button>

                <form method="GET" class="mt-4 space-y-6 lg:mt-0 lg:block" :class="filters ? 'block' : 'hidden'" data-no-loading>
                    <div>
                        <label class="label" for="q">Cari</label>
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
                            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama produk / UMKM" class="input pl-9">
                        </div>
                    </div>

                    <div>
                        <p class="label">Kategori</p>
                        <div class="space-y-1">
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg px-2 py-1.5 text-sm hover:bg-stone-100">
                                <input type="radio" name="kategori" value="" class="text-brand-600 focus:ring-brand-500" @checked(empty($filters['kategori'])) onchange="this.form.submit()">
                                <span class="flex-1">Semua kategori</span>
                            </label>
                            @foreach ($categories as $category)
                                <label class="flex cursor-pointer items-center gap-3 rounded-lg px-2 py-1.5 text-sm hover:bg-stone-100">
                                    <input type="radio" name="kategori" value="{{ $category->slug }}" class="text-brand-600 focus:ring-brand-500" @checked(($filters['kategori'] ?? '') === $category->slug) onchange="this.form.submit()">
                                    <span class="flex-1">{{ $category->icon }} {{ $category->name }}</span>
                                    <span class="text-xs text-stone-400">{{ $category->products_count }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <p class="label">Rentang Harga</p>
                        <div class="flex items-center gap-2">
                            <input type="number" name="min" min="0" value="{{ $filters['min'] ?? '' }}" placeholder="Min" class="input">
                            <span class="text-stone-400">–</span>
                            <input type="number" name="max" min="0" value="{{ $filters['max'] ?? '' }}" placeholder="Maks" class="input">
                        </div>
                    </div>

                    <input type="hidden" name="urut" value="{{ $filters['urut'] ?? '' }}">
                    <div class="flex gap-2">
                        <button class="btn btn-primary flex-1">Terapkan</button>
                        @if (array_filter($filters))
                            <a href="{{ route('products.index') }}" class="btn btn-outline">Reset</a>
                        @endif
                    </div>
                </form>
            </aside>

            {{-- ===== Daftar produk ===== --}}
            <div class="min-w-0 flex-1">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        @if (! empty($filters['q']))
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 font-medium text-brand-800">“{{ $filters['q'] }}”
                                <a href="{{ request()->fullUrlWithQuery(['q' => null]) }}" aria-label="Hapus pencarian"><x-icon name="x" class="size-3.5" /></a></span>
                        @endif
                        <span class="text-stone-500">{{ $products->total() }} produk ditemukan</span>
                    </div>
                    <form method="GET" data-no-loading class="flex items-center gap-2">
                        @foreach (request()->except(['urut', 'page']) as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        <label for="urut" class="text-sm text-stone-500">Urutkan</label>
                        <select id="urut" name="urut" onchange="this.form.submit()" class="input w-auto py-2 pr-9">
                            @foreach (['terbaru' => 'Terbaru', 'terlaris' => 'Terlaris', 'termurah' => 'Harga terendah', 'termahal' => 'Harga tertinggi'] as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['urut'] ?? 'terbaru') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                @if ($products->isEmpty())
                    <div class="card">
                        <x-empty-state icon="search" title="Produk tidak ditemukan" description="Coba gunakan kata kunci lain atau hapus filter yang aktif.">
                            <a href="{{ route('products.index') }}" class="btn btn-primary">Lihat semua produk</a>
                        </x-empty-state>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-4 sm:gap-5 xl:grid-cols-3">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>
                    <div class="mt-10">{{ $products->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
