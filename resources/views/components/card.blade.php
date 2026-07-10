@props(['padding' => 'p-5 sm:p-6'])

<div {{ $attributes->merge(['class' => 'simaq-shell-card rounded-3xl '.$padding]) }}>
    {{ $slot }}
</div>
