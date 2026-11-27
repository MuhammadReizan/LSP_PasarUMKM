<x-layouts.app title="Pesanan Saya">
    @php
        $tabs = ['' => 'Semua'] + collect(\App\Enums\OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    @endphp

    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        <h1 class="text-3xl font-extrabold tracking-tight">Pesanan Saya</h1>
        <p class="mt-1 text-stone-600">Pantau status pesanan dan lakukan konfirmasi pembayaran.</p>

        <div class="-mx-4 mt-6 overflow-x-auto px-4">
            <div class="flex gap-1.5 pb-2">
                @foreach ($tabs as $value => $label)
                    @php $count = $value === '' ? $counts->sum() : ($counts[$value] ?? 0); @endphp
                    @if ($value === '' || $count > 0)
                        <a href="{{ route('orders.index', array_filter(['status' => $value])) }}" @class(['tab', 'tab-active' => request('status', '') === $value])>
                            {{ $label }} <span class="rounded-full bg-black/10 px-1.5 text-xs">{{ $count }}</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>

        <div class="mt-6 space-y-4">
            @forelse ($orders as $order)
                <article class="card overflow-hidden transition hover:shadow-lift">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 bg-stone-50/60 px-5 py-3">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                            <span class="font-bold">{{ $order->code }}</span>
                            <span class="text-stone-400">·</span>
                            <span class="text-stone-500">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</span>
                        </div>
                        <x-status-badge :status="$order->status" />
                    </div>
                    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
                        <div class="flex -space-x-3">
                            @foreach ($order->items->take(3) as $item)
                                <img src="{{ $item->product?->imageUrl() }}" alt="" class="size-14 rounded-xl border-2 border-white object-cover shadow-sm bg-stone-100">
                            @endforeach
                            @if ($order->items->count() > 3)
                                <span class="flex size-14 items-center justify-center rounded-xl border-2 border-white bg-stone-100 text-sm font-bold text-stone-500">+{{ $order->items->count() - 3 }}</span>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $order->items->first()->product_name }}@if ($order->items->count() > 1) <span class="font-normal text-stone-500">& {{ $order->items->count() - 1 }} produk lainnya</span>@endif</p>
                            <p class="mt-0.5 text-sm text-stone-500">{{ $order->status->description() }}</p>
                            @if ($order->status === \App\Enums\OrderStatus::AwaitingPayment && $order->payment_due_at)
                                <p class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-accent-700"><x-icon name="clock" class="size-3.5" /> Bayar sebelum {{ $order->payment_due_at->translatedFormat('d M, H:i') }}</p>
                            @endif
                        </div>
                        <div class="flex items-center justify-between gap-4 sm:flex-col sm:items-end">
                            <div class="sm:text-right">
                                <p class="text-xs text-stone-500">Total belanja</p>
                                <p class="text-lg font-extrabold">{{ rupiah($order->total) }}</p>
                            </div>
                            <a href="{{ route('orders.show', $order) }}" class="btn {{ $order->status === \App\Enums\OrderStatus::AwaitingPayment ? 'btn-accent' : 'btn-outline' }} btn-sm">
                                {{ $order->status === \App\Enums\OrderStatus::AwaitingPayment ? 'Bayar Sekarang' : 'Lihat Detail' }}
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="card">
                    <x-empty-state icon="receipt" title="Belum ada pesanan" description="Pesanan yang Anda buat akan muncul di sini.">
                        <a href="{{ route('products.index') }}" class="btn btn-primary">Belanja Sekarang</a>
                    </x-empty-state>
                </div>
            @endforelse
        </div>

        <div class="mt-8">{{ $orders->links() }}</div>
    </div>
</x-layouts.app>
