<x-guest-layout>
    <x-auth-shell
        title="Masuk ke Akun"
        subtitle="Silakan masuk menggunakan akun terdaftar Anda."
    >
        <form method="POST" action="{{ route('login') }}" class="space-y-[18px]">
            @csrf

            <div>
                <label for="username" class="mb-2 block text-xs font-semibold uppercase tracking-[0.6px] text-[#334155]">
                    Username
                </label>
                <input id="username"
                       type="text"
                       name="username"
                       value="{{ old('username') }}"
                       required
                       autocomplete="username"
                       placeholder="Masukkan username"
                       class="block h-[45px] w-full rounded-lg border border-[#E2E8F0] bg-white px-4 text-sm text-[#0F172A] placeholder-[#94A3B8] transition focus:border-[#2563EB] focus:outline-none focus:ring-3 focus:ring-[#DBEAFE]">
                <x-input-error :messages="$errors->get('username')" class="mt-1.5" />
            </div>

            <div>
                <label for="password" class="mb-2 block text-xs font-semibold uppercase tracking-[0.6px] text-[#334155]">
                    Kata Sandi
                </label>
                <div class="relative">
                    <input id="password"
                           type="password"
                           name="password"
                           required
                           autocomplete="current-password"
                           placeholder="••••••••"
                           class="block h-[45px] w-full rounded-lg border border-[#E2E8F0] bg-white px-4 pr-12 text-sm tracking-widest text-[#0F172A] placeholder-[#94A3B8] transition focus:border-[#2563EB] focus:outline-none focus:ring-3 focus:ring-[#DBEAFE]">
                    <button type="button"
                            id="toggle-password"
                            aria-label="Tampilkan sandi"
                            title="Tampilkan sandi"
                            class="absolute inset-y-0 right-0 flex w-11 cursor-pointer items-center justify-center rounded-r-lg text-[#94A3B8] transition hover:text-[#334155] focus:outline-none focus-visible:text-[#2563EB]">
                        <svg id="eye-icon-show" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg id="eye-icon-hide" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12c1.292 4.338 5.31 7.5 10.066 7.5.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
            </div>

            <div class="flex items-center">
                <input id="remember_me"
                       type="checkbox"
                       name="remember"
                       class="h-4 w-4 rounded border-[#CBD5E1] text-[#2563EB] focus:ring-[#2563EB]">
                <label for="remember_me" class="ml-2 cursor-pointer select-none text-xs font-medium text-[#475569]">
                    Ingat saya
                </label>
            </div>

            <button type="submit"
                    class="inline-flex h-10 w-full cursor-pointer items-center justify-center rounded-lg bg-[#2563EB] px-5 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] focus:outline-none focus:ring-4 focus:ring-[#DBEAFE]">
                Masuk ke Akun
            </button>
        </form>

        <script>
            (function () {
                const input = document.getElementById('password');
                const toggle = document.getElementById('toggle-password');
                const eyeShow = document.getElementById('eye-icon-show');
                const eyeHide = document.getElementById('eye-icon-hide');

                if (! input || ! toggle) {
                    return;
                }

                toggle.addEventListener('click', function () {
                    const isHidden = input.type === 'password';

                    input.type = isHidden ? 'text' : 'password';
                    eyeShow.classList.toggle('hidden', isHidden);
                    eyeHide.classList.toggle('hidden', ! isHidden);
                    toggle.setAttribute('aria-label', isHidden ? 'Sembunyikan sandi' : 'Tampilkan sandi');
                    toggle.setAttribute('title', isHidden ? 'Sembunyikan sandi' : 'Tampilkan sandi');
                    input.focus();
                });
            })();
        </script>

        <p class="mt-5 text-center text-xs text-[#64748B]">
            Anda siswa?
            <a href="{{ route('check-in.create') }}" class="font-semibold text-[#2563EB] hover:underline">Buka kiosk presensi</a>
        </p>
    </x-auth-shell>
</x-guest-layout>
