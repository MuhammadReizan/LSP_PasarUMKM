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
                    <p class="text-3xl leading-snug font-bold">“Setiap rupiah yang Anda belanjakan di sini kembali ke dapur dan bengkel kerja keluarga UMKM.”</p>
                    <div class="mt-8 grid grid-cols-3 gap-4">
                        @foreach ([['shield', 'Akun terverifikasi'], ['wallet', 'Pembayaran dicek admin'], ['truck', 'Lacak pesanan']] as [$icon, $text])
                            <div class="rounded-2xl bg-white/10 p-4 backdrop-blur">
                                <x-icon :name="$icon" class="size-5 text-accent-400" />
                                <p class="mt-2 text-sm font-semibold">{{ $text }}</p>
                            </div>
                        @endforeach
                    </div>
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
