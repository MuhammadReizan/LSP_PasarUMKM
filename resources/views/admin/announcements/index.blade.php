<x-layouts.admin title="Pengumuman">
    <x-page-header title="Kelola Pengumuman" description="Informasi, promo, dan pemberitahuan penting untuk pembeli.">
        <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Buat Pengumuman</a>
    </x-page-header>

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-stone-100 p-4" data-no-loading>
            <div class="relative w-full max-w-xs">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari judul…" class="input py-2 pl-9">
            </div>
            <select name="jenis" class="input w-auto py-2 pr-9" onchange="this.form.submit()">
                <option value="">Semua jenis</option>
                @foreach (\App\Models\Announcement::TYPES as $value => $label)
                    <option value="{{ $value }}" @selected(request('jenis') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </form>

        @if ($announcements->isEmpty())
            <x-empty-state icon="megaphone" title="Belum ada pengumuman">
                <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary">Buat Pengumuman</a>
            </x-empty-state>
        @else
            <ul class="divide-y divide-stone-100">
                @foreach ($announcements as $announcement)
                    @php $typeColor = ['info' => 'sky', 'promo' => 'accent', 'penting' => 'rose'][$announcement->type] ?? 'sky'; @endphp
                    <li class="flex flex-col gap-4 p-4 transition hover:bg-stone-50/70 sm:flex-row sm:items-center">
                        <div class="aspect-video w-full shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-brand-600 to-brand-900 sm:w-36">
                            @if ($announcement->imageUrl())
                                <img src="{{ $announcement->imageUrl() }}" class="size-full object-cover" alt="">
                            @else
                                <span class="flex size-full items-center justify-center text-white/40"><x-icon name="megaphone" class="size-8" /></span>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-badge :color="$typeColor">{{ $announcement->typeLabel() }}</x-badge>
                                @if ($announcement->is_pinned)<x-badge color="stone" :dot="false"><x-icon name="pin" class="size-3" /> Disematkan</x-badge>@endif
                                @if ($announcement->youtubeEmbed())<x-badge color="stone" :dot="false"><x-icon name="video" class="size-3" /> Video</x-badge>@endif
                                @if (! $announcement->is_published)
                                    <x-badge color="stone">Draf</x-badge>
                                @elseif ($announcement->isScheduled())
                                    <x-badge color="violet">Terjadwal {{ $announcement->published_at->translatedFormat('d M, H:i') }}</x-badge>
                                @endif
                            </div>
                            <p class="mt-1.5 truncate font-bold">{{ $announcement->title }}</p>
                            <p class="truncate text-sm text-stone-500">{{ $announcement->excerpt }}</p>
                            <p class="mt-1 text-xs text-stone-400">{{ $announcement->author->name ?? 'Admin' }} · {{ ($announcement->published_at ?? $announcement->created_at)->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                        <div class="flex shrink-0 gap-1">
                            @if ($announcement->isLive())
                                <a href="{{ route('announcements.show', $announcement) }}" target="_blank" class="btn-icon" title="Lihat di halaman publik"><x-icon name="eye" class="size-4.5" /></a>
                            @elseif ($announcement->isScheduled())
                                <span class="btn-icon cursor-not-allowed text-stone-300" title="Belum tayang untuk pembeli — terjadwal {{ $announcement->published_at->translatedFormat('d M Y, H:i') }}">
                                    <x-icon name="eye-off" class="size-4.5" />
                                </span>
                            @endif
                            <a href="{{ route('admin.announcements.edit', $announcement) }}" class="btn-icon" title="Edit"><x-icon name="edit" class="size-4.5" /></a>
                            <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}" data-confirm="Pengumuman “{{ $announcement->title }}” akan dihapus permanen." data-confirm-title="Hapus pengumuman?" data-confirm-button="Hapus" data-variant="danger">
                                @csrf @method('DELETE')
                                <button class="btn-icon hover:bg-rose-50 hover:text-rose-600" title="Hapus"><x-icon name="trash" class="size-4.5" /></button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-stone-100 p-4">{{ $announcements->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
