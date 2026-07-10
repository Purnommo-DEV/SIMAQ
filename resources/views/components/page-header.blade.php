@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'relative mb-6 overflow-hidden rounded-3xl border border-white/70 bg-white/80 px-5 py-5 shadow-xl shadow-slate-950/5 backdrop-blur sm:px-6 sm:py-6']) }}>
    <div class="simaq-pattern pointer-events-none absolute inset-0 opacity-10"></div>
    <div class="pointer-events-none absolute -right-12 -top-16 h-36 w-36 rounded-full bg-emerald-300/20 blur-3xl"></div>
    <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="min-w-0">
        <div class="mb-3 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-600/10">
            <i data-lucide="sparkles" class="h-3.5 w-3.5"></i>
            SIMAQ Halaqoh
        </div>
        <h1 class="text-2xl font-black text-slate-950 sm:text-3xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-2 max-w-3xl text-sm font-medium leading-6 text-slate-600">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            {{ $actions }}
        </div>
    @endisset
    </div>
</div>
