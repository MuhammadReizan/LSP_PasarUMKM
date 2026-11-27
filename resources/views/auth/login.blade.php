<x-layouts.auth title="Masuk" heading="Selamat datang kembali 👋" subheading="Masuk untuk melanjutkan belanja produk UMKM.">
    @if ($errors->any())
        <x-alert type="danger" class="mb-5">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-field name="email" type="email" label="Email" icon="mail" placeholder="nama@email.com" autocomplete="email" autofocus required />

        <div x-data="{ show: false }">
            <label for="password" class="label">Kata sandi</label>
            <div class="relative">
                <x-icon name="shield" class="pointer-events-none absolute top-1/2 left-3.5 size-4.5 -translate-y-1/2 text-stone-400" />
                <input id="password" name="password" :type="show ? 'text' : 'password'" required autocomplete="current-password" class="input pr-11 pl-10" placeholder="••••••••">
                <button type="button" @click="show = !show" class="absolute top-1/2 right-2 -translate-y-1/2 rounded-lg p-1.5 text-stone-400 hover:text-stone-700" :aria-label="show ? 'Sembunyikan' : 'Tampilkan'">
                    <x-icon name="eye" class="size-4.5" x-show="!show" />
                    <x-icon name="eye-off" class="size-4.5" x-show="show" x-cloak />
                </button>
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="remember" class="rounded border-stone-300 text-brand-600 focus:ring-brand-500"> Ingat saya
        </label>

        <button type="submit" class="btn btn-primary btn-lg w-full">Masuk <x-icon name="login" class="size-4.5" /></button>
    </form>

    <p class="mt-6 text-center text-sm text-stone-600">
        Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-brand-700 hover:underline">Daftar sekarang</a>
    </p>
    <p class="mt-2 text-center text-sm text-stone-600">
        Sudah daftar? <a href="{{ route('registration.check') }}" class="font-bold text-brand-700 hover:underline">Cek status pendaftaran</a>
    </p>

    {{-- Akun demo untuk keperluan uji/presentasi --}}
    @if (app()->isLocal())
        <div class="mt-8 rounded-2xl border border-dashed border-stone-300 bg-white p-4" x-data>
            <p class="mb-3 flex items-center gap-1.5 text-xs font-bold tracking-wide text-stone-500 uppercase"><x-icon name="zap" class="size-3.5" /> Akun demo (mode lokal)</p>
            <div class="grid grid-cols-3 gap-2">
                @foreach ([['Admin', 'admin@umkm.test'], ['Pembeli', 'pembeli@umkm.test'], ['Pending', 'dewi@umkm.test']] as [$label, $email])
                    <button type="button" class="btn btn-outline btn-sm"
                        @click="document.getElementById('email').value='{{ $email }}'; document.getElementById('password').value='password'">{{ $label }}</button>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-stone-400">Kata sandi semua akun: <code>password</code></p>
        </div>
    @endif
</x-layouts.auth>
