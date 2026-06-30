@php
    $inputClass = 'mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none transition placeholder:text-zinc-300 focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]';
@endphp

<div id="profile" class="scroll-mt-6 rounded-2xl bg-[#f7f9fe] p-5">
    <div>
        <label for="name" class="block text-xs font-semibold uppercase tracking-wide text-zinc-400">Nama</label>
        <input id="name" name="name" value="{{ old('name', $projectManager->name ?? '') }}" required placeholder="Nama project manager" class="{{ $inputClass }}">
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
</div>

<div id="contact" class="scroll-mt-6 rounded-2xl bg-[#f7f9fe] p-5">
    <div class="mb-5">
        <p class="text-sm font-semibold text-[#2f3848]">Contact</p>
        <p class="mt-2 text-sm leading-6 text-zinc-500">Simpan detail kontak agar tim mudah menghubungi project manager.</p>
    </div>

    <div class="grid grid-cols-1 gap-5">
    <div>
        <label for="email" class="block text-xs font-semibold uppercase tracking-wide text-zinc-400">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $projectManager->email ?? '') }}" placeholder="email@company.com" class="{{ $inputClass }}">
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <div>
        <label for="phone" class="block text-xs font-semibold uppercase tracking-wide text-zinc-400">No. HP</label>
        <input id="phone" name="phone" value="{{ old('phone', $projectManager->phone ?? '') }}" placeholder="Nomor HP" class="{{ $inputClass }}">
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>
    </div>
</div>
