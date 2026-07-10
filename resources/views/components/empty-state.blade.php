@props([
    'title',
    'description' => null,
    'icon' => 'inbox',
])

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-3xl border border-dashed border-emerald-200 bg-gradient-to-br from-emerald-50 via-white to-amber-50 px-4 py-10 text-center shadow-inner shadow-emerald-900/5']) }}>
    <div class="simaq-pattern pointer-events-none absolute inset-0 opacity-20"></div>
    <div class="relative mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-emerald-700 shadow-lg shadow-emerald-900/10 ring-1 ring-emerald-100">
        <i data-lucide="{{ $icon }}" class="h-7 w-7"></i>
    </div>
    <h3 class="relative mt-4 text-base font-bold text-slate-950">{{ $title }}</h3>
    @if ($description)
        <p class="relative mx-auto mt-2 max-w-sm text-sm text-slate-600">{{ $description }}</p>
    @endif

    @isset($actions)
        <div class="relative mt-5">
            {{ $actions }}
        </div>
    @endisset
</div>
