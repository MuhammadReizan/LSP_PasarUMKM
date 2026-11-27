<x-layouts.app :title="$announcement->title">
    @php $typeColor = ['info' => 'sky', 'promo' => 'accent', 'penting' => 'rose'][$announcement->type] ?? 'sky'; @endphp

    <article class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <a href="{{ route('announcements.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-stone-500 hover:text-ink">
            <x-icon name="arrow-left" class="size-4" /> Semua pengumuman
        </a>

        <div class="mt-6 flex flex-wrap items-center gap-2">
            <x-badge :color="$typeColor">{{ $announcement->typeLabel() }}</x-badge>
            @if ($announcement->is_pinned)
                <x-badge color="stone" :dot="false"><x-icon name="pin" class="size-3" /> Disematkan</x-badge>
            @endif
        </div>

        <h1 class="mt-4 text-3xl leading-tight font-extrabold tracking-tight sm:text-4xl">{{ $announcement->title }}</h1>

        <div class="mt-4 flex items-center gap-3 text-sm text-stone-500">
            <span class="flex size-8 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">{{ $announcement->author?->initials() ?? 'A' }}</span>
            <span>{{ $announcement->author->name ?? 'Admin' }}</span>
            <span>·</span>
            <time>{{ $announcement->published_at?->translatedFormat('l, d F Y') }}</time>
        </div>

        @if ($announcement->imageUrl())
            <img src="{{ $announcement->imageUrl() }}" alt="" class="mt-8 aspect-[16/9] w-full rounded-3xl object-cover shadow-soft">
        @endif

        <div class="prose-umkm mt-8 text-[17px]">
            @foreach (preg_split("/\n\s*\n/", trim($announcement->content)) as $paragraph)
                <p>{!! nl2br(e($paragraph)) !!}</p>
            @endforeach
        </div>

        @if ($announcement->youtubeEmbed())
            <div class="mt-8 aspect-video overflow-hidden rounded-3xl bg-black shadow-lift">
                <iframe src="{{ $announcement->youtubeEmbed() }}" class="size-full" title="Video pengumuman" loading="lazy"
                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
            </div>
        @endif
    </article>

    @if ($others->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="mb-6 text-2xl font-extrabold tracking-tight">Pengumuman Lainnya</h2>
            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($others as $announcement)
                    @include('announcements._card')
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
