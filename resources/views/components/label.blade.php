@props(['value' => null, 'required' => false])

<label {{ $attributes->merge(['class' => 'block text-sm font-bold text-slate-700']) }}>
    {{ $value ?? $slot }}
    @if ($required)
        <span class="text-amber-600">*</span>
    @endif
</label>
