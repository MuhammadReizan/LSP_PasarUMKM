<x-layouts.app :title="'Pesanan '.$order->code">

    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6" @unless ($order->status->isFinal()) x-data="orderWatcher('{{ route('orders.status', $order) }}', '{{ $order->status->value }}')" @endunless>
        <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-stone-500 hover:text-ink"><x-icon name="arrow-left" class="size-4" /> Pesanan saya</a>

        <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight">{{ $order->code }}</h1>
                <p class="mt-1 text-stone-500">Dibuat {{ $order->created_at->translatedFormat('l, d F Y · H:i') }}</p>
            </div>
            <div class="flex items-center gap-2">
                <x-status-badge :status="$order->status" class="px-3 py-1 text-sm" />
                @if (in_array($order->status, [\App\Enums\OrderStatus::Paid, \App\Enums\OrderStatus::Shipped, \App\Enums\OrderStatus::Completed], true))
                    <a href="{{ route('orders.invoice', $order) }}" target="_blank" class="btn btn-outline btn-sm"><x-icon name="printer" class="size-4" /> Invoice</a>
                @endif
            </div>
        </div>

        <div class="card card-body mt-6">
            @include('orders._timeline')
            @unless ($order->status->isFinal())
                <p class="mt-6 flex items-center gap-2 rounded-xl bg-stone-50 px-4 py-3 text-sm text-stone-600"><x-icon name="info" class="size-4.5 shrink-0 text-brand-600" /> {{ $order->status->description() }}</p>
            @endunless
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                {{-- ======= PEMBAYARAN ======= --}}
                @if ($order->canUploadPayment())
                    @php $lastRejected = $order->payments->first(fn ($p) => $p->status === \App\Enums\PaymentStatus::Rejected); @endphp
                    <section class="card overflow-hidden border-accent-200 ring-4 ring-accent-50" id="bayar">
                        <div class="flex flex-wrap items-center justify-between gap-3 bg-accent-500 px-6 py-4 text-white">
                            <div>
                                <p class="text-sm text-white/80">Total yang harus dibayar</p>
                                <p class="text-2xl font-extrabold">{{ rupiah($order->total) }}</p>
                            </div>
                            @if ($order->payment_due_at)
                                <div class="rounded-xl bg-white/15 px-4 py-2 text-right text-sm backdrop-blur"
                                    x-data="{ left: '', tick() { const d = new Date('{{ $order->payment_due_at->toIso8601String() }}') - new Date(); if (d <= 0) { this.left = 'Waktu habis'; return; } const h = Math.floor(d/36e5), m = Math.floor(d%36e5/6e4), s = Math.floor(d%6e4/1e3); this.left = `${h}j ${m}m ${s}d`; } }"
                                    x-init="tick(); setInterval(() => tick(), 1000)">
                                    <p class="text-white/80">Sisa waktu pembayaran</p>
                                    <p class="font-mono text-lg font-bold" x-text="left"></p>
                                </div>
                            @endif
                        </div>

                        <div class="card-body">
                            @if ($lastRejected)
                                <x-alert type="danger" title="Bukti pembayaran sebelumnya ditolak" class="mb-5">{{ $lastRejected->rejection_reason }} — silakan unggah ulang bukti yang benar.</x-alert>
                            @endif

                            <h2 class="font-bold">1. Transfer ke salah satu rekening berikut</h2>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                @foreach ($banks as $bank)
                                    <div class="flex items-center justify-between gap-3 rounded-xl border border-stone-200 p-3.5" x-data="{ copied: false }">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-stone-500">{{ $bank['bank'] }}</p>
                                            <p class="font-mono font-bold tracking-wide">{{ $bank['number'] }}</p>
                                            <p class="truncate text-xs text-stone-500">a.n. {{ $bank['holder'] }}</p>
                                        </div>
                                        <button type="button" class="btn-icon" @click="navigator.clipboard.writeText('{{ preg_replace('/\D/', '', $bank['number']) }}'); copied = true; toast('Nomor rekening disalin'); setTimeout(() => copied = false, 2000)" aria-label="Salin nomor">
                                            <x-icon name="copy" class="size-4" x-show="!copied" /><x-icon name="check" class="size-4 text-emerald-600" x-show="copied" x-cloak />
                                        </button>
                                    </div>
                                @endforeach
                            </div>

                            <h2 class="mt-8 font-bold">2. Konfirmasi pembayaran</h2>
                            <form method="POST" action="{{ route('orders.pay', $order) }}" enctype="multipart/form-data" class="mt-4 grid gap-5 sm:grid-cols-2">
                                @csrf
                                <div>
                                    <label for="bank_name" class="label">Bank tujuan <span class="text-rose-500">*</span></label>
                                    <select id="bank_name" name="bank_name" class="input @error('bank_name') input-error @enderror" required>
                                        @foreach ($banks as $bank)
                                            <option value="{{ $bank['bank'] }}" @selected(old('bank_name') === $bank['bank'])>{{ $bank['bank'] }} — {{ $bank['number'] }}</option>
                                        @endforeach
                                    </select>
                                    @error('bank_name')<p class="error-text">{{ $message }}</p>@enderror
                                </div>
                                <x-field name="account_name" label="Nama pemilik rekening pengirim" :value="auth()->user()->name" required />
                                <div x-data="rupiahInput('{{ old('amount', $order->total) }}')">
                                    <label for="amount" class="label">Jumlah transfer <span class="text-rose-500">*</span></label>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-semibold text-stone-500">Rp</span>
                                        <input id="amount" name="amount" inputmode="numeric" x-model="display" @input="onInput" class="input pl-10 @error('amount') input-error @enderror" required>
                                    </div>
                                    @error('amount')<p class="error-text">{{ $message }}</p>@else<p class="hint">Sesuai total tagihan: {{ rupiah($order->total) }}</p>@enderror
                                </div>
                                <x-field name="transfer_date" type="date" label="Tanggal transfer" :value="now()->toDateString()" max="{{ now()->toDateString() }}" required />

                                <div class="sm:col-span-2" x-data="filePreview()">
                                    <label class="label">Bukti transfer <span class="text-rose-500">*</span></label>
                                    <label class="flex cursor-pointer flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed p-6 text-center transition hover:border-brand-400 hover:bg-brand-50/40 @error('proof') border-rose-300 bg-rose-50/40 @else border-stone-300 @enderror">
                                        <template x-if="preview"><img :src="preview" class="max-h-56 rounded-xl object-contain shadow-sm"></template>
                                        <template x-if="!preview">
                                            <span class="flex size-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-500"><x-icon name="upload" class="size-6" /></span>
                                        </template>
                                        <span class="text-sm"><span class="font-semibold text-brand-700">Pilih file</span> atau seret ke sini</span>
                                        <span class="text-xs text-stone-500" x-text="name ?? 'JPG, PNG, WEBP atau PDF · maks. 2 MB'"></span>
                                        <input type="file" name="proof" accept="image/*,application/pdf" class="sr-only" data-max-mb="2" @change="pick" required>
                                    </label>
                                    @error('proof')<p class="error-text"><x-icon name="alert" class="size-3.5" /> {{ $message }}</p>@enderror
                                </div>

                                <x-field name="note" type="textarea" label="Catatan (opsional)" rows="2" class="sm:col-span-2" />

                                <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-2">
                                    <p class="text-xs text-stone-500">Admin akan memverifikasi pembayaran Anda secepatnya.</p>
                                    <button class="btn btn-accent btn-lg"><x-icon name="upload" class="size-4.5" /> Kirim Bukti Pembayaran</button>
                                </div>
                            </form>
                        </div>
                    </section>
                @endif

                {{-- ======= ITEM ======= --}}
                <section class="card">
                    <h2 class="border-b border-stone-100 px-6 py-4 font-bold">Rincian Produk</h2>
                    <ul class="divide-y divide-stone-100 px-6">
                        @foreach ($order->items as $item)
                            <li class="flex items-center gap-4 py-4">
                                <img src="{{ $item->product?->imageUrl() }}" alt="" class="size-16 rounded-xl bg-stone-100 object-cover">
                                <div class="min-w-0 flex-1">
                                    @if ($item->product && ! $item->product->trashed())
                                        <a href="{{ route('products.show', $item->product) }}" class="font-semibold hover:text-brand-700">{{ $item->product_name }}</a>
                                    @else
                                        <p class="font-semibold">{{ $item->product_name }}</p>
                                    @endif
                                    <p class="text-xs text-stone-500">{{ $item->umkm_name }}</p>
                                    <p class="text-sm text-stone-600">{{ $item->quantity }} × {{ rupiah($item->price) }}</p>
                                </div>
                                <p class="font-bold">{{ rupiah($item->subtotal) }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="space-y-2 border-t border-stone-100 bg-stone-50/60 px-6 py-4 text-sm">
                        <div class="flex justify-between"><dt class="text-stone-600">Subtotal</dt><dd>{{ rupiah($order->subtotal) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-stone-600">Ongkos kirim</dt><dd>{{ $order->shipping_cost ? rupiah($order->shipping_cost) : 'Gratis' }}</dd></div>
                        <div class="flex justify-between border-t border-stone-200 pt-2 text-base font-extrabold"><dt>Total</dt><dd class="text-brand-700">{{ rupiah($order->total) }}</dd></div>
                    </dl>
                </section>

                {{-- ======= RIWAYAT PEMBAYARAN ======= --}}
                @if ($order->payments->isNotEmpty())
                    <section class="card">
                        <h2 class="border-b border-stone-100 px-6 py-4 font-bold">Riwayat Konfirmasi Pembayaran</h2>
                        <ul class="divide-y divide-stone-100">
                            @foreach ($order->payments as $payment)
                                <li class="flex flex-wrap items-start gap-4 px-6 py-4">
                                    <a href="{{ $payment->proofUrl() }}" target="_blank" class="block size-16 shrink-0 overflow-hidden rounded-xl border border-stone-200 bg-stone-50">
                                        @if ($payment->isProofPdf())
                                            <span class="flex size-full items-center justify-center text-stone-400"><x-icon name="file" class="size-7" /></span>
                                        @else
                                            <img src="{{ $payment->proofUrl() }}" alt="Bukti transfer" class="size-full object-cover">
                                        @endif
                                    </a>
                                    <div class="min-w-0 flex-1 text-sm">
                                        <p class="font-semibold">{{ rupiah($payment->amount) }} via {{ $payment->bank_name }}</p>
                                        <p class="text-stone-500">a.n. {{ $payment->account_name }} · {{ $payment->transfer_date->translatedFormat('d M Y') }}</p>
                                        @if ($payment->rejection_reason)
                                            <p class="mt-1 text-rose-600">Alasan ditolak: {{ $payment->rejection_reason }}</p>
                                        @endif
                                    </div>
                                    <x-status-badge :status="$payment->status" />
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            {{-- ======= SIDEBAR ======= --}}
            <aside class="space-y-6">
                <section class="card card-body">
                    <h2 class="flex items-center gap-2 font-bold"><x-icon name="map-pin" class="size-4.5 text-brand-600" /> Alamat Pengiriman</h2>
                    <p class="mt-3 font-semibold">{{ $order->recipient_name }}</p>
                    <p class="text-sm text-stone-600">{{ $order->recipient_phone }}</p>
                    <p class="mt-1 text-sm text-stone-600">{{ $order->shipping_address }}</p>
                    @if ($order->notes)
                        <p class="mt-3 rounded-lg bg-stone-50 p-3 text-sm text-stone-600"><b>Catatan:</b> {{ $order->notes }}</p>
                    @endif
                </section>

                @if ($order->tracking_number)
                    <section class="card card-body">
                        <h2 class="flex items-center gap-2 font-bold"><x-icon name="truck" class="size-4.5 text-brand-600" /> Pengiriman</h2>
                        <p class="mt-3 text-sm text-stone-500">Nomor resi</p>
                        <p class="font-mono text-lg font-bold">{{ $order->tracking_number }}</p>
                    </section>
                @endif

                @if ($order->canBeCancelledByBuyer())
                    <form method="POST" action="{{ route('orders.cancel', $order) }}" data-confirm="Pesanan {{ $order->code }} akan dibatalkan dan stok dikembalikan." data-confirm-title="Batalkan pesanan?" data-confirm-button="Ya, batalkan" data-variant="danger">
                        @csrf @method('PATCH')
                        <button class="btn btn-danger-soft w-full"><x-icon name="x-circle" class="size-4" /> Batalkan Pesanan</button>
                    </form>
                @endif

                <div class="rounded-2xl border border-stone-200 bg-white p-5 text-sm text-stone-600">
                    <p class="font-semibold text-ink">Butuh bantuan?</p>
                    <p class="mt-1">Hubungi admin di <b>{{ config('umkm.store.phone') }}</b> dengan menyebutkan kode pesanan.</p>
                </div>
            </aside>
        </div>
    </div>
</x-layouts.app>
