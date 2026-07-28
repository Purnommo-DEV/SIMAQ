<div class="flex min-w-0 flex-wrap justify-end gap-2">
    <button type="button" data-islamic-quote-action="show" data-id="{{ $quote->id }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
        <i data-lucide="eye" class="h-4 w-4"></i>
        Preview
    </button>

    @if ($canUpdate)
        <button type="button" data-islamic-quote-action="edit" data-id="{{ $quote->id }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <i data-lucide="pencil" class="h-4 w-4"></i>
            Edit
        </button>

        <button type="button" data-islamic-quote-action="toggle-status" data-id="{{ $quote->id }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800 shadow-sm hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-500">
            <i data-lucide="power" class="h-4 w-4"></i>
            {{ $quote->status === \App\Enums\IslamicQuoteStatus::Active ? 'Nonaktifkan' : 'Aktifkan' }}
        </button>
    @endif

    @if ($canDelete)
        <button type="button" data-islamic-quote-action="delete" data-id="{{ $quote->id }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-red-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-600">
            <i data-lucide="trash-2" class="h-4 w-4"></i>
            Hapus
        </button>
    @endif
</div>
