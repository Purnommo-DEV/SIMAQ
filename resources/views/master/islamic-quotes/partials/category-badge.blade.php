@php
    $category = $category instanceof \App\Enums\IslamicQuoteCategory ? $category : null;
@endphp

<span class="inline-flex max-w-full items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800 ring-1 ring-amber-500/20">
    <i data-lucide="{{ $category?->icon() ?? 'sparkles' }}" class="h-3.5 w-3.5 shrink-0"></i>
    <span class="truncate">{{ $category?->label() ?? '-' }}</span>
</span>
