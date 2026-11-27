<x-layouts.app title="Checkout">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-stone-500 hover:text-ink"><x-icon name="arrow-left" class="size-4" /> Kembali ke keranjang</a>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight">Checkout</h1>

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-8 grid gap-8 lg:grid-cols-3">
            @csrf
            <div class="space-y-6 lg:col-span-2">
                <section class="card card-body">
                    <h2 class="flex items-center gap-2 text-lg font-bold"><span class="flex size-7 items-center justify-center rounded-lg bg-brand-600 text-sm text-white">1</span> Alamat Pengiriman</h2>
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <x-field name="recipient_name" label="Nama penerima" :value="$user->name" required />
                        <x-field name="recipient_phone" type="tel" label="Nomor HP penerima" :value="$user->phone" required />
                        <x-field name="shipping_address" type="textarea" label="Alamat lengkap" :value="$user->address" rows="3" required class="sm:col-span-2" />
                        <x-field name="notes" type="textarea" label="Catatan untuk penjual (opsional)" rows="2" placeholder="Contoh: kopi digiling halus, kirim sore hari" class="sm:col-span-2" />
                    </div>
                </section>

                <section class="card card-body">
                    <h2 class="flex items-center gap-2 text-lg font-bold"><span class="flex size-7 items-center justify-center rounded-lg bg-brand-600 text-sm text-white">2</span> Periksa Pesanan</h2>
                    <ul class="mt-5 divide-y divide-stone-100">
                        @foreach ($items as $item)
                            <li class="flex items-center gap-4 py-3">
                                <img src="{{ $item['product']->imageUrl() }}" alt="" class="size-14 rounded-xl object-cover">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold">{{ $item['product']->name }}</p>
                                    <p class="text-xs text-stone-500">{{ $item['product']->umkm_name }} · {{ $item['quantity'] }} × {{ rupiah($item['product']->price) }}</p>
                                </div>
                                <p class="font-bold">{{ rupiah($item['subtotal']) }}</p>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section class="card card-body">
                    <h2 class="flex items-center gap-2 text-lg font-bold"><span class="flex size-7 items-center justify-center rounded-lg bg-brand-600 text-sm text-white">3</span> Alur Selanjutnya</h2>
                    <ol class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                        <li class="rounded-xl bg-stone-50 p-4"><x-icon name="shield" class="size-5 text-brand-600" /><p class="mt-2 font-semibold">Admin verifikasi</p><p class="text-xs text-stone-500">Stok & alamat dicek</p></li>
                        <li class="rounded-xl bg-stone-50 p-4"><x-icon name="wallet" class="size-5 text-brand-600" /><p class="mt-2 font-semibold">Transfer & unggah bukti</p><p class="text-xs text-stone-500">Maks. {{ config('umkm.payment_due_hours') }} jam</p></li>
                        <li class="rounded-xl bg-stone-50 p-4"><x-icon name="truck" class="size-5 text-brand-600" /><p class="mt-2 font-semibold">Pesanan dikirim</p><p class="text-xs text-stone-500">Lacak dengan nomor resi</p></li>
                    </ol>
                </section>
            </div>

            @component('cart._summary', ['items' => $items, 'summary' => $summary])
                <button type="submit" class="btn btn-primary btn-lg mt-6 w-full"><x-icon name="check" class="size-4.5" /> Buat Pesanan</button>
            @endcomponent
        </form>
    </div>
</x-layouts.app>
