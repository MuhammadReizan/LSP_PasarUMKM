<x-layouts.admin title="Pesanan">
    @php
        $tabs = ['' => 'Semua'] + collect(\App\Enums\OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    @endphp

    <x-page-header title="Verifikasi Pesanan" description="Terima/tolak pesanan masuk, lalu kelola pengiriman hingga selesai.">
        <a href="{{ route('admin.orders.export', request()->only(['status', 'q'])) }}" class="btn btn-outline"><x-icon name="download" class="size-4" /> Ekspor CSV</a>
    </x-page-header>

    <x-status-tabs route="admin.orders.index" :counts="$counts" :current="request('status', '')" :tabs="$tabs" all-value="" />

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-stone-100 p-4" data-no-loading>
            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="relative w-full max-w-xs">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Kode, nama, email…" class="input py-2 pl-9">
            </div>
            <div class="flex items-center gap-2">
                <input type="date" name="from" value="{{ request('from') }}" class="input w-auto py-2" aria-label="Dari tanggal">
                <span class="text-stone-400">–</span>
                <input type="date" name="to" value="{{ request('to') }}" class="input w-auto py-2" aria-label="Sampai tanggal">
            </div>
            <button class="btn btn-outline"><x-icon name="filter" class="size-4" /> Filter</button>
            @if (request()->hasAny(['q', 'from', 'to']))
                <a href="{{ route('admin.orders.index', ['status' => request('status')]) }}" class="btn btn-ghost">Reset</a>
            @endif
        </form>

        @if ($orders->isEmpty())
            <x-empty-state icon="receipt" title="Tidak ada pesanan" description="Belum ada pesanan dengan filter ini." />
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Item</th><th>Total</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold hover:text-brand-700">{{ $order->code }}</a>
                                    <p class="text-xs text-stone-500">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</p>
                                </td>
                                <td><p class="font-medium">{{ $order->user->name }}</p><p class="text-xs text-stone-500">{{ $order->user->email }}</p></td>
                                <td class="max-w-56">
                                    <p class="truncate">{{ $order->items->first()?->product_name }}</p>
                                    <p class="text-xs text-stone-500">{{ $order->items->sum('quantity') }} item{{ $order->items->count() > 1 ? ' · '.$order->items->count().' produk' : '' }}</p>
                                </td>
                                <td class="font-semibold whitespace-nowrap">{{ rupiah($order->total) }}</td>
                                <td><x-status-badge :status="$order->status" /></td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        @if ($order->status === \App\Enums\OrderStatus::Pending)
                                            <form method="POST" action="{{ route('admin.orders.approve', $order) }}" data-confirm="Pesanan {{ $order->code }} diterima & pembeli diminta membayar {{ rupiah($order->total) }}." data-confirm-title="Terima pesanan?" data-confirm-button="Terima">
                                                @csrf @method('PATCH')
                                                <button class="btn btn-success btn-sm" title="Terima"><x-icon name="check" class="size-4" /></button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.orders.reject', $order) }}" data-reject data-reject-title="Tolak pesanan {{ $order->code }}?">
                                                @csrf @method('PATCH')
                                                <button class="btn btn-danger-soft btn-sm" title="Tolak"><x-icon name="x" class="size-4" /></button>
                                            </form>
                                        @endif
                                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline btn-sm">Detail</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-stone-100 p-4">{{ $orders->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
