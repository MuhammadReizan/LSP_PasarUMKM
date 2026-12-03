@props(['title' => null, 'heading', 'subheading' => null, 'wide' => false])
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Panel visual --}}
        <div class="relative hidden overflow-hidden bg-brand-950 lg:block">
            <img src="https://images.unsplash.com/photo-1488459716781-31db52582fe9?w=1400&h=1800&fit=crop&q=80" alt="" class="absolute inset-0 size-full object-cover opacity-40">
            <div class="absolute inset-0 bg-gradient-to-t from-brand-950 via-brand-950/60 to-brand-950/20"></div>
            <div class="relative flex h-full flex-col justify-between p-12 text-white">
                <a href="{{ route('home') }}">@include('partials.logo', ['dark' => true])</a>
                <div>
                    <p class="max-w-md text-3xl leading-snug font-bold">Setiap pembelian di sini langsung sampai ke dapur dan bengkel kerja UMKM.</p>
                    <ul class="mt-8 space-y-3 border-t border-white/15 pt-6 text-sm text-white/80">
                        @foreach ([['shield', 'Akun pembeli diverifikasi sebelum bisa bertransaksi'], ['wallet', 'Bukti transfer dicek manual oleh admin'], ['truck', 'Status pesanan dapat dipantau sampai diterima']] as [$icon, $text])
                            <li class="flex items-center gap-3"><x-icon :name="$icon" class="size-4.5 shrink-0 text-accent-300" /> {{ $text }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        {{-- Panel form --}}
        <div class="flex flex-col px-5 py-8 sm:px-10">
            <div class="flex items-center justify-between">
                <a href="{{ route('home') }}" class="lg:hidden">@include('partials.logo')</a>
                <a href="{{ route('home') }}" class="ml-auto inline-flex items-center gap-1.5 text-sm font-semibold text-stone-500 hover:text-ink"><x-icon name="arrow-left" class="size-4" /> Kembali ke toko</a>
            </div>

            <div class="flex flex-1 items-center justify-center py-10">
                <div class="w-full {{ $wide ? 'max-w-xl' : 'max-w-md' }} animate-fade-up">
                    <h1 class="text-3xl font-extrabold tracking-tight">{{ $heading }}</h1>
                    @if ($subheading)
                        <p class="mt-2 text-stone-600">{{ $subheading }}</p>
                    @endif
                    <div class="mt-8">{{ $slot }}</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
