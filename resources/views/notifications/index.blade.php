@php $layout = auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.app'; @endphp
<x-dynamic-component :component="$layout" title="Notifikasi">
    <div class="{{ auth()->user()->isAdmin() ? 'max-w-3xl' : 'mx-auto max-w-3xl px-4 py-10 sm:px-6' }}">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight">Notifikasi</h1>
                <p class="mt-1 text-stone-600">Pembaruan status akun, pesanan, dan pembayaran.</p>
            </div>
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button class="btn btn-outline btn-sm"><x-icon name="check" class="size-4" /> Tandai semua dibaca</button>
                </form>
            @endif
        </div>

        <div class="card mt-6 divide-y divide-stone-100 overflow-hidden">
            @forelse ($notifications as $notification)
                @php
                    $type = $notification->data['type'] ?? 'info';
                    $style = ['success' => ['bg-emerald-100 text-emerald-600', 'check-circle'], 'danger' => ['bg-rose-100 text-rose-600', 'x-circle'], 'warning' => ['bg-amber-100 text-amber-600', 'alert'], 'info' => ['bg-sky-100 text-sky-600', 'bell']][$type] ?? ['bg-sky-100 text-sky-600', 'bell'];
                @endphp
                <a href="{{ route('notifications.read', $notification->id) }}" class="flex gap-4 px-5 py-4 transition hover:bg-stone-50 {{ $notification->read_at ? '' : 'bg-brand-50/40' }}">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $style[0] }}"><x-icon :name="$style[1]" class="size-5" /></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-3">
                            <p class="font-semibold">{{ $notification->data['title'] ?? 'Notifikasi' }}</p>
                            @unless ($notification->read_at)<span class="mt-1.5 size-2 shrink-0 rounded-full bg-accent-500"></span>@endunless
                        </div>
                        <p class="text-sm text-stone-600">{{ $notification->data['message'] ?? '' }}</p>
                        <p class="mt-1 text-xs text-stone-400">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                </a>
            @empty
                <x-empty-state icon="bell" title="Belum ada notifikasi" description="Kami akan memberi tahu Anda setiap ada perubahan status." />
            @endforelse
        </div>
        <div class="mt-6">{{ $notifications->links() }}</div>
    </div>
</x-dynamic-component>
