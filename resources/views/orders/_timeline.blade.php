{{-- Progress pesanan: dipakai di halaman pembeli & admin --}}
@php
    $failed = in_array($order->status, [\App\Enums\OrderStatus::Rejected, \App\Enums\OrderStatus::Cancelled], true);
    $current = $order->status->step();
    $icons = ['receipt', 'wallet', 'shield', 'package', 'truck', 'check-circle'];
    $times = [$order->created_at, $order->verified_at, $order->payments->first()?->created_at, $order->paid_at, $order->shipped_at, $order->completed_at];
@endphp

@if ($failed)
    <div class="flex items-center gap-4 rounded-2xl border border-rose-200 bg-rose-50 p-5">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-rose-500 text-white"><x-icon name="x-circle" class="size-6" /></span>
        <div>
            <p class="font-bold text-rose-900">Pesanan {{ strtolower($order->status->label()) }}</p>
            <p class="text-sm text-rose-800">{{ $order->rejection_reason ?? $order->status->description() }}</p>
            <p class="mt-1 text-xs text-rose-700/80">{{ ($order->cancelled_at ?? $order->verified_at)?->translatedFormat('d F Y, H:i') }}</p>
        </div>
    </div>
@else
    <ol class="grid grid-cols-6 gap-1">
        @foreach (\App\Enums\OrderStatus::timeline() as $i => $step)
            @php $done = $i <= $current; @endphp
            <li class="flex flex-col items-center text-center">
                <div class="flex w-full items-center">
                    <span class="h-1 flex-1 rounded-full {{ $i === 0 ? 'opacity-0' : ($done ? 'bg-brand-500' : 'bg-stone-200') }}"></span>
                    <span @class([
                        'flex size-10 shrink-0 items-center justify-center rounded-full transition sm:size-11',
                        'bg-brand-600 text-white shadow-md shadow-brand-600/30' => $done && $i !== $current,
                        'bg-accent-500 text-white ring-4 ring-accent-100' => $i === $current,
                        'bg-stone-100 text-stone-400' => ! $done,
                    ])>
                        <x-icon :name="$icons[$i]" class="size-4.5" />
                    </span>
                    <span class="h-1 flex-1 rounded-full {{ $i === 5 ? 'opacity-0' : ($i < $current ? 'bg-brand-500' : 'bg-stone-200') }}"></span>
                </div>
                <p class="mt-2 text-[11px] leading-tight font-semibold sm:text-xs {{ $done ? 'text-ink' : 'text-stone-400' }}">{{ $step->label() }}</p>
                <p class="hidden text-[11px] text-stone-400 sm:block">{{ $done && $times[$i] ? $times[$i]->translatedFormat('d M, H:i') : '' }}</p>
            </li>
        @endforeach
    </ol>
@endif
