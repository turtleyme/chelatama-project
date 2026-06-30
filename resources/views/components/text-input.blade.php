@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 disabled:bg-zinc-100 disabled:text-zinc-500']) }}>
