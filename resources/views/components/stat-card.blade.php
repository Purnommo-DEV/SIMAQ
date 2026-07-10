@props([
    'label',
    'value',
    'description' => null,
    'icon' => 'circle',
    'tone' => null,
])

@php
    $tones = [
        'emerald' => 'from-emerald-600 to-teal-600 text-white',
        'gold' => 'from-amber-400 to-yellow-500 text-amber-950',
        'blue' => 'from-sky-500 to-blue-600 text-white',
        'purple' => 'from-purple-500 to-fuchsia-600 text-white',
        'orange' => 'from-orange-500 to-amber-500 text-white',
    ];
    $toneKeys = array_keys($tones);
    $tone ??= $toneKeys[crc32($label) % count($toneKeys)];
    $toneClass = $tones[$tone] ?? $tones['emerald'];
@endphp

<div {{ $attributes->merge(['class' => 'relative min-w-0 overflow-hidden rounded-3xl bg-gradient-to-br '.$toneClass.' p-4 shadow-xl shadow-slate-950/10 transition duration-200 hover:-translate-y-1 sm:p-5']) }}>
    <div class="simaq-pattern pointer-events-none absolute inset-0 opacity-20"></div>
    <div class="pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full bg-white/20 blur-2xl"></div>

    <div class="relative flex min-w-0 items-start justify-between gap-3 sm:gap-4">
        <div class="min-w-0">
            <p class="min-w-0 break-words text-sm font-bold opacity-78">{{ $label }}</p>
            <p class="mt-3 min-w-0 break-words text-2xl font-black sm:text-3xl">{{ $value }}</p>
            @if ($description)
                <p class="mt-1 min-w-0 break-words text-sm font-medium opacity-80">{{ $description }}</p>
            @endif
        </div>
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-current shadow-lg ring-1 ring-white/25 sm:h-12 sm:w-12">
            <i data-lucide="{{ $icon }}" class="h-4 w-4 sm:h-5 sm:w-5"></i>
        </div>
    </div>
</div>
