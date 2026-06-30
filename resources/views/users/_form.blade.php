@csrf
@php
    $selectedPermissions = old('permissions', $user->permissions ?? []);

    if ($user->isRole(\App\Models\User::ROLE_ADMIN)) {
        $selectedPermissions = \App\Models\User::permissionKeys();
    }
@endphp

<div class="grid gap-4 md:grid-cols-2">
    <div>
        <label class="text-sm font-medium text-zinc-700">Nama User</label>
        <input name="name" value="{{ old('name', $user->name) }}" class="mt-1 w-full rounded-lg border-zinc-300 text-zinc-900 shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]" required>
        @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="text-sm font-medium text-zinc-700">Email Login</label>
        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="mt-1 w-full rounded-lg border-zinc-300 text-zinc-900 shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]" required>
        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
    </div>
</div>

<div>
    <label class="text-sm font-medium text-zinc-700">Aktor / Role</label>
    <select name="role" class="mt-1 w-full rounded-lg border-zinc-300 text-zinc-900 shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]" required>
        @foreach($roles as $key => $label)
            <option value="{{ $key }}" @selected(old('role', $user->role) === $key)>{{ $label }}</option>
        @endforeach
    </select>
    @error('role') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
</div>

<div class="space-y-3">
    <div>
        <label class="text-sm font-medium text-zinc-700">Hak Akses yang Diizinkan</label>
        <p class="mt-1 text-xs text-zinc-500">Centang aksi yang boleh dilakukan oleh user ini. Role Administrator selalu memiliki semua akses.</p>
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        @foreach($permissionGroups as $group => $permissions)
            <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4">
                <div class="text-sm font-semibold text-[#2f3848]">{{ $group }}</div>
                <div class="mt-3 space-y-2">
                    @foreach($permissions as $key => $label)
                        <label class="flex items-start gap-2 text-sm text-zinc-600">
                            <input type="checkbox"
                                   name="permissions[]"
                                   value="{{ $key }}"
                                   @checked(in_array($key, $selectedPermissions, true))
                                   class="mt-0.5 rounded border-zinc-300 text-[#5f78dd] focus:ring-[#5f78dd]">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    @error('permissions') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
</div>

<div class="grid gap-4 md:grid-cols-2">
    <div>
        <label class="text-sm font-medium text-zinc-700">Password {{ $user->exists ? 'Baru' : '' }}</label>
        <input type="password" name="password" class="mt-1 w-full rounded-lg border-zinc-300 text-zinc-900 shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]" {{ $user->exists ? '' : 'required' }}>
        @if($user->exists)
            <p class="mt-1 text-xs text-zinc-500">Kosongkan jika password tidak diganti.</p>
        @endif
        @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="text-sm font-medium text-zinc-700">Konfirmasi Password</label>
        <input type="password" name="password_confirmation" class="mt-1 w-full rounded-lg border-zinc-300 text-zinc-900 shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]" {{ $user->exists ? '' : 'required' }}>
    </div>
</div>

<div class="rounded-lg bg-[#eef3ff] p-4 text-sm text-[#405aa8]">
    <div class="font-semibold">Catatan akses</div>
    <div class="mt-1 text-xs leading-5 text-[#5f78dd]">
        Role dipakai sebagai identitas aktor. Batas akses sebenarnya mengikuti centang permission di atas, kecuali Administrator yang selalu punya akses penuh.
    </div>
</div>

<div class="flex gap-2">
    <button class="rounded-lg bg-[#5f78dd] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#405aa8]">Simpan</button>
    <a href="{{ route('users.index') }}" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50">Batal</a>
</div>
