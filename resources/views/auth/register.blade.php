<x-layouts.auth title="Daftar Akun" heading="Buat akun pembeli" subheading="Pendaftaran gratis. Admin akan memverifikasi akun Anda maksimal 1×24 jam." wide>
    {{-- Langkah alur pendaftaran --}}
    <ol class="mb-8 grid grid-cols-3 gap-2 text-xs font-semibold">
        @foreach (['Isi data', 'Verifikasi admin', 'Mulai belanja'] as $i => $step)
            <li class="flex flex-col gap-2">
                <span class="h-1.5 rounded-full {{ $i === 0 ? 'bg-brand-500' : 'bg-stone-200' }}"></span>
                <span class="{{ $i === 0 ? 'text-brand-700' : 'text-stone-400' }}">{{ $i + 1 }}. {{ $step }}</span>
            </li>
        @endforeach
    </ol>

    @if ($errors->any())
        <x-alert type="danger" title="Periksa kembali formulir" class="mb-5">Terdapat {{ $errors->count() }} isian yang belum sesuai.</x-alert>
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-5" x-data="{ pw: '' }">
        @csrf
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="name" label="Nama lengkap" icon="user" placeholder="Sesuai KTP" autocomplete="name" required class="sm:col-span-2" />
            <x-field name="email" type="email" label="Email" icon="mail" placeholder="nama@email.com" autocomplete="email" required />
            <x-field name="phone" type="tel" label="Nomor HP / WhatsApp" icon="phone" placeholder="081234567890" autocomplete="tel" required />
            <x-field name="address" type="textarea" label="Alamat lengkap" placeholder="Jalan, RT/RW, kelurahan, kecamatan, kota" hint="Digunakan sebagai alamat pengiriman default." required class="sm:col-span-2" />

            <div>
                <label for="password" class="label">Kata sandi <span class="text-rose-500">*</span></label>
                <input id="password" name="password" type="password" x-model="pw" required autocomplete="new-password" class="input @error('password') input-error @enderror">
                {{-- indikator kekuatan kata sandi --}}
                <div class="mt-2 grid grid-cols-4 gap-1">
                    <template x-for="i in 4">
                        <span class="h-1 rounded-full transition"
                            :class="i <= ((pw.length >= 8) + /[A-Za-z]/.test(pw) + /\d/.test(pw) + /[^A-Za-z0-9]/.test(pw)) ? (pw.length >= 8 && /\d/.test(pw) && /[A-Za-z]/.test(pw) ? 'bg-emerald-500' : 'bg-amber-400') : 'bg-stone-200'"></span>
                    </template>
                </div>
                @error('password')
                    <p class="error-text"><x-icon name="alert" class="size-3.5" /> {{ $message }}</p>
                @else
                    <p class="hint">Minimal 8 karakter, kombinasi huruf & angka.</p>
                @enderror
            </div>
            <x-field name="password_confirmation" type="password" label="Ulangi kata sandi" autocomplete="new-password" required />
        </div>

        <label class="flex items-start gap-2.5 text-sm text-stone-600">
            <input type="checkbox" name="terms" value="1" @checked(old('terms')) class="mt-0.5 rounded border-stone-300 text-brand-600 focus:ring-brand-500">
            <span>Saya menyatakan data di atas benar dan menyetujui syarat & ketentuan Pasar UMKM.</span>
        </label>
        @error('terms')
            <p class="error-text -mt-3"><x-icon name="alert" class="size-3.5" /> {{ $message }}</p>
        @enderror

        <button type="submit" class="btn btn-primary btn-lg w-full">Daftar Sekarang</button>
    </form>

    <p class="mt-6 text-center text-sm text-stone-600">
        Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-brand-700 hover:underline">Masuk</a>
    </p>
</x-layouts.auth>
