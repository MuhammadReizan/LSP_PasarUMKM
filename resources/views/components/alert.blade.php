@props(['type' => 'info', 'title' => null])
@php
    $map = [
        'info' => ['bg-sky-50 border-sky-200 text-sky-900', 'text-sky-500', 'info'],
        'success' => ['bg-emerald-50 border-emerald-200 text-emerald-900', 'text-emerald-500', 'check-circle'],
        'warning' => ['bg-amber-50 border-amber-200 text-amber-900', 'text-amber-500', 'alert'],
        'danger' => ['bg-rose-50 border-rose-200 text-rose-900', 'text-rose-500', 'x-circle'],
    ];
    [$box, $iconColor, $icon] = $map[$type] ?? $map['info'];
@endphp
<div role="alert" {{ $attributes->merge(['class' => "flex gap-3 rounded-xl border p-4 text-sm $box"]) }}>
    <x-icon :name="$icon" class="size-5 shrink-0 {{ $iconColor }}" />
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div class="{{ $title ? 'mt-0.5 opacity-90' : '' }}">{{ $slot }}</div>
    </div>
</div>
