@props(['quote' => null])

<section {{ $attributes->merge(['class' => 'min-w-0 overflow-hidden rounded-3xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50 via-white to-amber-50/80 p-4 shadow-lg shadow-emerald-950/5 sm:p-5']) }}>
    <div class="flex min-w-0 items-start gap-3 sm:gap-4">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-700 text-amber-200 shadow-lg shadow-emerald-900/15">
            <i data-lucide="quote" class="h-5 w-5"></i>
        </span>
        <div class="min-w-0 flex-1">
            <div class="flex min-w-0 flex-wrap items-center gap-2">
                <p class="text-xs font-black uppercase tracking-wide text-emerald-800">Inspirasi Hari Ini</p>
                @if ($quote)
                    <span class="inline-flex min-h-7 max-w-full items-center gap-1 rounded-full bg-amber-100 px-2.5 text-[11px] font-black text-amber-800 ring-1 ring-amber-500/20">
                        <i data-lucide="{{ $quote->category?->icon() ?? 'sparkles' }}" class="h-3.5 w-3.5 shrink-0"></i>
                        <span class="truncate">{{ $quote->category?->label() ?? '-' }}</span>
                    </span>
                @endif
            </div>

            @if ($quote)
                @if ($quote->title)
                    <h2 class="mt-2 break-words text-base font-black text-slate-950">{{ $quote->title }}</h2>
                @endif
                <blockquote class="mt-2 break-words whitespace-pre-line text-sm font-semibold leading-7 text-slate-800 sm:text-base">
                    {{ $quote->quote_text }}
                </blockquote>
                <p class="mt-3 break-words text-xs font-black text-emerald-700">{{ $quote->reference }}</p>
            @else
                <p class="mt-2 break-words text-sm font-semibold leading-6 text-slate-600">Belum ada kutipan yang tersedia.</p>
            @endif
        </div>
    </div>
</section>
