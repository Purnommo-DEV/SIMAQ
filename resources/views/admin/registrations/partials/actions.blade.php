<div class="flex min-w-max items-center justify-end gap-1">
    <button type="button" data-registration-action="show" data-id="{{ $registration->id }}" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-emerald-500" aria-label="Lihat detail" title="Lihat detail">
        <i data-lucide="eye" class="h-4 w-4"></i>
    </button>

    @if ($registration->status === \App\Enums\PublicRegistrationStatus::Pending)
        @if ($canApprove)
            <button type="button" data-registration-action="approve" data-id="{{ $registration->id }}" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-emerald-700 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500" aria-label="Setujui pendaftaran" title="Setujui">
                <i data-lucide="user-check" class="h-4 w-4"></i>
            </button>
        @endif

        @if ($canReject)
            <button type="button" data-registration-action="reject" data-id="{{ $registration->id }}" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-red-700 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500" aria-label="Tolak pendaftaran" title="Tolak">
                <i data-lucide="user-x" class="h-4 w-4"></i>
            </button>
        @endif
    @endif
</div>
