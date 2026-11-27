<x-layouts.admin title="Dashboard">
    {{-- Sapaan --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-medium text-stone-500">{{ now()->translatedFormat('l, d F Y') }}</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $greeting }}, {{ strtok(auth()->user()->name, ' ') }} 👋</h1>
        </div>
        <a href="{{ route('admin.orders.export') }}" class="btn btn-outline"><x-icon name="download" class="size-4" /> Ekspor Laporan</a>
    </div>

    {{-- Alert sistem --}}
    @if ($alerts->isNotEmpty())
        <div class="mb-6 overflow-hidden rounded-2xl border border-rose-200 bg-rose-50">
            <div class="flex items-center justify-between gap-3 px-5 py-3">
                <p class="flex items-center gap-2 text-sm font-bold text-rose-800">
                    <span class="relative flex size-2.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-rose-400 opacity-75"></span><span class="relative inline-flex size-2.5 rounded-full bg-rose-500"></span></span>
                    {{ $alerts->count() }} alert sistem belum ditangani
                </p>
                <a href="{{ route('admin.system.index') }}" class="text-sm font-semibold text-rose-700 hover:underline">Lihat detail →</a>
            </div>
            <ul class="divide-y divide-rose-100 border-t border-rose-100 bg-white/60 text-sm">
                @foreach ($alerts as $alert)
                    <li class="flex items-center gap-3 px-5 py-2.5">
                        <x-icon name="alert" class="size-4 shrink-0 text-rose-500" />
                        <span class="min-w-0 flex-1 truncate text-rose-900">{{ $alert->message }}</span>
                        <span class="shrink-0 text-xs text-rose-600">{{ $alert->updated_at->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tugas verifikasi --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Pendaftaran baru', $pending['registrations'], 'user-check', route('admin.registrations.index', ['status' => 'pending']), 'amber'],
            ['Pesanan perlu verifikasi', $pending['orders'], 'receipt', route('admin.orders.index', ['status' => 'pending']), 'sky'],
            ['Pembayaran perlu dicek', $pending['payments'], 'wallet', route('admin.payments.index', ['status' => 'pending']), 'violet'],
            ['Siap dikirim', $pending['ship'], 'truck', route('admin.orders.index', ['status' => 'paid']), 'emerald'],
        ] as [$label, $count, $icon, $url, $color])
            @php
                $tone = ['amber' => 'bg-amber-100 text-amber-700', 'sky' => 'bg-sky-100 text-sky-700', 'violet' => 'bg-violet-100 text-violet-700', 'emerald' => 'bg-emerald-100 text-emerald-700'][$color];
            @endphp
            <a href="{{ $url }}" class="card group flex flex-col p-5 transition hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-center justify-between">
                    <span class="flex size-10 items-center justify-center rounded-xl {{ $tone }}"><x-icon :name="$icon" class="size-5" /></span>
                    @if ($count > 0)
                        <span class="rounded-full bg-accent-500 px-2 py-0.5 text-[11px] font-bold text-white">Perlu aksi</span>
                    @endif
                </div>
                <p class="mt-4 text-3xl font-extrabold">{{ $count }}</p>
                <p class="mt-0.5 flex items-center justify-between text-sm text-stone-500">{{ $label }} <x-icon name="arrow-right" class="size-4 opacity-0 transition group-hover:translate-x-0.5 group-hover:opacity-100" /></p>
            </a>
        @endforeach
    </div>

    {{-- Statistik + grafik --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-4 p-6 pb-2">
                <div>
                    <p class="text-sm font-medium text-stone-500">Total omzet</p>
                    <p class="mt-1 text-3xl font-extrabold tracking-tight">{{ rupiah($stats['revenue']) }}</p>
                    <p class="mt-1 text-sm text-stone-500">Bulan ini <b class="text-brand-700">{{ rupiah($stats['revenue_month']) }}</b></p>
                </div>
                <div class="flex gap-4 text-xs font-medium text-stone-500">
                    <span class="flex items-center gap-1.5"><span class="h-0.5 w-4 rounded bg-brand-500"></span> Omzet</span>
                    <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-accent-500/30"></span> Pesanan</span>
                </div>
            </div>
            <div class="h-72 px-4 pb-4">
                <canvas id="salesChart" data-chart='@json($chart)' aria-label="Grafik omzet 14 hari terakhir"></canvas>
            </div>
        </div>

        <div class="card card-body">
            <p class="text-sm font-bold">Status Pesanan</p>
            <div class="relative mx-auto mt-4 size-44">
                <canvas id="statusChart" data-chart='@json($statusBreakdown)'></canvas>
                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                    <p class="text-3xl font-extrabold">{{ $stats['orders'] }}</p>
                    <p class="text-xs text-stone-500">pesanan</p>
                </div>
            </div>
            @php $dotColors = ['amber' => 'bg-amber-500', 'sky' => 'bg-sky-500', 'violet' => 'bg-violet-500', 'indigo' => 'bg-indigo-500', 'cyan' => 'bg-cyan-500', 'emerald' => 'bg-emerald-500', 'rose' => 'bg-rose-500']; @endphp
            <ul class="mt-5 grid grid-cols-2 gap-x-4 gap-y-2 text-xs">
                @foreach ($statusBreakdown as $s)
                    <li class="flex items-center gap-2"><span class="size-2.5 rounded-full {{ $dotColors[$s['color']] }}"></span><span class="flex-1 truncate text-stone-600">{{ $s['label'] }}</span><b>{{ $s['total'] }}</b></li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-3">
        @foreach ([['Pembeli aktif', $stats['buyers'], 'users'], ['Produk aktif', $stats['products'], 'package'], ['Total pesanan', $stats['orders'], 'receipt']] as [$label, $value, $icon])
            <div class="card flex items-center gap-4 p-5 last:col-span-2 lg:last:col-span-1">
                <span class="flex size-11 items-center justify-center rounded-xl bg-stone-100 text-stone-600"><x-icon :name="$icon" class="size-5" /></span>
                <div><p class="text-2xl font-extrabold">{{ $value }}</p><p class="text-sm text-stone-500">{{ $label }}</p></div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        {{-- Pesanan terbaru --}}
        <div class="card overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between border-b border-stone-100 px-6 py-4">
                <p class="font-bold">Pesanan Terbaru</p>
                <a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($latestOrders as $order)
                            <tr class="cursor-pointer" onclick="location='{{ route('admin.orders.show', $order) }}'">
                                <td><p class="font-semibold">{{ $order->code }}</p><p class="text-xs text-stone-500">{{ $order->created_at->diffForHumans() }}</p></td>
                                <td>{{ $order->user->name }}</td>
                                <td class="font-semibold">{{ rupiah($order->total) }}</td>
                                <td><x-status-badge :status="$order->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            {{-- Produk terlaris --}}
            <div class="card card-body">
                <p class="font-bold">Produk Terlaris</p>
                <ol class="mt-4 space-y-3">
                    @forelse ($topProducts as $i => $item)
                        <li class="flex items-center gap-3">
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold {{ $i === 0 ? 'bg-accent-500 text-white' : 'bg-stone-100 text-stone-600' }}">{{ $i + 1 }}</span>
                            <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold">{{ $item->product_name }}</p><p class="truncate text-xs text-stone-500">{{ $item->umkm_name }}</p></div>
                            <span class="text-sm font-bold">{{ $item->qty }}×</span>
                        </li>
                    @empty
                        <li class="text-sm text-stone-500">Belum ada penjualan.</li>
                    @endforelse
                </ol>
            </div>

            {{-- Stok menipis --}}
            <div class="card card-body">
                <div class="flex items-center justify-between">
                    <p class="font-bold">Stok Menipis</p>
                    <a href="{{ route('admin.products.index', ['stok' => 'menipis']) }}" class="text-xs font-semibold text-brand-700 hover:underline">Kelola</a>
                </div>
                <ul class="mt-4 space-y-3">
                    @forelse ($lowStock as $product)
                        <li class="flex items-center gap-3">
                            <img src="{{ $product->imageUrl() }}" class="size-9 rounded-lg object-cover" alt="">
                            <p class="min-w-0 flex-1 truncate text-sm">{{ $product->name }}</p>
                            <x-badge :color="$product->stock === 0 ? 'rose' : 'amber'">{{ $product->stock }} {{ $product->unit }}</x-badge>
                        </li>
                    @empty
                        <li class="text-sm text-stone-500">Semua stok aman 👍</li>
                    @endforelse
                </ul>
            </div>

            {{-- Kesehatan sistem --}}
            <a href="{{ route('admin.system.index') }}" class="card card-body block transition hover:shadow-lift">
                <div class="flex items-center justify-between">
                    <p class="font-bold">Kesehatan Sistem</p>
                    <x-badge :color="['ok' => 'emerald', 'warning' => 'amber', 'error' => 'rose'][$overall]">{{ ['ok' => 'Normal', 'warning' => 'Perhatian', 'error' => 'Bermasalah'][$overall] }}</x-badge>
                </div>
                <ul class="mt-4 grid grid-cols-2 gap-2 text-xs">
                    @foreach (collect($health)->only(['database', 'disk', 'memory', 'storage']) as $check)
                        <li class="flex items-center gap-2 rounded-lg bg-stone-50 px-2.5 py-2">
                            <span class="size-2 rounded-full {{ ['ok' => 'bg-emerald-500', 'warning' => 'bg-amber-500', 'error' => 'bg-rose-500'][$check['status']] }}"></span>
                            <span class="truncate">{{ $check['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </a>
        </div>
    </div>
</x-layouts.admin>
