<aside class="lg:sticky lg:top-24 lg:self-start">
    <div class="card card-body">
        <h2 class="text-lg font-bold">Ringkasan Belanja</h2>
        <dl class="mt-5 space-y-3 text-sm">
            <div class="flex justify-between"><dt class="text-stone-600">Subtotal ({{ $items->sum('quantity') }} item)</dt><dd class="font-semibold">{{ rupiah($summary['subtotal']) }}</dd></div>
            <div class="flex justify-between">
                <dt class="text-stone-600">Ongkos kirim</dt>
                <dd class="font-semibold">
                    @if ($summary['shipping'] === 0)
                        <span class="text-emerald-600">Gratis</span>
                    @else
                        {{ rupiah($summary['shipping']) }}
                    @endif
                </dd>
            </div>
            <div class="flex items-end justify-between border-t border-dashed border-stone-200 pt-4">
                <dt class="font-bold">Total</dt>
                <dd class="text-2xl font-extrabold text-brand-700">{{ rupiah($summary['total']) }}</dd>
            </div>
        </dl>

        @isset($action)
            <a href="{{ $action }}" class="btn btn-primary btn-lg mt-6 w-full">{{ $button }} <x-icon name="arrow-right" class="size-4.5" /></a>
        @endisset
        {{ $slot ?? '' }}

        <ul class="mt-6 space-y-2 border-t border-stone-100 pt-5 text-xs text-stone-500">
            <li class="flex gap-2"><x-icon name="shield" class="size-4 shrink-0 text-brand-600" /> Pesanan diverifikasi admin sebelum pembayaran</li>
            <li class="flex gap-2"><x-icon name="clock" class="size-4 shrink-0 text-brand-600" /> Batas pembayaran {{ config('umkm.payment_due_hours') }} jam setelah pesanan diterima</li>
        </ul>
    </div>
</aside>
