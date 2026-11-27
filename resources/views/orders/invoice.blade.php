<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => 'Invoice '.$order->code])
    <style>@media print { .no-print { display: none !important; } body { background: #fff; } }</style>
</head>
<body class="bg-stone-100 py-10 print:py-0">
    <div class="no-print mx-auto mb-4 flex max-w-3xl justify-end gap-2 px-4">
        <button onclick="window.print()" class="btn btn-primary"><x-icon name="printer" class="size-4" /> Cetak / Simpan PDF</button>
    </div>
    <div class="mx-auto max-w-3xl bg-white p-10 shadow-soft print:shadow-none sm:rounded-2xl">
        <div class="flex items-start justify-between gap-6 border-b border-stone-200 pb-6">
            <div>
                @include('partials.logo')
                <p class="mt-3 max-w-xs text-xs text-stone-500">{{ config('umkm.store.address') }}<br>{{ config('umkm.store.phone') }} · {{ config('umkm.store.email') }}</p>
            </div>
            <div class="text-right">
                <p class="text-2xl font-extrabold tracking-tight">INVOICE</p>
                <p class="font-mono text-sm">{{ $order->code }}</p>
                <span class="mt-2 inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">LUNAS</span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-6 py-6 text-sm">
            <div>
                <p class="text-xs font-bold tracking-wide text-stone-400 uppercase">Ditagihkan kepada</p>
                <p class="mt-1 font-semibold">{{ $order->recipient_name }}</p>
                <p class="text-stone-600">{{ $order->recipient_phone }}</p>
                <p class="text-stone-600">{{ $order->shipping_address }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs font-bold tracking-wide text-stone-400 uppercase">Tanggal pesanan</p>
                <p class="mt-1 font-semibold">{{ $order->created_at->translatedFormat('d F Y') }}</p>
                <p class="mt-3 text-xs font-bold tracking-wide text-stone-400 uppercase">Tanggal lunas</p>
                <p class="mt-1 font-semibold">{{ $order->paid_at?->translatedFormat('d F Y') }}</p>
            </div>
        </div>

        <table class="w-full text-sm">
            <thead><tr class="border-y border-stone-200 text-left text-xs text-stone-500 uppercase"><th class="py-2">Produk</th><th class="py-2 text-center">Qty</th><th class="py-2 text-right">Harga</th><th class="py-2 text-right">Subtotal</th></tr></thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr class="border-b border-stone-100"><td class="py-3"><p class="font-semibold">{{ $item->product_name }}</p><p class="text-xs text-stone-500">{{ $item->umkm_name }}</p></td><td class="text-center">{{ $item->quantity }}</td><td class="text-right">{{ rupiah($item->price) }}</td><td class="text-right font-semibold">{{ rupiah($item->subtotal) }}</td></tr>
                @endforeach
            </tbody>
        </table>

        <dl class="ml-auto mt-6 w-64 space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-stone-500">Subtotal</dt><dd>{{ rupiah($order->subtotal) }}</dd></div>
            <div class="flex justify-between"><dt class="text-stone-500">Ongkir</dt><dd>{{ $order->shipping_cost ? rupiah($order->shipping_cost) : 'Gratis' }}</dd></div>
            <div class="flex justify-between border-t border-stone-200 pt-2 text-base font-extrabold"><dt>Total</dt><dd>{{ rupiah($order->total) }}</dd></div>
        </dl>

        <p class="mt-12 text-center text-xs text-stone-400">Terima kasih telah mendukung UMKM lokal. Invoice ini dibuat otomatis oleh sistem dan sah tanpa tanda tangan.</p>
    </div>
</body>
</html>
