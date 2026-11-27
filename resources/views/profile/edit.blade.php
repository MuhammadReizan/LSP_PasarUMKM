@php $layout = auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.app'; @endphp
<x-dynamic-component :component="$layout" title="Profil Saya">
    <div class="{{ auth()->user()->isAdmin() ? '' : 'mx-auto max-w-4xl px-4 py-10 sm:px-6' }}">
        <h1 class="text-3xl font-extrabold tracking-tight">Profil Saya</h1>
        <p class="mt-1 text-stone-600">Kelola data diri dan keamanan akun Anda.</p>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="card card-body text-center lg:self-start">
                @if ($user->avatarUrl())
                    <img src="{{ $user->avatarUrl() }}" class="mx-auto size-24 rounded-full object-cover ring-4 ring-brand-50" alt="">
                @else
                    <span class="mx-auto flex size-24 items-center justify-center rounded-full bg-brand-100 text-3xl font-bold text-brand-800 ring-4 ring-brand-50">{{ $user->initials() }}</span>
                @endif
                <p class="mt-4 text-lg font-bold">{{ $user->name }}</p>
                <p class="text-sm text-stone-500">{{ $user->email }}</p>
                <div class="mt-3 flex justify-center gap-2">
                    <x-badge color="brand">{{ $user->role->label() }}</x-badge>
                    <x-status-badge :status="$user->status" />
                </div>
                <dl class="mt-6 space-y-2 border-t border-stone-100 pt-4 text-left text-sm">
                    <div class="flex justify-between"><dt class="text-stone-500">Bergabung</dt><dd class="font-medium">{{ $user->created_at->translatedFormat('d M Y') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Login terakhir</dt><dd class="font-medium">{{ $user->last_login_at?->diffForHumans() ?? '-' }}</dd></div>
                    @if ($user->isBuyer())
                        <div class="flex justify-between"><dt class="text-stone-500">Total pesanan</dt><dd class="font-medium">{{ $user->orders()->count() }}</dd></div>
                    @endif
                </dl>
            </div>

            <div class="space-y-6 lg:col-span-2">
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="card card-body space-y-5">
                    @csrf @method('PUT')
                    <h2 class="text-lg font-bold">Data Diri</h2>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field name="name" label="Nama lengkap" :value="$user->name" required />
                        <x-field name="email" type="email" label="Email" :value="$user->email" required />
                        <x-field name="phone" label="Nomor HP" :value="$user->phone" />
                        <div x-data="filePreview()">
                            <label class="label">Foto profil</label>
                            <input type="file" name="avatar" accept="image/*" data-max-mb="1" @change="pick" class="block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                            @error('avatar')<p class="error-text">{{ $message }}</p>@else<p class="hint">JPG/PNG maks. 1 MB</p>@enderror
                        </div>
                        <x-field name="address" type="textarea" label="Alamat" :value="$user->address" class="sm:col-span-2" />
                    </div>
                    <div class="flex justify-end"><button class="btn btn-primary">Simpan Perubahan</button></div>
                </form>

                <form method="POST" action="{{ route('profile.password') }}" class="card card-body space-y-5">
                    @csrf @method('PUT')
                    <h2 class="text-lg font-bold">Ubah Kata Sandi</h2>
                    <div class="grid gap-5 sm:grid-cols-3">
                        <x-field name="current_password" type="password" label="Kata sandi saat ini" autocomplete="current-password" required />
                        <x-field name="password" type="password" label="Kata sandi baru" autocomplete="new-password" required />
                        <x-field name="password_confirmation" type="password" label="Ulangi kata sandi baru" autocomplete="new-password" required />
                    </div>
                    <div class="flex justify-end"><button class="btn btn-primary">Ubah Kata Sandi</button></div>
                </form>
            </div>
        </div>
    </div>
</x-dynamic-component>
