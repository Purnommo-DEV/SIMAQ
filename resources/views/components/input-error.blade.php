@props(['messages' => []])

@if ($messages)
    <div {{ $attributes->merge(['class' => 'mt-2 space-y-1 text-sm text-red-600']) }}>
        @foreach ((array) $messages as $message)
            <p>{{ $message }}</p>
        @endforeach
    </div>
@endif
