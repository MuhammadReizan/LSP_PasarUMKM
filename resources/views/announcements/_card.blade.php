@php
    $typeColor = ['info' => 'sky', 'promo' => 'accent', 'penting' => 'rose'][$announcement->type] ?? 'sky';
@endphp
<article class="group relative flex flex-col overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-soft transition hover:-translate-y-1 hover:shadow-lift">
    <div class="relative aspect-[16/9] overflow-hidden bg-gradient-to-br from-brand-600 to-brand-900">
        @if ($announcement->imageUrl())
            <img src="{{ $announcement->imageUrl() }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="flex size-full items-center justify-center text-white/30"><x-icon name="megaphone" class="size-16" /></div>
        @endif
        <div class="absolute top-3 left-3 flex gap-1.5">
            <x-badge :color="$typeColor" class="bg-white! shadow-sm">{{ $announcement->typeLabel() }}</x-badge>
            @if ($announcement->is_pinned)
                <span class="inline-flex items-center gap-1 rounded-full bg-ink/80 px-2 py-0.5 text-xs font-semibold text-white backdrop-blur"><x-icon name="pin" class="size-3" /> Disematkan</span>
            @endif
        </div>
        @if ($announcement->youtubeEmbed())
            <span class="absolute right-3 bottom-3 inline-flex items-center gap-1 rounded-full bg-black/60 px-2.5 py-1 text-xs font-semibold text-white backdrop-blur"><x-icon name="play" class="size-3" /> Video</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-5">
        <p class="flex items-center gap-1.5 text-xs text-stone-500"><x-icon name="calendar" class="size-3.5" /> {{ $announcement->published_at?->translatedFormat('d F Y') }}</p>
        <h3 class="mt-2 text-lg leading-snug font-bold">
            <a href="{{ route('announcements.show', $announcement) }}" class="after:absolute after:inset-0">{{ $announcement->title }}</a>
        </h3>
        <p class="mt-2 line-clamp-2 text-sm text-stone-600">{{ $announcement->excerpt }}</p>
        <span class="mt-auto inline-flex items-center gap-1 pt-4 text-sm font-semibold text-brand-700">Baca selengkapnya <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" /></span>
    </div>
</article>
