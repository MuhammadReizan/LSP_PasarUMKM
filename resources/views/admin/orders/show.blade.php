<x-layouts.admin :title="'Pesanan '.$order->code">

    <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-stone-500 hover:text-ink"><x-icon name="arrow-left" class="size-4" /> Daftar pesanan</a>

    <div class="mt-3 mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $order->code }}</h1>
                <x-status-badge :status="$order->status" class="px-3 py-1 text-sm" />
            </div>
            <p class="mt-1 text-sm text-stone-500">Dibuat {{ $order->created_at->translatedFormat('l, d F Y · H:i') }} ({{ $order->created_at->diffForHumans() }})</p>
        </div>

        {{-- Aksi sesuai status --}}
        <div class="flex flex-wrap gap-2">
            @switch($order->status)
                @case(\App\Enums\OrderStatus::Pending)
                    <form method="POST" action="{{ route('admin.orders.reject', $order) }}" data-reject data-reject-title="Tolak pesanan {{ $order->code }}?">
                        @csrf @method('PATCH')
                        <button class="btn btn-danger-soft"><x-icon name="x" class="size-4" /> Tolak Pesanan</button>
                    </form>
                    <form method="POST" action="{{ route('admin.orders.approve', $order) }}" data-confirm="Pembeli akan diminta membayar {{ rupiah($order->total) }} dalam {{ config('umkm.payment_due_hours') }} jam." data-confirm-title="Terima pesanan?" data-confirm-button="Terima">
                        @csrf @method('PATCH')
                        <button class="btn btn-success"><x-icon name="check" class="size-4" /> Terima Pesanan</button>
                    </form>
                    @break
                @case(\App\Enums\OrderStatus::PaymentReview)
                    <a href="{{ route('admin.payments.index', ['status' => 'pending', 'q' => $order->code]) }}" class="btn btn-accent"><x-icon name="wallet" class="size-4" /> Verifikasi Pembayaran</a>
                    @break
                @case(\App\Enums\OrderStatus::Paid)
                    <form method="POST" action="{{ route('admin.orders.ship', $order) }}" class="flex gap-2" x-data>
                        @csrf @method('PATCH')
                        <input name="tracking_number" placeholder="Nomor resi (opsional)" class="input w-48 py-2">
                        <button class="btn btn-primary"><x-icon name="truck" class="size-4" /> Tandai Dikirim</button>
                    </form>
                    @break
                @case(\App\Enums\OrderStatus::Shipped)
                    <form method="POST" action="{{ route('admin.orders.complete', $order) }}" data-confirm="Pastikan pesanan sudah diterima pembeli." data-confirm-title="Selesaikan pesanan?" data-confirm-button="Selesai">
                        @csrf @method('PATCH')
                        <button class="btn btn-success"><x-icon name="check-circle" class="size-4" /> Tandai Selesai</button>
                    </form>
                    @break
            @endswitch
        </div>
    </div>

    <div class="card card-body">@include('orders._timeline')</div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card overflow-hidden">
                <h2 class="border-b border-stone-100 px-6 py-4 font-bold">Rincian Produk</h2>
                <table class="table">
                    <thead><tr><th>Produk</th><th class="text-center">Qty</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $item->product?->imageUrl() }}" class="size-11 rounded-lg bg-stone-100 object-cover" alt="">
                                        <div><p class="font-semibold">{{ $item->product_name }}</p><p class="text-xs text-stone-500">{{ $item->umkm_name }} · stok saat ini: {{ $item->product?->stock ?? '-' }}</p></div>
                                    </div>
                                </td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-right">{{ rupiah($item->price) }}</td>
                                <td class="text-right font-semibold">{{ rupiah($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <dl class="space-y-2 border-t border-stone-100 bg-stone-50/60 px-6 py-4 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-600">Subtotal</dt><dd>{{ rupiah($order->subtotal) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-600">Ongkos kirim</dt><dd>{{ $order->shipping_cost ? rupiah($order->shipping_cost) : 'Gratis' }}</dd></div>
                    <div class="flex justify-between border-t border-stone-200 pt-2 text-base font-extrabold"><dt>Total</dt><dd class="text-brand-700">{{ rupiah($order->total) }}</dd></div>
                </dl>
            </section>

            <section class="card">
                <h2 class="border-b border-stone-100 px-6 py-4 font-bold">Riwayat Pembayaran</h2>
                @forelse ($order->payments as $payment)
                    <div class="flex flex-wrap items-start gap-4 border-b border-stone-50 px-6 py-4 last:border-0">
                        <a href="{{ $payment->proofUrl() }}" target="_blank" class="block size-20 shrink-0 overflow-hidden rounded-xl border border-stone-200 bg-stone-50">
                            @if ($payment->isProofPdf())
                                <span class="flex size-full items-center justify-center text-stone-400"><x-icon name="file" class="size-8" /></span>
                            @else
                                <img src="{{ $payment->proofUrl() }}" class="size-full object-cover" alt="Bukti transfer">
                            @endif
                        </a>
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="font-semibold">{{ rupiah($payment->amount) }} → {{ $payment->bank_name }}
                                @if ($payment->amount !== $order->total)<x-badge color="amber" class="ml-1">Nominal berbeda</x-badge>@endif
                            </p>
                            <p class="text-stone-500">Pengirim: {{ $payment->account_name }} · {{ $payment->transfer_date->translatedFormat('d M Y') }}</p>
                            @if ($payment->note)<p class="text-stone-500">“{{ $payment->note }}”</p>@endif
                            @if ($payment->rejection_reason)<p class="text-rose-600">Ditolak: {{ $payment->rejection_reason }}</p>@endif
                            @if ($payment->verifier)<p class="text-xs text-stone-400">Diverifikasi {{ $payment->verifier->name }} · {{ $payment->verified_at?->diffForHumans() }}</p>@endif
                        </div>
                        <div class="flex flex-col items-end gap-2">
                            <x-status-badge :status="$payment->status" />
                            @if ($payment->status === \App\Enums\PaymentStatus::Pending)
                                <div class="flex gap-2">
                                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" data-reject data-reject-title="Tolak bukti pembayaran?">@csrf @method('PATCH')<button class="btn btn-danger-soft btn-sm">Tolak</button></form>
                                    <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" data-confirm="Pastikan dana {{ rupiah($payment->amount) }} sudah masuk ke rekening {{ $payment->bank_name }}." data-confirm-title="Terima pembayaran?" data-confirm-button="Terima">@csrf @method('PATCH')<button class="btn btn-success btn-sm">Terima</button></form>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-8 text-center text-sm text-stone-500">Belum ada konfirmasi pembayaran.</p>
                @endforelse
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card card-body">
                <h2 class="font-bold">Pembeli</h2>
                <div class="mt-4 flex items-center gap-3">
                    <span class="flex size-11 items-center justify-center rounded-full bg-brand-100 font-bold text-brand-800">{{ $order->user->initials() }}</span>
                    <div class="min-w-0"><p class="truncate font-semibold">{{ $order->user->name }}</p><p class="truncate text-xs text-stone-500">{{ $order->user->email }}</p></div>
                </div>
                <p class="mt-3 flex items-center gap-2 text-sm text-stone-600"><x-icon name="phone" class="size-4 text-stone-400" /> {{ $order->user->phone }}</p>
            </section>

            <section class="card card-body">
                <h2 class="font-bold">Pengiriman</h2>
                <p class="mt-3 font-semibold">{{ $order->recipient_name }} · {{ $order->recipient_phone }}</p>
                <p class="text-sm text-stone-600">{{ $order->shipping_address }}</p>
                @if ($order->notes)<p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900"><b>Catatan:</b> {{ $order->notes }}</p>@endif
                @if ($order->tracking_number)<p class="mt-3 text-sm">Resi: <span class="font-mono font-bold">{{ $order->tracking_number }}</span></p>@endif
            </section>

            <section class="card card-body text-sm">
                <h2 class="font-bold">Log Waktu</h2>
                <dl class="mt-3 space-y-2">
                    @foreach (['Dibuat' => $order->created_at, 'Diverifikasi' => $order->verified_at, 'Batas bayar' => $order->payment_due_at, 'Dibayar' => $order->paid_at, 'Dikirim' => $order->shipped_at, 'Selesai' => $order->completed_at, 'Dibatalkan' => $order->cancelled_at] as $label => $time)
                        @if ($time)
                            <div class="flex justify-between gap-3"><dt class="text-stone-500">{{ $label }}</dt><dd class="text-right font-medium">{{ $time->translatedFormat('d M Y, H:i') }}</dd></div>
                        @endif
                    @endforeach
                    @if ($order->verifier)<div class="flex justify-between"><dt class="text-stone-500">Oleh</dt><dd class="font-medium">{{ $order->verifier->name }}</dd></div>@endif
                </dl>
            </section>
        </aside>
    </div>
</x-layouts.admin>
