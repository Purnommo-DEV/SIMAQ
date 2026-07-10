@php
    $variant = $status === \App\Enums\UserStatus::Active ? 'success' : 'warning';
@endphp

<x-badge :variant="$variant">
    {{ $status?->label() ?? '-' }}
</x-badge>
