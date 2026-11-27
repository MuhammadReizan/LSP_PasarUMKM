<x-layouts.auth title="Cek Status Pendaftaran" heading="Cek status pendaftaran" subheading="Masukkan email dan nomor HP yang Anda gunakan saat mendaftar.">
    <form method="GET" action="{{ route('registration.check') }}" class="space-y-5" data-no-loading>
        <x-field name="email" type="email" label="Email" icon="mail" :value="request('email')" placeholder="nama@email.com" required />
        <x-field name="phone" type="tel" label="Nomor HP" icon="phone" :value="request('phone')" placeholder="081234567890" required />
        <button class="btn btn-primary btn-lg w-full"><x-icon name="search" class="size-4.5" /> Cek Status</button>
    </form>

    @if ($result === false)
        <x-alert type="warning" title="Data tidak ditemukan" class="mt-6">
            Tidak ada pendaftaran dengan kombinasi email & nomor HP tersebut. Pastikan data benar atau <a href="{{ route('register') }}" class="font-bold underline">daftar baru</a>.
        </x-alert>
    @elseif ($result)
        @php $status = $result->status; @endphp
        <div class="mt-6 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-soft">
            <div class="flex items-center gap-4 p-5">
                <span @class([
                    'flex size-12 items-center justify-center rounded-2xl',
                    'bg-amber-100 text-amber-600' => $status->value === 'pending',
                    'bg-emerald-100 text-emerald-600' => $status->value === 'approved',
                    'bg-rose-100 text-rose-600' => $status->value === 'rejected',
                ])>
                    <x-icon :name="['pending' => 'clock', 'approved' => 'check-circle', 'rejected' => 'x-circle'][$status->value]" class="size-6" />
                </span>
                <div>
                    <p class="text-xs text-stone-500">Status pendaftaran</p>
                    <p class="text-lg font-bold">{{ $status->label() }}</p>
                </div>
            </div>
            <div class="space-y-2 border-t border-stone-100 bg-stone-50/60 p-5 text-sm">
                <p class="flex justify-between"><span class="text-stone-500">Didaftarkan</span> <span class="font-medium">{{ $result->created_at->translatedFormat('d F Y, H:i') }}</span></p>
                @if ($result->verified_at)
                    <p class="flex justify-between"><span class="text-stone-500">Diverifikasi</span> <span class="font-medium">{{ $result->verified_at->translatedFormat('d F Y, H:i') }}</span></p>
                @endif
                @if ($status->value === 'rejected')
                    <p class="rounded-lg bg-rose-50 p-3 text-rose-800"><b>Alasan:</b> {{ $result->rejection_reason }}</p>
                @endif
            </div>
            <div class="border-t border-stone-100 p-4">
                @if ($status->value === 'approved')
                    <a href="{{ route('login') }}" class="btn btn-primary w-full">Masuk & mulai belanja</a>
                @elseif ($status->value === 'rejected')
                    <a href="{{ route('login') }}" class="btn btn-outline w-full">Masuk untuk memperbaiki data</a>
                @else
                    <p class="text-center text-sm text-stone-500">Mohon tunggu, admin akan memverifikasi maksimal 1×24 jam.</p>
                @endif
            </div>
        </div>
    @endif
</x-layouts.auth>
