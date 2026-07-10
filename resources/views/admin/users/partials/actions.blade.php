<div class="flex flex-wrap justify-end gap-2">
    <button type="button" data-user-action="show" data-id="{{ $user->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
        <i data-lucide="eye" class="h-4 w-4"></i>
        Detail
    </button>

    @if ($canUpdate)
        <button type="button" data-user-action="edit" data-id="{{ $user->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <i data-lucide="pencil" class="h-4 w-4"></i>
            Edit
        </button>
    @endif

    @if ($canResetPassword)
        <button type="button" data-user-action="reset-password" data-id="{{ $user->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <i data-lucide="key-round" class="h-4 w-4"></i>
            Reset
        </button>
    @endif

    @if ($user->status === \App\Enums\UserStatus::Active && $canDeactivate)
        <button type="button" data-user-action="deactivate" data-id="{{ $user->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-red-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-600">
            <i data-lucide="user-x" class="h-4 w-4"></i>
            Nonaktif
        </button>
    @elseif ($user->status === \App\Enums\UserStatus::Inactive && $canActivate)
        <button type="button" data-user-action="activate" data-id="{{ $user->id }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <i data-lucide="user-check" class="h-4 w-4"></i>
            Aktifkan
        </button>
    @endif
</div>
