<x-layouts.app title="Keranjang">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold tracking-tight">Keranjang Belanja</h1>
        <p class="mt-1 text-stone-600">{{ $items->sum('quantity') }} item dari {{ $items->pluck('product.umkm_name')->unique()->count() }} UMKM</p>

        @if ($items->isEmpty())
            <div class="card mt-8">
                <x-empty-state icon="cart" title="Keranjang masih kosong" description="Yuk temukan produk lokal favorit Anda dan dukung UMKM Indonesia.">
                    <a href="{{ route('products.index') }}" class="btn btn-primary">Mulai Belanja</a>
                </x-empty-state>
            </div>
        @else
            <div class="mt-8 grid gap-8 lg:grid-cols-3">
                <div class="space-y-3 lg:col-span-2">
                    @if ($summary['free_shipping_gap'] > 0)
                        @php $progress = min(100, round($summary['subtotal'] / config('umkm.shipping.free_min') * 100)); @endphp
                        <div class="rounded-2xl border border-brand-200 bg-brand-50 p-4">
                            <p class="flex items-center gap-2 text-sm text-brand-900"><x-icon name="truck" class="size-4.5" /> Belanja <b>{{ rupiah($summary['free_shipping_gap']) }}</b> lagi untuk <b>gratis ongkir</b>!</p>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-brand-100"><div class="h-full rounded-full bg-brand-500 transition-all" style="width: {{ $progress }}%"></div></div>
                        </div>
                    @else
                        <x-alert type="success">Selamat! Pesanan Anda mendapat <b>gratis ongkir</b>.</x-alert>
                    @endif

                    @foreach ($items as $item)
                        @php $product = $item['product']; @endphp
                        <div class="card flex gap-4 p-4">
                            <a href="{{ route('products.show', $product) }}" class="size-24 shrink-0 overflow-hidden rounded-xl bg-stone-100 sm:size-28">
                                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-full object-cover">
                            </a>
                            <div class="flex min-w-0 flex-1 flex-col">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-medium text-brand-700">{{ $product->umkm_name }}</p>
                                        <a href="{{ route('products.show', $product) }}" class="line-clamp-2 font-semibold hover:text-brand-700">{{ $product->name }}</a>
                                        <p class="mt-0.5 text-sm text-stone-500">{{ rupiah($product->price) }} / {{ $product->unit }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('cart.destroy', $product->id) }}" data-confirm="Hapus {{ $product->name }} dari keranjang?" data-variant="danger" data-confirm-button="Hapus">
                                        @csrf @method('DELETE')
                                        <button class="btn-icon hover:bg-rose-50 hover:text-rose-600" aria-label="Hapus"><x-icon name="trash" class="size-4.5" /></button>
                                    </form>
                                </div>

                                <div class="mt-auto flex flex-wrap items-end justify-between gap-3 pt-3">
                                    <form method="POST" action="{{ route('cart.update', $product) }}" class="flex items-center rounded-xl border border-stone-300" data-no-loading x-data="{ qty: {{ $item['quantity'] }} }">
                                        @csrf @method('PATCH')
                                        <button type="button" @click="qty = qty - 1; $nextTick(() => $root.submit())" class="btn-icon rounded-r-none" aria-label="Kurangi"><x-icon name="minus" class="size-4" /></button>
                                        <input type="number" name="quantity" x-model.number="qty" min="0" max="{{ $product->stock }}" class="w-12 border-0 p-0 text-center text-sm font-semibold focus:ring-0" @change="$el.form.submit()" aria-label="Jumlah">
                                        <button type="button" @click="qty = qty + 1; $nextTick(() => $root.submit())" class="btn-icon rounded-l-none" :disabled="qty >= {{ $product->stock }}" aria-label="Tambah"><x-icon name="plus" class="size-4" /></button>
                                    </form>
                                    <div class="text-right">
                                        @if ($product->isLowStock())<p class="text-xs font-medium text-amber-600">Sisa {{ $product->stock }}</p>@endif
                                        <p class="font-extrabold">{{ rupiah($item['subtotal']) }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @include('cart._summary', ['action' => route('checkout.create'), 'button' => 'Lanjut ke Checkout'])
            </div>
        @endif
    </div>
</x-layouts.app>
