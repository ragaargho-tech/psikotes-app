<x-guest-layout>
    <!-- Bagian biru di atas kartu, meniru tampilan Skote -->
    <div class="-mx-6 -mt-4 mb-6 flex items-center justify-between bg-indigo-100 px-6 py-5">
        <div>
            <h1 class="text-lg font-semibold text-indigo-600">Selamat Datang!</h1>
            <p class="text-sm text-indigo-500">Masuk untuk melanjutkan ke Psikotes.</p>
        </div>
        <!-- Ilustrasi sederhana (SVG buatan sendiri) -->
        <svg class="h-16 w-20" viewBox="0 0 80 64" aria-hidden="true">
            <circle cx="60" cy="14" r="6" fill="#fcd9b6"/>
            <rect x="52" y="20" width="18" height="26" rx="6" fill="#5b73e8"/>
            <rect x="30" y="34" width="26" height="14" rx="3" fill="#ffffff"/>
            <rect x="34" y="38" width="18" height="8" fill="#818cf8"/>
            <rect x="4" y="50" width="72" height="3" rx="1.5" fill="#a5b4fc"/>
            <circle cx="12" cy="36" r="5" fill="#34d399"/>
        </svg>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <button type="submit" class="mt-6 w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            {{ __('Log In') }}
        </button>

        <div class="mt-4 text-center">
            @if (Route::has('password.request'))
                <a class="text-sm text-gray-600 hover:text-gray-900" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>
    </form>

    <!-- Tombol sosial hanya tampilan; belum terhubung ke layanan login -->
    <div class="mt-6 text-center">
        <p class="text-sm text-gray-800">Sign in with</p>
        <div class="mt-3 flex justify-center gap-3">
            <button type="button" aria-label="Facebook" class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white">f</button>
            <button type="button" aria-label="Google" class="flex h-8 w-8 items-center justify-center rounded-full bg-red-400 text-xs font-bold text-white">G</button>
        </div>
    </div>

    @if (Route::has('register'))
        <p class="mt-6 text-center text-sm text-gray-800">
            Belum punya akun?
            <a class="text-indigo-600 hover:underline" href="{{ route('register') }}">Daftar sekarang</a>
        </p>
    @endif

    @if (app()->environment(['local', 'testing']) && config('dummy_accounts.password'))
        <!-- Hanya tampil di lingkungan pengembangan untuk menguji peran -->
        <div class="mt-8 border-t pt-4 text-sm text-gray-700" id="akun-dummy">
            <p class="font-semibold mb-2">Akun dummy (lokal)</p>
            <p class="mb-3">Kata sandi: <code class="bg-gray-100 px-1">{{ config('dummy_accounts.password') }}</code></p>
            <ul class="space-y-1">
                @foreach (config('dummy_accounts.accounts') as $role => $account)
                    <li>
                        <button type="button"
                                class="underline text-indigo-600"
                                data-email="{{ $account['email'] }}"
                                data-password="{{ config('dummy_accounts.password') }}">
                            Isi sebagai {{ $role }}
                        </button>
                        <span class="text-gray-500">({{ $account['email'] }})</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <script>
            document.querySelectorAll('#akun-dummy [data-email]').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    document.getElementById('email').value = tombol.dataset.email;
                    document.getElementById('password').value = tombol.dataset.password;
                });
            });
        </script>
    @endif
</x-guest-layout>
