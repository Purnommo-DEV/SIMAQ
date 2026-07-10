<div class="flex flex-wrap justify-end gap-2">
    <button type="button" data-faq-action="show" data-id="{{ $faq->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
        <i data-lucide="eye" class="h-4 w-4"></i>
        Detail
    </button>

    @if ($canUpdate)
        <button type="button" data-faq-action="move-up" data-id="{{ $faq->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <i data-lucide="chevron-up" class="h-4 w-4"></i>
            Naik
        </button>

        <button type="button" data-faq-action="move-down" data-id="{{ $faq->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <i data-lucide="chevron-down" class="h-4 w-4"></i>
            Turun
        </button>

        <button type="button" data-faq-action="edit" data-id="{{ $faq->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <i data-lucide="pencil" class="h-4 w-4"></i>
            Edit
        </button>

        <button type="button" data-faq-action="toggle-status" data-id="{{ $faq->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800 shadow-sm hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-500">
            <i data-lucide="circle" class="h-4 w-4"></i>
            {{ $faq->status === \App\Enums\FaqStatus::Active ? 'Nonaktif' : 'Aktifkan' }}
        </button>
    @endif

    @if ($canDelete)
        <button type="button" data-faq-action="delete" data-id="{{ $faq->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-red-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-600">
            <i data-lucide="trash-2" class="h-4 w-4"></i>
            Hapus
        </button>
    @endif
</div>
