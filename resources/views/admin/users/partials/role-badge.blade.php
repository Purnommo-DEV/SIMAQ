@php
    $roleCode = \App\Enums\RoleCode::tryFrom($role?->code ?? '');
    [$badgeClass, $dotClass] = match ($roleCode) {
        \App\Enums\RoleCode::SuperAdmin => ['bg-red-50 text-red-700 ring-red-600/20', 'bg-red-500'],
        \App\Enums\RoleCode::Admin => ['bg-blue-50 text-blue-700 ring-blue-600/20', 'bg-blue-500'],
        \App\Enums\RoleCode::Teacher => ['bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'bg-emerald-500'],
        \App\Enums\RoleCode::Participant => ['bg-amber-50 text-amber-800 ring-amber-600/20', 'bg-amber-500'],
        default => ['bg-slate-100 text-slate-700 ring-slate-500/20', 'bg-slate-400'],
    };
@endphp

<span class="inline-flex min-h-8 max-w-full items-center gap-2 rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset {{ $badgeClass }}">
    <span class="h-2 w-2 shrink-0 rounded-full {{ $dotClass }}"></span>
    <span class="break-words">{{ $roleCode?->managementLabel() ?? $role?->name ?? '-' }}</span>
</span>
