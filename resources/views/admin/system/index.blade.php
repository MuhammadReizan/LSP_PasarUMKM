<x-layouts.admin title="Monitoring & Alert">
    @php
        $statusStyle = [
            'ok' => ['bg-emerald-50 text-emerald-700 ring-emerald-200', 'bg-emerald-500', 'Normal'],
            'warning' => ['bg-amber-50 text-amber-700 ring-amber-200', 'bg-amber-500', 'Perhatian'],
            'error' => ['bg-rose-50 text-rose-700 ring-rose-200', 'bg-rose-500', 'Bermasalah'],
        ];
        $icons = ['database' => 'database', 'disk' => 'disk', 'memory' => 'cpu', 'storage' => 'image', 'cache' => 'zap', 'queue' => 'layers', 'stock' => 'package'];
    @endphp

    <x-page-header title="Monitoring Sistem & Alert" description="Pemantauan resource aplikasi secara langsung dan daftar error yang tercatat otomatis.">
        <form method="POST" action="{{ route('admin.system.simulate') }}" data-confirm="Sistem akan memicu exception sungguhan untuk mendemonstrasikan alur alert notification." data-confirm-title="Simulasikan error?" data-confirm-button="Simulasikan" data-variant="danger">
            @csrf
            <button class="btn btn-outline"><x-icon name="zap" class="size-4" /> Simulasi Error</button>
        </form>
    </x-page-header>

    {{-- ====== Health check live ====== --}}
    <section x-data="liveMetrics('{{ route('admin.system.metrics') }}')" class="mb-8">
        <div class="mb-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                @php $o = $statusStyle[$overall]; @endphp
                <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-sm font-bold ring-1 {{ $o[0] }}"
                    :class="overall && ({ ok: 'bg-emerald-50 text-emerald-700 ring-emerald-200', warning: 'bg-amber-50 text-amber-700 ring-amber-200', error: 'bg-rose-50 text-rose-700 ring-rose-200' })[overall]">
                    <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full opacity-75 {{ $o[1] }}"></span><span class="relative inline-flex size-2 rounded-full {{ $o[1] }}"></span></span>
                    Sistem <span x-text="overall ? ({ ok: 'Normal', warning: 'Perhatian', error: 'Bermasalah' })[overall] : '{{ $o[2] }}'"></span>
                </span>
            </div>
            <p class="flex items-center gap-1.5 text-xs text-stone-500"><x-icon name="refresh" class="size-3.5 animate-spin [animation-duration:4s]" /> Auto-refresh tiap 10 detik · <span x-text="time ?? '{{ now()->format('H:i:s') }}'"></span></p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($checks as $key => $check)
                <div class="card p-5">
                    <div class="flex items-start justify-between">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-stone-100 text-stone-600"><x-icon :name="$icons[$key] ?? 'activity'" class="size-5" /></span>
                        <span class="size-2.5 rounded-full {{ $statusStyle[$check['status']][1] }}"
                            :class="checks && ({ ok: 'bg-emerald-500', warning: 'bg-amber-500', error: 'bg-rose-500' })[checks['{{ $key }}'].status]"></span>
                    </div>
                    <p class="mt-4 text-sm font-medium text-stone-500">{{ $check['label'] }}</p>
                    <p class="text-xl font-extrabold" x-text="checks ? checks['{{ $key }}'].value : @js($check['value'])">{{ $check['value'] }}</p>
                    @if (! is_null($check['percent']))
                        @php $pct = $key === 'disk' ? 100 - $check['percent'] : $check['percent']; @endphp
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-100">
                            <div class="h-full rounded-full {{ $pct > 85 ? 'bg-rose-500' : ($pct > 70 ? 'bg-amber-500' : 'bg-brand-500') }}" style="width: {{ $pct }}%"></div>
                        </div>
                    @endif
                    <p class="mt-2 text-xs text-stone-500" x-text="checks ? checks['{{ $key }}'].detail : @js($check['detail'])">{{ $check['detail'] }}</p>
                </div>
            @endforeach

            <div class="card p-5">
                <p class="text-sm font-bold">Lingkungan</p>
                <dl class="mt-3 space-y-1.5 text-xs">
                    @foreach ($environment as $label => $value)
                        <div class="flex justify-between gap-2"><dt class="text-stone-500">{{ $label }}</dt><dd class="truncate font-semibold" title="{{ $value }}">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    {{-- ====== Daftar alert ====== --}}
    <section class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-5 py-4">
            <div>
                <h2 class="font-bold">Log Alert Error</h2>
                <p class="text-xs text-stone-500">Exception yang terjadi di aplikasi dicatat otomatis (error sama digabung).</p>
            </div>
            <div class="flex items-center gap-2">
                <div class="inline-flex rounded-lg border border-stone-200 p-0.5">
                    <a href="{{ route('admin.system.index', ['tampil' => 'aktif']) }}" @class(['tab py-1', 'tab-active' => request('tampil', 'aktif') === 'aktif'])>Belum ditangani</a>
                    <a href="{{ route('admin.system.index', ['tampil' => 'semua']) }}" @class(['tab py-1', 'tab-active' => request('tampil') === 'semua'])>Semua</a>
                </div>
                @if ($alerts->total() && request('tampil', 'aktif') === 'aktif')
                    <form method="POST" action="{{ route('admin.system.resolve-all') }}" data-confirm="Semua alert akan ditandai sudah ditangani." data-confirm-title="Tandai semua?">
                        @csrf @method('PATCH')
                        <button class="btn btn-outline btn-sm"><x-icon name="check" class="size-4" /> Tangani semua</button>
                    </form>
                @endif
            </div>
        </div>

        @if ($alerts->isEmpty())
            <x-empty-state icon="shield" title="Tidak ada alert" description="Aplikasi berjalan normal. Gunakan tombol “Simulasi Error” untuk menguji alur alert." />
        @else
            <ul class="divide-y divide-stone-100">
                @foreach ($alerts as $alert)
                    <li class="flex flex-col gap-3 p-5 sm:flex-row sm:items-start" x-data="{ more: false }">
                        <span @class([
                            'flex size-10 shrink-0 items-center justify-center rounded-xl',
                            'bg-rose-100 text-rose-600' => in_array($alert->level, ['error', 'critical']),
                            'bg-amber-100 text-amber-600' => $alert->level === 'warning',
                            'bg-stone-100 text-stone-400' => $alert->resolved_at,
                        ])><x-icon name="alert" class="size-5" /></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge :color="$alert->resolved_at ? 'stone' : ($alert->level === 'warning' ? 'amber' : 'rose')">{{ strtoupper($alert->level) }}</x-badge>
                                @if ($alert->occurrences > 1)<span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-bold text-stone-600">{{ $alert->occurrences }}× terjadi</span>@endif
                                @if ($alert->resolved_at)<span class="text-xs text-emerald-600">✓ ditangani {{ $alert->resolved_at->diffForHumans() }}</span>@endif
                            </div>
                            <p class="mt-1.5 font-semibold break-words {{ $alert->resolved_at ? 'text-stone-500' : '' }}">{{ $alert->message }}</p>
                            <p class="mt-1 text-xs text-stone-500">
                                {{ class_basename($alert->exception) }} · {{ $alert->updated_at->translatedFormat('d M Y, H:i:s') }} ({{ $alert->updated_at->diffForHumans() }})
                            </p>
                            <button @click="more = !more" class="mt-2 text-xs font-semibold text-brand-700 hover:underline" x-text="more ? 'Sembunyikan detail' : 'Lihat detail teknis'"></button>
                            <dl x-show="more" x-collapse class="mt-2 grid gap-1 rounded-lg bg-stone-900 p-3 font-mono text-[11px] text-stone-200">
                                <div><span class="text-stone-500">exception:</span> {{ $alert->exception }}</div>
                                <div><span class="text-stone-500">lokasi:</span> {{ $alert->file }}:{{ $alert->line }}</div>
                                <div><span class="text-stone-500">request:</span> {{ $alert->method }} {{ $alert->url }}</div>
                                <div><span class="text-stone-500">pengguna:</span> {{ $alert->user?->email ?? 'tamu' }} · IP {{ $alert->ip ?? '-' }}</div>
                            </dl>
                        </div>
                        @unless ($alert->resolved_at)
                            <form method="POST" action="{{ route('admin.system.resolve', $alert) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-outline btn-sm"><x-icon name="check" class="size-4" /> Tandai ditangani</button>
                            </form>
                        @endunless
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-stone-100 p-4">{{ $alerts->links() }}</div>
        @endif
    </section>
</x-layouts.admin>
