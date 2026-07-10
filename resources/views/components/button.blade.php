@props([
    'variant' => 'primary',
    'type' => 'button',
    'href' => null,
])

@php
    $classes = [
        'primary' => 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white shadow-emerald-700/20 hover:from-emerald-500 hover:to-teal-500 focus:ring-emerald-500',
        'secondary' => 'border border-slate-200 bg-white/90 text-slate-700 shadow-slate-950/5 hover:bg-emerald-50 hover:text-emerald-800 focus:ring-emerald-500',
        'danger' => 'bg-gradient-to-r from-red-600 to-rose-600 text-white shadow-red-700/20 hover:from-red-500 hover:to-rose-500 focus:ring-red-500',
        'success' => 'bg-gradient-to-r from-green-600 to-emerald-600 text-white shadow-green-700/20 hover:from-green-500 hover:to-emerald-500 focus:ring-green-500',
        'gold' => 'bg-gradient-to-r from-amber-400 to-yellow-500 text-amber-950 shadow-amber-700/20 hover:from-amber-300 hover:to-yellow-400 focus:ring-amber-400',
    ][$variant] ?? 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white shadow-emerald-700/20 hover:from-emerald-500 hover:to-teal-500 focus:ring-emerald-500';

    $base = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-2xl px-4 py-2 text-sm font-bold shadow-lg transition duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0 '.$classes;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $base]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $base]) }}>
        {{ $slot }}
    </button>
@endif
