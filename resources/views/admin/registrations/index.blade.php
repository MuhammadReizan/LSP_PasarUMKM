<x-layouts.admin title="Verifikasi Pendaftaran">
    <x-page-header title="Verifikasi Pendaftaran Akun" description="Terima atau tolak pendaftaran pembeli baru. Pembeli hanya dapat bertransaksi setelah diterima." />

    <x-status-tabs route="admin.registrations.index" :counts="$counts" :current="$status"
        :tabs="['pending' => 'Menunggu', 'approved' => 'Diterima', 'rejected' => 'Ditolak', 'all' => 'Semua']" />

    <div class="card overflow-hidden" x-data="{ selected: [] }">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 p-4">
            <form method="GET" class="relative w-full max-w-xs" data-no-loading>
                <input type="hidden" name="status" value="{{ $status }}">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, HP…" class="input py-2 pl-9">
            </form>

            <form method="POST" action="{{ route('admin.registrations.bulk-approve') }}" x-show="selected.length" x-cloak
                data-confirm="Semua pendaftaran terpilih akan diterima." data-confirm-title="Terima pendaftaran massal?">
                @csrf @method('PATCH')
                <template x-for="id in selected"><input type="hidden" name="ids[]" :value="id"></template>
                <button class="btn btn-success btn-sm"><x-icon name="check" class="size-4" /> Terima <span x-text="selected.length"></span> terpilih</button>
            </form>
        </div>

        @if ($users->isEmpty())
            <x-empty-state icon="user-check" title="Tidak ada data" description="{{ $status === 'pending' ? 'Semua pendaftaran sudah diverifikasi. Kerja bagus! 🎉' : 'Belum ada pendaftaran dengan status ini.' }}" />
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            @if ($status === 'pending')
                                <th class="w-10"><input type="checkbox" class="rounded border-stone-300 text-brand-600 focus:ring-brand-500"
                                        @change="selected = $event.target.checked ? {{ $users->pluck('id') }} : []"></th>
                            @endif
                            <th>Pendaftar</th>
                            <th>Kontak & Alamat</th>
                            <th>Tanggal Daftar</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                @if ($status === 'pending')
                                    <td><input type="checkbox" value="{{ $user->id }}" x-model.number="selected" class="rounded border-stone-300 text-brand-600 focus:ring-brand-500"></td>
                                @endif
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-800">{{ $user->initials() }}</span>
                                        <div class="min-w-0">
                                            <p class="font-semibold">{{ $user->name }}</p>
                                            <p class="text-xs text-stone-500">{{ $user->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="max-w-xs">
                                    <p class="flex items-center gap-1.5"><x-icon name="phone" class="size-3.5 text-stone-400" /> {{ $user->phone }}</p>
                                    <p class="mt-0.5 line-clamp-1 text-xs text-stone-500" title="{{ $user->address }}">{{ $user->address }}</p>
                                </td>
                                <td>
                                    <p>{{ $user->created_at->translatedFormat('d M Y') }}</p>
                                    <p class="text-xs text-stone-500">{{ $user->created_at->diffForHumans() }}</p>
                                </td>
                                <td>
                                    <x-status-badge :status="$user->status" />
                                    @if ($user->rejection_reason)
                                        <p class="mt-1 max-w-48 truncate text-xs text-rose-600" title="{{ $user->rejection_reason }}">{{ $user->rejection_reason }}</p>
                                    @endif
                                    @if ($user->orders_count)
                                        <p class="mt-1 text-xs text-stone-500">{{ $user->orders_count }} pesanan</p>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        @if ($user->status->value !== 'approved')
                                            <form method="POST" action="{{ route('admin.registrations.approve', $user) }}" data-confirm="Akun {{ $user->name }} akan diaktifkan dan dapat mulai berbelanja." data-confirm-title="Terima pendaftaran?" data-confirm-button="Terima">
                                                @csrf @method('PATCH')
                                                <button class="btn btn-success btn-sm"><x-icon name="check" class="size-4" /> Terima</button>
                                            </form>
                                        @endif
                                        @if ($user->status->value === 'pending')
                                            <form method="POST" action="{{ route('admin.registrations.reject', $user) }}" data-reject data-reject-title="Tolak pendaftaran {{ $user->name }}?">
                                                @csrf @method('PATCH')
                                                <button class="btn btn-danger-soft btn-sm"><x-icon name="x" class="size-4" /> Tolak</button>
                                            </form>
                                        @endif
                                        @if ($user->status->value === 'approved')
                                            <span class="text-xs text-stone-500">Diverifikasi {{ $user->verified_at?->diffForHumans() }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-stone-100 p-4">{{ $users->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
