{{-- Lonceng notifikasi: data di-polling dari server setiap 15 detik --}}
<div class="relative" x-data="notifier('{{ route('notifications.poll') }}')" @keydown.escape.window="open = false">
    <button type="button" @click="open = !open" class="btn-icon relative" aria-label="Notifikasi">
        <x-icon name="bell" class="size-5" />
        <span x-show="unread > 0" x-cloak x-text="unread > 9 ? '9+' : unread"
            class="absolute -top-0.5 -right-0.5 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-accent-500 px-1 text-[10px] font-bold text-white ring-2 ring-white"></span>
    </button>

    <div x-show="open" x-cloak @click.outside="open = false"
        x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
        class="absolute right-0 z-50 mt-2 w-[22rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-lift">
        <div class="flex items-center justify-between border-b border-stone-100 px-4 py-3">
            <p class="text-sm font-bold">Notifikasi</p>
            <form method="POST" action="{{ route('notifications.read-all') }}" data-no-loading x-show="unread > 0">
                @csrf
                <button class="text-xs font-semibold text-brand-700 hover:underline">Tandai semua dibaca</button>
            </form>
        </div>

        <div class="max-h-96 overflow-y-auto">
            <template x-if="loaded && items.length === 0">
                <p class="px-4 py-10 text-center text-sm text-stone-500">Belum ada notifikasi.</p>
            </template>
            <template x-for="item in items" :key="item.id">
                <a :href="item.url" class="flex gap-3 border-b border-stone-50 px-4 py-3 transition hover:bg-stone-50" :class="!item.read && 'bg-brand-50/50'">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full"
                        :class="{ 'bg-emerald-500': item.type === 'success', 'bg-rose-500': item.type === 'danger', 'bg-amber-500': item.type === 'warning', 'bg-sky-500': item.type === 'info', 'opacity-30': item.read }"></span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-ink" x-text="item.title"></span>
                        <span class="line-clamp-2 block text-xs text-stone-600" x-text="item.message"></span>
                        <span class="mt-1 block text-[11px] text-stone-400" x-text="item.time"></span>
                    </span>
                </a>
            </template>
        </div>

        <a href="{{ route('notifications.index') }}" class="block border-t border-stone-100 px-4 py-2.5 text-center text-xs font-semibold text-stone-600 hover:bg-stone-50">Lihat semua notifikasi</a>
    </div>
</div>
