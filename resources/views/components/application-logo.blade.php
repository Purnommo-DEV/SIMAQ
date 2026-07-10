@props(['class' => ''])

<div {{ $attributes->merge(['class' => 'relative flex h-11 w-11 items-center justify-center overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-400 via-emerald-600 to-teal-700 text-white shadow-lg shadow-emerald-700/25 '.$class]) }}>
    <span class="absolute inset-0 simaq-pattern opacity-35"></span>
    <span class="absolute -right-2 -top-2 h-7 w-7 rounded-full bg-amber-300/70 blur-sm"></span>
    <i data-lucide="book-open-check" class="relative h-6 w-6"></i>
</div>
