<x-guest-layout>
    <div class="mb-8 text-center">
        <h1 class="text-3xl font-semibold text-[#5f78dd]">Sign in</h1>
        <p class="mt-2 text-sm text-zinc-500">Masuk ke workspace Chelatama</p>
    </div>

    <x-auth-session-status class="mb-5 rounded-2xl bg-[#eef3ff] px-4 py-3 text-center text-sm text-[#5f78dd]" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mx-auto max-w-sm space-y-7">
        @csrf

        <div>
            <label for="email" class="block text-xs font-medium text-zinc-600">Email</label>
            <div class="relative mt-1">
                <input id="email" class="block w-full border-0 border-b border-[#9fb0ef] bg-transparent px-0 py-2 pr-10 text-sm text-[#2f3848] shadow-none outline-none transition placeholder:text-zinc-400 focus:border-[#5f78dd] focus:ring-0" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="email@example.com">
                <span class="pointer-events-none absolute right-2 top-1/2 grid h-5 w-5 -translate-y-1/2 place-items-center rounded-full bg-[#9fb0ef] text-white">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between gap-4">
                <label for="password" class="block text-xs font-medium text-zinc-600">Password</label>
                @if (Route::has('password.request'))
                    <a class="text-xs font-medium text-[#9fb0ef] transition hover:text-[#5f78dd]" href="{{ route('password.request') }}">Forgot?</a>
                @endif
            </div>
            <div class="relative mt-1">
                <input id="password" class="password-field block w-full border-0 border-b border-[#9fb0ef] bg-transparent px-0 py-2 pr-10 text-sm text-[#2f3848] shadow-none outline-none transition placeholder:text-zinc-400 focus:border-[#5f78dd] focus:ring-0" type="password" name="password" required autocomplete="current-password" placeholder="********">
                <button type="button" id="toggle-password" class="absolute right-1 top-1/2 grid h-8 w-8 -translate-y-1/2 place-items-center rounded-full text-[#9fb0ef] transition hover:bg-[#eef3ff] hover:text-[#5f78dd]" aria-label="Tampilkan password" aria-pressed="false">
                    <svg class="h-4 w-4 password-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg class="hidden h-4 w-4 password-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 3l18 18"/>
                        <path d="M10.7 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a16.8 16.8 0 0 1-3.2 4.2"/>
                        <path d="M6.6 6.6C3.6 8.6 2 12 2 12s3.5 7 10 7a10.2 10.2 0 0 0 4.4-1"/>
                        <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="flex items-center gap-2 text-xs font-medium text-zinc-400">
            <input id="remember_me" type="checkbox" name="remember" class="rounded border-zinc-300 text-[#5f78dd] shadow-sm focus:ring-[#5f78dd]">
            Remember me
        </label>

        <button type="submit" class="w-full rounded-full bg-[#5f78dd] px-4 py-4 text-sm font-semibold text-white shadow-lg shadow-[#5f78dd]/30 transition hover:bg-[#4b66c7]">
            Sign in
        </button>
    </form>

    <style>
        .password-field::-ms-reveal,
        .password-field::-ms-clear {
            display: none;
        }

        .password-field::-webkit-credentials-auto-fill-button {
            visibility: hidden;
            pointer-events: none;
        }
    </style>

    <script>
        document.getElementById('toggle-password')?.addEventListener('click', function () {
            const input = document.getElementById('password');
            const isHidden = input.type === 'password';

            input.type = isHidden ? 'text' : 'password';
            this.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            this.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
            this.querySelector('.password-eye')?.classList.toggle('hidden', isHidden);
            this.querySelector('.password-eye-off')?.classList.toggle('hidden', !isHidden);
        });
    </script>
</x-guest-layout>
