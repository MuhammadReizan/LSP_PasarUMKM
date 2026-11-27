@props(['color' => 'stone', 'dot' => true])
@php
    // kelas ditulis lengkap agar terdeteksi oleh Tailwind saat build
    $styles = [
        'amber' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        'violet' => 'bg-violet-50 text-violet-700 ring-violet-600/20',
        'indigo' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
        'cyan' => 'bg-cyan-50 text-cyan-700 ring-cyan-600/20',
        'brand' => 'bg-brand-50 text-brand-700 ring-brand-600/20',
        'accent' => 'bg-accent-50 text-accent-700 ring-accent-600/20',
        'stone' => 'bg-stone-100 text-stone-600 ring-stone-500/20',
    ];
    $dots = [
        'amber' => 'bg-amber-500', 'emerald' => 'bg-emerald-500', 'rose' => 'bg-rose-500', 'sky' => 'bg-sky-500',
        'violet' => 'bg-violet-500', 'indigo' => 'bg-indigo-500', 'cyan' => 'bg-cyan-500', 'brand' => 'bg-brand-500',
        'accent' => 'bg-accent-500', 'stone' => 'bg-stone-400',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset whitespace-nowrap '.($styles[$color] ?? $styles['stone'])]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full {{ $dots[$color] ?? $dots['stone'] }}"></span>
    @endif
    {{ $slot }}
</span>
