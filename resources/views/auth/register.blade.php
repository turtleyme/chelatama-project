<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-[#111936]">Buat Akun</h1>
        <p class="mt-2 text-sm text-zinc-500">Daftarkan akun untuk mulai memakai workspace Chelatama.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="name" value="Nama" />
            <x-text-input id="name" class="mt-1 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Konfirmasi Password" />
            <x-text-input id="password_confirmation" class="mt-1 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit" class="w-full rounded-2xl bg-[#5f78dd] px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-[#405aa8]">
            Daftar
        </button>

        <p class="text-center text-sm text-zinc-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-medium text-[#5f78dd] hover:text-[#405aa8]">Login</a>
        </p>
    </form>
</x-guest-layout>
