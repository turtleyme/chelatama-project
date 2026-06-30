@props(['label', 'name', 'type' => 'text'])

<div>
    <label class="text-xs text-slate-400">{{ $label }}</label>
    <input
        type="{{ $type }}"
        name="{{ $name }}"
        {{ $attributes->merge(['class' => 'input']) }}
        class="input">
</div>
