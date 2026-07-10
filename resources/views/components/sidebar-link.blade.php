@props([
    'href' => null,
    'active' => false,
    'disabled' => false,
    'icon' => null,
])

@php
    $base = 'simaq-sidebar-link group flex min-h-11 items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-emerald-300';
    $state = $active
        ? 'bg-white text-emerald-950 shadow-lg shadow-emerald-950/20'
        : 'text-emerald-50/78 hover:bg-white/10 hover:text-white';
    $disabledClass = 'cursor-not-allowed text-white/35';
@endphp

@if ($disabled)
    <span {{ $attributes->merge(['class' => $base.' '.$disabledClass, 'aria-disabled' => 'true']) }}>
        @if ($icon)
            <span class="simaq-sidebar-link-icon flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white/10">
                <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>
            </span>
        @endif
        <span class="simaq-sidebar-link-label truncate">{{ $slot }}</span>
    </span>
@else
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $base.' '.$state]) }}>
        @if ($icon)
            <span @class([
                'simaq-sidebar-link-icon',
                'flex h-8 w-8 shrink-0 items-center justify-center rounded-xl transition',
                'bg-emerald-600 text-white shadow-md shadow-emerald-700/20' => $active,
                'bg-white/10 text-emerald-100 group-hover:bg-emerald-400/20 group-hover:text-white' => ! $active,
            ])>
                <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>
            </span>
        @endif
        <span class="simaq-sidebar-link-label truncate">{{ $slot }}</span>
    </a>
@endif
