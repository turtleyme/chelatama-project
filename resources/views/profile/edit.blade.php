<x-app-layout>
    @php
        $emailName = str($user->email)->before('@')->replace(['.', '_', '-'], ' ')->title()->replace(' ', '');
    @endphp

    <div class="max-w-5xl">
        <div class="rounded-[24px] bg-white p-6 shadow-sm sm:p-8 lg:p-10">
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('patch')

                <div class="mb-8 flex flex-col gap-5 rounded-[22px] bg-[#f7f9fe] p-5 sm:flex-row sm:items-center">
                    <div class="grid h-24 w-24 shrink-0 place-items-center overflow-hidden rounded-[24px] bg-[#5f78dd] text-3xl font-semibold text-white shadow-sm">
                        @if($user->profile_photo_path)
                            <img src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }}" class="h-full w-full object-cover">
                        @else
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <label for="profile_photo" class="block text-xs font-semibold uppercase tracking-wide text-zinc-400">Foto Profile</label>
                        <input
                            id="profile_photo"
                            name="profile_photo"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp"
                            class="mt-2 block w-full text-sm text-zinc-600 file:mr-4 file:rounded-xl file:border-0 file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[#5f78dd] hover:file:bg-[#eef3ff]"
                        >
                        <p class="mt-2 text-xs text-zinc-400">Upload JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                        <x-input-error :messages="$errors->get('profile_photo')" class="mt-2" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-x-10 gap-y-7 md:grid-cols-2">
                    <div>
                        <label for="username" class="block text-xs font-semibold text-zinc-400">Username</label>
                        <input
                            id="username"
                            type="text"
                            value="{{ $emailName ?: $user->name }}"
                            disabled
                            class="mt-2 block w-full rounded-2xl border border-zinc-100 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none ring-0 disabled:text-zinc-400"
                        >
                    </div>

                    <div>
                        <label for="name" class="block text-xs font-semibold text-zinc-400">Full name</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $user->name) }}"
                            required
                            autofocus
                            autocomplete="name"
                            class="mt-2 block w-full rounded-2xl border border-zinc-100 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none transition placeholder:text-zinc-300 focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]"
                        >
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-zinc-400">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email', $user->email) }}"
                            required
                            autocomplete="username"
                            class="mt-2 block w-full rounded-2xl border border-zinc-100 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none transition placeholder:text-zinc-300 focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]"
                        >
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div>
                        <label for="time_zone" class="block text-xs font-semibold text-zinc-400">Time zone</label>
                        <select
                            id="time_zone"
                            name="time_zone"
                            class="mt-2 block w-full rounded-2xl border border-zinc-100 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none transition focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]"
                        >
                            <option>Asia/Jakarta (GMT +07:00)</option>
                            <option>Asia/Makassar (GMT +08:00)</option>
                            <option>Asia/Jayapura (GMT +09:00)</option>
                        </select>
                    </div>

                </div>

                <div class="mt-9 flex items-center gap-4">
                    <button type="submit" class="rounded-full bg-black px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#2f3848]">
                        Update
                    </button>

                    @if (session('status') === 'profile-updated')
                        <p
                            x-data="{ show: true }"
                            x-show="show"
                            x-transition
                            x-init="setTimeout(() => show = false, 2000)"
                            class="text-sm font-medium text-[#5f78dd]"
                        >
                            Tersimpan.
                        </p>
                    @endif
                </div>
            </form>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="rounded-[24px] bg-white p-6 shadow-sm sm:p-8">
                <h2 class="text-sm font-semibold text-[#2f3848]">Password</h2>
                <p class="mt-2 text-sm leading-6 text-zinc-500">Update password akun jika diperlukan.</p>

                <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
                    @csrf
                    @method('put')

                    <div>
                        <label for="current_password" class="block text-xs font-semibold text-zinc-400">Current password</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="mt-2 block w-full rounded-2xl border border-zinc-100 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]">
                        <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-zinc-400">New password</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" class="mt-2 block w-full rounded-2xl border border-zinc-100 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]">
                        <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-zinc-400">Confirm password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="mt-2 block w-full rounded-2xl border border-zinc-100 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]">
                        <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
                    </div>

                    <button type="submit" class="rounded-full bg-black px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#2f3848]">
                        Update Password
                    </button>
                </form>
            </section>

            <section class="rounded-[24px] bg-white p-6 shadow-sm sm:p-8">
                <h2 class="text-sm font-semibold text-[#2f3848]">Delete Account</h2>
                <p class="mt-2 text-sm leading-6 text-zinc-500">Hapus akun hanya jika data akun ini sudah tidak digunakan.</p>

                <x-danger-button
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                    class="mt-6 rounded-full"
                >
                    {{ __('Delete Account') }}
                </x-danger-button>

                <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
                    <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
                        @csrf
                        @method('delete')

                        <h2 class="text-lg font-semibold text-[#2f3848]">Delete account?</h2>
                        <p class="mt-2 text-sm leading-6 text-zinc-500">Masukkan password untuk konfirmasi penghapusan akun.</p>

                        <div class="mt-6">
                            <label for="delete_password" class="sr-only">Password</label>
                            <input id="delete_password" name="password" type="password" placeholder="Password" class="block w-full rounded-2xl border border-zinc-100 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]">
                            <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
                        </div>

                        <div class="mt-6 flex justify-end gap-3">
                            <x-secondary-button x-on:click="$dispatch('close')">
                                {{ __('Cancel') }}
                            </x-secondary-button>

                            <x-danger-button>
                                {{ __('Delete Account') }}
                            </x-danger-button>
                        </div>
                    </form>
                </x-modal>
            </section>
        </div>
    </div>
</x-app-layout>
