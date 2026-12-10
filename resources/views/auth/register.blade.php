<x-layouts.guest :title="__('Non-Member Account Registration')" :bare="true">
    <div class="sadaco-auth-shell">
        {{-- Left Curved Agricultural Photo Panel --}}
        <div class="sadaco-auth-curve" aria-hidden="true">
            <img src="{{ asset('images/sadaco-auth-bg.jpg') }}" alt="" class="sadaco-auth-curve__img">
            <div class="sadaco-auth-curve__scrim"></div>
        </div>

        <div class="relative z-10 mx-auto flex min-h-screen max-w-7xl flex-col xl:grid xl:grid-cols-12">
            {{-- Left Brand & Message Overlay --}}
            <div class="hidden xl:col-span-5 xl:flex xl:flex-col xl:items-center xl:justify-between xl:px-10 xl:py-14 xl:text-center">
                <a href="{{ route('home') }}" class="mt-6 flex flex-col items-center">
                    <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Official Seal"
                         class="h-44 w-44 rounded-full bg-white p-1.5 object-cover shadow-2xl ring-4 ring-white/25">
                    <span class="mt-5 text-3xl font-bold tracking-[0.24em] text-white drop-shadow-sm">SADACO</span>
                    <span class="mt-1 text-sm font-medium text-white/90 drop-shadow-xs">
                        San Agustin DAVSUR Agriculture Cooperative
                    </span>
                </a>

                <div class="mb-6 max-w-sm rounded-xl bg-slate-950/35 px-5 py-4 text-left backdrop-blur-[2px] ring-1 ring-white/10">
                    <h2 class="text-2xl font-semibold leading-snug text-white drop-shadow-xs">
                        {{ __('Create your SADACO Non-Member account.') }}
                    </h2>
                    <p class="mt-2 text-xs leading-relaxed text-white/85">
                        {{ __('Book Pre- & Post-Harvest agricultural facilities or submit your cooperative membership application once activated by Admin.') }}
                    </p>
                    <p class="mt-2.5 text-[11px] font-semibold tracking-widest uppercase text-amber-300">
                        One Vision, One Belief, One Feeling
                    </p>
                </div>
            </div>

            {{-- Right Registration Form Panel --}}
            <div class="flex flex-1 flex-col justify-between px-4 py-8 sm:px-8 xl:col-span-7 xl:px-16">
                <div class="flex items-center justify-end">
                    <x-language-switcher variant="light" />
                </div>

                <div class="my-auto py-4">
                    <div class="mx-auto w-full max-w-md rounded-xl bg-white px-6 py-8 shadow-xl xl:bg-transparent xl:p-0 xl:shadow-none">
                        <div class="mb-5 flex flex-col items-center gap-2 xl:hidden">
                            <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Logo" class="h-14 w-14 rounded-full bg-white p-1 object-cover shadow-md">
                            <span class="text-base font-bold tracking-wider text-[#064e3b]">SADACO</span>
                        </div>

                        <h1 class="text-center text-2xl font-bold text-slate-900 xl:text-left xl:text-3xl">{{ __('Non-Member Account Registration') }}</h1>
                        <p class="mt-1.5 text-center text-xs text-slate-500 xl:text-left">
                            {{ __('Submit your account for SADACO Admin approval.') }}
                        </p>

                        @if ($errors->any())
                            <div class="mt-4 rounded-md border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-800">
                                <ul class="list-disc pl-4">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-3.5">
                            @csrf
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name"
                                   placeholder="{{ __('Full Name') }}" class="sadaco-auth-input py-2.5">

                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                                   placeholder="{{ __('Email Address') }}" class="sadaco-auth-input py-2.5">

                            <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required
                                   placeholder="{{ __('Mobile Number (09XXXXXXXXX)') }}" class="sadaco-auth-input py-2.5">

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="relative">
                                    <input id="password" name="password" type="password" required autocomplete="new-password"
                                           placeholder="{{ __('Password (8+ chars)') }}" class="sadaco-auth-input py-2.5 pr-10">
                                    <button type="button"
                                            data-password-toggle="password"
                                            aria-label="{{ __('Show password') }}"
                                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-600 focus:outline-none">
                                        <svg data-eye-open class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        <svg data-eye-closed class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                        </svg>
                                    </button>
                                </div>

                                <div class="relative">
                                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                                           placeholder="{{ __('Confirm Password') }}" class="sadaco-auth-input py-2.5 pr-10">
                                    <button type="button"
                                            data-password-toggle="password_confirmation"
                                            aria-label="{{ __('Show password') }}"
                                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-600 focus:outline-none">
                                        <svg data-eye-open class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        <svg data-eye-closed class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <label class="flex items-start gap-2.5 rounded-md border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
                                <input type="checkbox" name="privacy_consent" value="1" required @checked(old('privacy_consent'))
                                       class="mt-0.5 rounded border-slate-300 text-[#064e3b] focus:ring-[#064e3b]">
                                <span>
                                    {{ __('I consent to the collection and processing of my personal and cooperative transaction records by SADACO in accordance with the Philippine Data Privacy Act of 2012 (RA 10173).') }}
                                </span>
                            </label>

                            <div class="pt-2 flex flex-col gap-3 sm:flex-row">
                                <button type="submit" class="enigma-btn-primary w-full py-3 sm:w-44">
                                    {{ __('Register') }}
                                </button>
                                <a href="{{ route('login') }}" class="enigma-btn-outline w-full py-3 sm:w-36">
                                    {{ __('Sign In') }}
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <p class="text-center text-[11px] text-white/80 xl:text-right xl:text-slate-400">
                    &copy;{{ now()->format('Y') }} SADACO. All Rights Reserved.
                </p>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.getElementById(btn.getAttribute('data-password-toggle'));
                if (!input) return;
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                btn.setAttribute('aria-label', showing ? @json(__('Show password')) : @json(__('Hide password')));
                const openIcon = btn.querySelector('[data-eye-open]');
                const closedIcon = btn.querySelector('[data-eye-closed]');
                if (openIcon) openIcon.classList.toggle('hidden', !showing);
                if (closedIcon) closedIcon.classList.toggle('hidden', showing);
            });
        });
    </script>
</x-layouts.guest>
