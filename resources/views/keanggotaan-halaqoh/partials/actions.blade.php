<div class="flex flex-wrap justify-end gap-2">
    <button type="button" data-keanggotaan-halaqoh-action="show" data-id="{{ $membership->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
        <i data-lucide="eye" class="h-4 w-4"></i>
        Detail
    </button>

    @if ($canUpdate)
        <button type="button" data-keanggotaan-halaqoh-action="edit" data-id="{{ $membership->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <i data-lucide="pencil" class="h-4 w-4"></i>
            Edit
        </button>
    @endif

    @if ($canDelete && $membership->status === \App\Enums\UserStatus::Active)
        <button type="button" data-keanggotaan-halaqoh-action="delete" data-id="{{ $membership->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-red-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-600">
            <i data-lucide="user-x" class="h-4 w-4"></i>
            Nonaktifkan
        </button>
    @endif
</div>
