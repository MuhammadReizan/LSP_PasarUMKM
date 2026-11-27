<x-layouts.app title="Status Akun">
    @php $status = $user->status->value; @endphp

    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
        <div class="card overflow-hidden">
            <div @class([
                'relative px-6 py-10 text-center sm:px-10',
                'bg-gradient-to-br from-amber-50 to-amber-100/60' => $status === 'pending',
                'bg-gradient-to-br from-emerald-50 to-emerald-100/60' => $status === 'approved',
                'bg-gradient-to-br from-rose-50 to-rose-100/60' => $status === 'rejected',
            ])>
                <div @class([
                    'mx-auto flex size-20 items-center justify-center rounded-3xl shadow-sm',
                    'bg-amber-400 text-white' => $status === 'pending',
                    'bg-emerald-500 text-white' => $status === 'approved',
                    'bg-rose-500 text-white' => $status === 'rejected',
                ])>
                    <x-icon :name="['pending' => 'clock', 'approved' => 'check-circle', 'rejected' => 'x-circle'][$status]" class="size-10" />
                </div>
                <p class="mt-5 text-sm font-semibold text-stone-500">Status pendaftaran akun</p>
                <h1 class="mt-1 text-3xl font-extrabold tracking-tight">{{ $user->status->label() }}</h1>
                <p class="mx-auto mt-3 max-w-md text-stone-600">
                    @switch($status)
                        @case('pending') Terima kasih telah mendaftar, {{ $user->name }}! Admin sedang memeriksa data Anda. Halaman ini akan memberi tahu Anda begitu akun diverifikasi. @break
                        @case('approved') Akun Anda sudah aktif. Selamat berbelanja produk UMKM pilihan! @break
                        @case('rejected') Mohon maaf, pendaftaran Anda belum dapat kami terima. Perbaiki data di bawah lalu ajukan ulang. @break
                    @endswitch
                </p>
                @if ($status === 'approved')
                    <a href="{{ route('products.index') }}" class="btn btn-primary btn-lg mt-6">Mulai Belanja <x-icon name="arrow-right" class="size-4.5" /></a>
                @endif
            </div>

            {{-- Timeline verifikasi --}}
            <div class="card-body">
                <h2 class="mb-5 text-sm font-bold tracking-wide text-stone-500 uppercase">Riwayat verifikasi</h2>
                <ol class="relative space-y-6 border-l-2 border-stone-200 pl-6">
                    @foreach ($steps as $i => $step)
                        @php $failed = $status === 'rejected' && $i === 2; @endphp
                        <li class="relative">
                            <span @class([
                                'absolute top-0.5 -left-[33px] flex size-5 items-center justify-center rounded-full ring-4 ring-white',
                                'bg-rose-500 text-white' => $failed,
                                'bg-brand-500 text-white' => $step['done'] && ! $failed,
                                'bg-stone-200' => ! $step['done'],
                            ])>
                                @if ($step['done'])<x-icon :name="$failed ? 'x' : 'check'" class="size-3" />@endif
                            </span>
                            <p class="font-semibold {{ $step['done'] ? 'text-ink' : 'text-stone-400' }}">{{ $step['label'] }}</p>
                            <p class="text-sm text-stone-500">{{ $step['time'] ? $step['time']->translatedFormat('d F Y, H:i') : 'Menunggu…' }}</p>
                        </li>
                    @endforeach
                </ol>

                @if ($status === 'rejected')
                    <x-alert type="danger" title="Alasan penolakan" class="mt-8">{{ $user->rejection_reason }}</x-alert>

                    <form method="POST" action="{{ route('account.resubmit') }}" class="mt-6 space-y-4 rounded-2xl border border-stone-200 p-5">
                        @csrf @method('PUT')
                        <h3 class="font-bold">Perbaiki data & ajukan ulang</h3>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-field name="name" label="Nama lengkap" :value="$user->name" required />
                            <x-field name="phone" label="Nomor HP" :value="$user->phone" required />
                            <x-field name="address" type="textarea" label="Alamat lengkap" :value="$user->address" required class="sm:col-span-2" />
                        </div>
                        <button class="btn btn-primary"><x-icon name="refresh" class="size-4" /> Ajukan Ulang</button>
                    </form>
                @endif

                <dl class="mt-8 grid gap-4 rounded-2xl bg-stone-50 p-5 text-sm sm:grid-cols-2">
                    <div><dt class="text-stone-500">Nama</dt><dd class="font-semibold">{{ $user->name }}</dd></div>
                    <div><dt class="text-stone-500">Email</dt><dd class="font-semibold">{{ $user->email }}</dd></div>
                    <div><dt class="text-stone-500">Nomor HP</dt><dd class="font-semibold">{{ $user->phone }}</dd></div>
                    <div><dt class="text-stone-500">Alamat</dt><dd class="font-semibold">{{ $user->address }}</dd></div>
                </dl>
            </div>
        </div>

        @if ($status === 'pending')
            {{-- Muat ulang otomatis saat notifikasi verifikasi masuk --}}
            <div x-data x-init="setInterval(async () => { const r = await fetch('{{ route('notifications.poll') }}', {headers:{Accept:'application/json'}}); const d = await r.json(); if (d.unread > {{ $user->unreadNotifications()->count() }}) location.reload(); }, 15000)"></div>
            <p class="mt-4 text-center text-xs text-stone-400"><x-icon name="refresh" class="inline size-3.5 animate-spin [animation-duration:3s]" /> Halaman diperbarui otomatis saat status berubah</p>
        @endif
    </div>
</x-layouts.app>
