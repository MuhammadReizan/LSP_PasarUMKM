@props(['icon' => 'package', 'title', 'description' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 py-14 text-center']) }}>
    <div class="mb-4 flex size-14 items-center justify-center rounded-2xl bg-stone-100 text-stone-400">
        <x-icon :name="$icon" class="size-7" />
    </div>
    <h3 class="text-base font-bold text-stone-800">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-stone-500">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
