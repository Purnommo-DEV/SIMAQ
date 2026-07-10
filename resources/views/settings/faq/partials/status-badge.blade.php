<x-badge :variant="$status?->badgeVariant() ?? 'neutral'">
    {{ $status?->label() ?? '-' }}
</x-badge>
