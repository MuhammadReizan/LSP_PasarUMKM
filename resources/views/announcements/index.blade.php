<x-layouts.app title="Pengumuman">
    <section class="border-b border-stone-200/70 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <div>
                    <p class="text-sm font-bold tracking-wide text-accent-600 uppercase">Kabar Pasar UMKM</p>
                    <h1 class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">Pengumuman</h1>
                    <p class="mt-2 text-stone-600">Informasi terbaru, promo, dan pemberitahuan penting dari admin.</p>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach (['' => 'Semua'] + \App\Models\Announcement::TYPES as $value => $label)
                        <a href="{{ route('announcements.index', array_filter(['jenis' => $value])) }}" @class(['tab', 'tab-active' => request('jenis', '') === $value])>{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @if ($announcements->isEmpty())
            <div class="card"><x-empty-state icon="megaphone" title="Belum ada pengumuman" description="Pengumuman dari admin akan tampil di sini." /></div>
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($announcements as $announcement)
                    @include('announcements._card')
                @endforeach
            </div>
            <div class="mt-10">{{ $announcements->links() }}</div>
        @endif
    </div>
</x-layouts.app>
