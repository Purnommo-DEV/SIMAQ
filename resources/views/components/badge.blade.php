@props(['variant' => 'neutral'])

@php
    $classes = [
        'success' => 'bg-green-50 text-green-700 ring-green-600/20 shadow-green-900/5',
        'warning' => 'bg-amber-50 text-amber-700 ring-amber-600/20 shadow-amber-900/5',
        'danger' => 'bg-red-50 text-red-700 ring-red-600/20 shadow-red-900/5',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-600/20 shadow-sky-900/5',
        'primary' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 shadow-emerald-900/5',
        'purple' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 shadow-emerald-900/5',
        'pink' => 'bg-amber-50 text-amber-700 ring-amber-600/20 shadow-amber-900/5',
        'gold' => 'bg-amber-100 text-amber-800 ring-amber-500/25 shadow-amber-900/5',
        'neutral' => 'bg-slate-100 text-slate-700 ring-slate-600/10 shadow-slate-900/5',
    ][$variant] ?? 'bg-slate-100 text-slate-700 ring-slate-600/10';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset shadow-sm '.$classes]) }}>
    {{ $slot }}
</span>
