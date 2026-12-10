@php
    $activeType = old('account_type', $selectedType ?? 'non_member');
@endphp

<x-layouts.guest :title="__('Create Account')" :bare="true">
    <div class="sadaco-auth-shell">
        {{-- Left Curved Agricultural Photo Panel --}}
        <div class="sadaco-auth-curve" aria-hidden="true">
            <img src="{{ asset('images/sadaco-auth-bg.jpg') }}" alt="" class="sadaco-auth-curve__img">
            <div class="sadaco-auth-curve__scrim"></div>
        </div>

        <div class="relative z-10 mx-auto flex min-h-screen max-w-7xl flex-col lg:grid lg:grid-cols-12">
            {{-- Left Brand Overlay --}}
            <div class="hidden lg:col-span-5 lg:flex lg:flex-col lg:items-center lg:justify-between lg:px-8 lg:py-12 lg:text-center">
                <a href="{{ route('home') }}" class="mt-4 flex flex-col items-center">
                    <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Official Seal"
                         class="h-[clamp(6.5rem,11vw,9.5rem)] w-[clamp(6.5rem,11vw,9.5rem)] rounded-full bg-white p-1.5 object-cover shadow-2xl ring-4 ring-white/25">
                    <span class="mt-4 text-2xl font-bold tracking-[0.22em] text-white drop-shadow-sm xl:text-3xl">SADACO</span>
                    <span class="mt-1 max-w-xs text-xs font-medium text-white/90 sm:text-sm">
                        San Agustin DAVSUR Agriculture Cooperative
                    </span>
                </a>

                <div class="mb-4 max-w-sm rounded-xl bg-slate-950/40 px-5 py-4 text-left backdrop-blur-[2px] ring-1 ring-white/15">
                    <h2 class="text-lg font-semibold leading-snug text-white xl:text-xl">
                        {{ __('Create your SADACO account.') }}
                    </h2>
                    <p class="mt-1.5 text-xs leading-relaxed text-white/85">
                        {{ __('Choose Member or Non-Member registration. Staff will verify and activate your account.') }}
                    </p>
                    <p class="mt-2 text-[11px] font-semibold tracking-widest uppercase text-amber-300">
                        One Vision, One Belief, One Feeling
                    </p>
                </div>
            </div>

            {{-- Right Registration Form Panel --}}
            <div class="flex flex-1 flex-col justify-between px-4 py-6 sm:px-8 lg:col-span-7 lg:px-14">
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-white/90 hover:text-white lg:text-slate-500 lg:hover:text-slate-900">
                        &larr; {{ __('Back to Home') }}
                    </a>
                    <x-language-switcher variant="light" />
                </div>

                <div class="my-auto py-4">
                    <div class="mx-auto w-full max-w-lg rounded-2xl bg-white px-6 py-7 shadow-xl lg:bg-transparent lg:p-0 lg:shadow-none">
                        <div class="mb-4 flex flex-col items-center gap-2 lg:hidden">
                            <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Logo" class="h-14 w-14 rounded-full bg-white p-1 object-cover shadow-md">
                            <span class="text-base font-bold tracking-wider text-[#064e3b]">SADACO</span>
                        </div>

                        <h1 class="text-center text-2xl font-bold text-slate-900 lg:text-left lg:text-3xl">{{ __('Create Account') }}</h1>
                        <p class="mt-1 text-center text-xs text-slate-500 sm:text-sm lg:text-left">
                            {{ __('Step 1: Choose your account type below, then fill in your details.') }}
                        </p>

                        @if ($errors->any())
                            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-800">
                                <ul class="list-disc space-y-0.5 pl-4">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('register.store') }}" class="mt-5 space-y-4">
                            @csrf

                            {{-- Separate Registration Options: Member vs Non-Member --}}
                            <div>
                                <span class="mb-2 block text-xs font-semibold text-slate-700">{{ __('Select Account Type') }}</span>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label class="relative flex cursor-pointer items-start gap-3 rounded-xl border-2 p-3.5 transition {{ $activeType === 'member' ? 'border-[#064e3b] bg-emerald-50/70' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                                           data-role-card="member">
                                        <input type="radio" name="account_type" value="member" @checked($activeType === 'member')
                                               class="mt-0.5 text-[#064e3b] focus:ring-[#064e3b]">
                                        <span class="text-xs leading-snug">
                                            <span class="block text-sm font-bold text-slate-900">{{ __('Member Account') }}</span>
                                            <span class="mt-0.5 block text-[11px] text-slate-600">For SADACO members (Loans, e-Passbook &amp; Member facility rates).</span>
                                        </span>
                                    </label>

                                    <label class="relative flex cursor-pointer items-start gap-3 rounded-xl border-2 p-3.5 transition {{ $activeType === 'non_member' ? 'border-[#064e3b] bg-emerald-50/70' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                                           data-role-card="non_member">
                                        <input type="radio" name="account_type" value="non_member" @checked($activeType === 'non_member')
                                               class="mt-0.5 text-[#064e3b] focus:ring-[#064e3b]">
                                        <span class="text-xs leading-snug">
                                            <span class="block text-sm font-bold text-slate-900">{{ __('Non-Member Account') }}</span>
                                            <span class="mt-0.5 block text-[11px] text-slate-600">Book farm facilities now or apply for membership later.</span>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label for="name" class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Full Name') }}</label>
                                <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name"
                                       placeholder="e.g., Juan Dela Cruz" class="sadaco-auth-input py-2.5">
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="email" class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Email Address') }}</label>
                                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                                           placeholder="juan@example.com" class="sadaco-auth-input py-2.5">
                                </div>
                                <div>
                                    <label for="phone" class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Mobile Number (09XXXXXXXXX)') }}</label>
                                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required
                                           placeholder="09171234567" class="sadaco-auth-input py-2.5">
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="password" class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Password (8+ chars)') }}</label>
                                    <div class="relative">
                                        <input id="password" name="password" type="password" required autocomplete="new-password"
                                               placeholder="Min. 8 letters & numbers" class="sadaco-auth-input py-2.5 pr-10">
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
                                </div>

                                <div>
                                    <label for="password_confirmation" class="mb-1 block text-xs font-semibold text-slate-700">{{ __('Confirm Password') }}</label>
                                    <div class="relative">
                                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                                               placeholder="Re-enter password" class="sadaco-auth-input py-2.5 pr-10">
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
                            </div>

                            <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
                                <input type="checkbox" name="privacy_consent" value="1" required @checked(old('privacy_consent'))
                                       class="mt-0.5 rounded border-slate-300 text-[#064e3b] focus:ring-[#064e3b]">
                                <span>
                                    {{ __('I consent to the collection and processing of my personal and cooperative transaction records by SADACO in accordance with the Philippine Data Privacy Act of 2012 (RA 10173).') }}
                                </span>
                            </label>

                            <div class="pt-1 flex flex-col gap-2.5 sm:flex-row">
                                <button type="submit" class="enigma-btn-primary w-full py-3 sm:flex-1">
                                    {{ __('Register') }}
                                </button>
                                <a href="{{ route('login') }}" class="enigma-btn-outline w-full py-3 sm:flex-1">
                                    {{ __('Sign In') }}
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <p class="text-center text-[11px] text-white/80 lg:text-right lg:text-slate-400">
                    &copy;{{ now()->format('Y') }} SADACO &middot; Digos City, Davao del Sur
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

        document.querySelectorAll('input[name="account_type"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                document.querySelectorAll('[data-role-card]').forEach(function (card) {
                    const isSelected = card.getAttribute('data-role-card') === radio.value;
                    card.classList.toggle('border-[#064e3b]', isSelected);
                    card.classList.toggle('bg-emerald-50/70', isSelected);
                    card.classList.toggle('border-slate-200', !isSelected);
                    card.classList.toggle('bg-white', !isSelected);
                });
            });
        });
    </script>
</x-layouts.guest>
