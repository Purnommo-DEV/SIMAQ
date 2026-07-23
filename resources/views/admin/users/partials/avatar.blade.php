@php
    $words = preg_split('/\s+/', trim($user->name)) ?: [];
    $initials = collect($words)
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
@endphp

<span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-emerald-600 to-teal-600 text-xs font-black text-white shadow-sm ring-2 ring-emerald-50" aria-label="Foto {{ $user->name }}">
    {{ $initials ?: 'U' }}
</span>
