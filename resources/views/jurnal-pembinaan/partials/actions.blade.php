<div class="inline-flex flex-col items-end justify-end" data-jurnal-action-menu>
    <button type="button" data-jurnal-action-menu-toggle aria-expanded="false" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
        <i data-lucide="more-horizontal" class="h-4 w-4"></i>
        Aksi
    </button>

    <div data-jurnal-action-menu-panel class="mt-2 hidden w-52 overflow-hidden rounded-2xl border border-slate-200 bg-white p-1.5 text-left shadow-2xl shadow-slate-950/12">
        <button type="button" data-jurnal-pembinaan-action="show" data-id="{{ $journal->id }}" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-bold text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <i data-lucide="eye" class="h-4 w-4 text-emerald-600"></i>
            Detail
        </button>

        @if ($canUpdate)
            <button type="button" data-jurnal-pembinaan-action="edit" data-id="{{ $journal->id }}" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-bold text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                <i data-lucide="pencil" class="h-4 w-4 text-emerald-600"></i>
                Edit
            </button>
        @endif

        @if ($canDelete)
            <button type="button" data-jurnal-pembinaan-action="delete" data-id="{{ $journal->id }}" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-bold text-red-700 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-600">
                <i data-lucide="trash-2" class="h-4 w-4"></i>
                Hapus
            </button>
        @endif

        @if (! $canUpdate && ! $canDelete)
            <span class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 text-sm font-bold text-slate-400" aria-label="Read Only">
                <i data-lucide="lock-keyhole" class="h-4 w-4"></i>
                Read Only
            </span>
        @endif
    </div>
</div>
