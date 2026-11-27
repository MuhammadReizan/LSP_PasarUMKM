<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · @yield('title') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-paper px-6 py-16">
    {{-- Halaman alert yang ramah ketika aplikasi mengalami masalah --}}
    <div class="w-full max-w-lg text-center">
        <div class="mx-auto flex size-20 items-center justify-center rounded-3xl @yield('tone', 'bg-amber-100 text-amber-600')">
            <x-icon :name="View::yieldContent('icon', 'alert')" class="size-10" />
        </div>
        <p class="mt-6 text-sm font-bold tracking-widest text-stone-400 uppercase">Kode @yield('code')</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">@yield('title')</h1>
        <p class="mt-3 text-stone-600">@yield('message')</p>

        @hasSection('extra')
            <div class="mt-6">@yield('extra')</div>
        @endif

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-outline"><x-icon name="arrow-left" class="size-4" /> Kembali</a>
            <a href="{{ url('/') }}" class="btn btn-primary"><x-icon name="home" class="size-4" /> Ke Beranda</a>
        </div>
        <p class="mt-10 text-xs text-stone-400">Butuh bantuan? Hubungi {{ config('umkm.store.email') }} · {{ now()->format('d/m/Y H:i') }}</p>
    </div>
</body>
</html>
