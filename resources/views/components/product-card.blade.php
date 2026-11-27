@props(['product'])
@php
    $canBuy = auth()->check() && auth()->user()->isBuyer() && auth()->user()->isApproved();
@endphp
<article class="group relative flex flex-col overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-soft transition duration-300 hover:-translate-y-1 hover:shadow-lift">
    <a href="{{ route('products.show', $product) }}" class="relative block aspect-square overflow-hidden bg-stone-100">
        @if ($product->imageUrl())
            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy"
                class="size-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="flex size-full items-center justify-center text-5xl">{{ $product->category->icon ?? '📦' }}</div>
        @endif

        <div class="absolute top-3 left-3 flex flex-col items-start gap-1.5">
            @if ($product->is_featured)
                <span class="inline-flex items-center gap-1 rounded-full bg-accent-500 px-2.5 py-1 text-[11px] font-bold text-white shadow-sm">
                    <x-icon name="sparkles" class="size-3" /> Unggulan
                </span>
            @endif
            @if (! $product->isInStock())
                <span class="rounded-full bg-ink/85 px-2.5 py-1 text-[11px] font-bold text-white backdrop-blur">Stok habis</span>
            @elseif ($product->isLowStock())
                <span class="rounded-full bg-amber-400 px-2.5 py-1 text-[11px] font-bold text-amber-950">Sisa {{ $product->stock }}</span>
            @endif
        </div>

        @if ($product->hasVideo())
            <span class="absolute right-3 bottom-3 inline-flex size-8 items-center justify-center rounded-full bg-white/90 text-ink shadow backdrop-blur" title="Ada video produk">
                <x-icon name="play" class="ml-0.5 size-3.5" />
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-4">
        <p class="flex items-center gap-1 truncate text-xs font-medium text-brand-700">
            <x-icon name="store" class="size-3.5 shrink-0" /> {{ $product->umkm_name }}
        </p>
        <h3 class="mt-1 line-clamp-2 text-[15px] leading-snug font-semibold text-ink">
            <a href="{{ route('products.show', $product) }}" class="after:absolute after:inset-0">{{ $product->name }}</a>
        </h3>

        <div class="mt-auto flex items-end justify-between gap-2 pt-3">
            <div>
                <p class="text-lg font-extrabold tracking-tight text-ink">{{ rupiah($product->price) }}</p>
                <p class="text-xs text-stone-500">{{ $product->sold_count }} terjual · /{{ $product->unit }}</p>
            </div>

            @if ($canBuy && $product->isInStock())
                <button type="button" x-data="addToCart('{{ route('cart.store', $product) }}')" @click.stop="add()" :disabled="loading"
                    class="relative z-10 inline-flex size-10 items-center justify-center rounded-xl bg-brand-600 text-white shadow-sm transition hover:bg-brand-700 disabled:opacity-60"
                    aria-label="Tambah {{ $product->name }} ke keranjang">
                    <x-icon name="cart" class="size-4.5" x-show="!loading" />
                    <svg x-show="loading" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                </button>
            @endif
        </div>
    </div>
</article>
