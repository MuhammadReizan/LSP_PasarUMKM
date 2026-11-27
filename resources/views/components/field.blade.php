@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'icon' => null,
    'required' => false,
])
@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $old = old($name, $value);
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="label">
            {{ $label }} @if ($required)<span class="text-rose-500">*</span>@endif
        </label>
    @endif

    <div class="relative">
        @if ($icon)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400">
                <x-icon :name="$icon" class="size-4.5" />
            </span>
        @endif

        @if ($type === 'textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" @required($required)
                {{ $attributes->except(['class', 'id'])->merge(['rows' => 3, 'class' => 'input '.($hasError ? 'input-error' : '')]) }}>{{ $old }}</textarea>
        @else
            <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : $old }}" @required($required)
                {{ $attributes->except(['class', 'id'])->merge(['class' => 'input '.($icon ? 'pl-10 ' : '').($hasError ? 'input-error' : '')]) }}>
        @endif
    </div>

    @error($name)
        <p class="error-text"><x-icon name="alert" class="size-3.5" /> {{ $message }}</p>
    @else
        @if ($hint)
            <p class="hint">{{ $hint }}</p>
        @endif
    @enderror
</div>
