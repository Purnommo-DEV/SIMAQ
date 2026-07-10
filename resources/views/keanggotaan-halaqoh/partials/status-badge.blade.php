@if ($status === \App\Enums\UserStatus::Active)
    <x-badge variant="success">Aktif</x-badge>
@else
    <x-badge variant="neutral">Nonaktif</x-badge>
@endif
