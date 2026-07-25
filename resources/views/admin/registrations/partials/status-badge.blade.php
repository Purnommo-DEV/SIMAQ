@php
    $variant = match ($status) {
        \App\Enums\PublicRegistrationStatus::Approved => 'success',
        \App\Enums\PublicRegistrationStatus::Rejected => 'danger',
        default => 'gold',
    };
@endphp

<x-badge :variant="$variant">{{ $status?->label() ?? '-' }}</x-badge>
