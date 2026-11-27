@props(['tabs', 'counts', 'current', 'route', 'allValue' => 'all'])
{{-- Tab filter status dengan jumlah data per status --}}
<div class="-mx-1 mb-4 overflow-x-auto px-1">
    <div class="inline-flex gap-1 rounded-xl border border-stone-200 bg-white p-1 shadow-xs">
        @foreach ($tabs as $value => $label)
            @php $count = $value === $allValue ? $counts->sum() : ($counts[$value] ?? 0); @endphp
            <a href="{{ route($route, array_merge(request()->except(['status', 'page']), ['status' => $value])) }}" @class(['tab', 'tab-active' => (string) $current === (string) $value])>
                {{ $label }}
                <span @class(['rounded-full px-1.5 text-xs', 'bg-white/20' => (string) $current === (string) $value, 'bg-stone-100 text-stone-500' => (string) $current !== (string) $value])>{{ $count }}</span>
            </a>
        @endforeach
    </div>
</div>
