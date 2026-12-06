<x-layouts.guest title="Sign In" :bare="true">
    <div class="enigma-login px-4 py-6 sm:px-8">
        <div class="relative z-10 mx-auto max-w-7xl">
            <div class="block min-h-screen xl:grid xl:grid-cols-2 xl:gap-4">
                {{-- Left Curved Primary Info Panel (Authentic Enigma) --}}
                <div class="hidden min-h-screen flex-col xl:flex">
                    <a href="{{ route('home') }}" class="flex items-center pt-5">
                        <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Official Seal"
                             class="h-10 w-10 rounded-full bg-white p-0.5 object-cover shadow-xs">
                        <span class="ml-3 text-lg font-medium text-white">SADACO</span>
                    </a>

                    <div class="my-auto pr-16">
                        <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Cooperative Seal"
                             class="h-36 w-36 rounded-full bg-white p-1.5 shadow-xl ring-4 ring-white/15">
                        <div class="mt-8 text-4xl font-medium leading-tight text-white">
                            A few more clicks to <br> sign in to your portal.
                        </div>
                        <div class="mt-4 text-base text-white/75">
                            San Agustin DAVSUR Agriculture Cooperative — Lending Decision Support (XGBoost + SHAP) &amp; Agricultural Facilities System.
                        </div>
                        <p class="mt-3 text-xs font-medium tracking-widest uppercase text-amber-300">
                            One Vision, One Belief, One Feeling
                        </p>
                    </div>
                </div>

                {{-- Right Clean Form Panel --}}
                <div class="my-10 flex min-h-[85vh] items-center xl:my-0 xl:min-h-screen">
                    <div class="mx-auto w-full max-w-md rounded-md bg-white px-6 py-8 shadow-md xl:ml-20 xl:bg-transparent xl:p-0 xl:shadow-none">
                        <div class="mb-5 flex items-center justify-center gap-3 xl:hidden">
                            <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Logo" class="h-11 w-11 rounded-full object-cover">
                            <span class="text-lg font-medium text-[#064e3b]">SADACO Credit DSS</span>
                        </div>

                        <h1 class="text-center text-2xl font-bold text-slate-800 xl:text-left xl:text-3xl">Sign In</h1>
                        <p class="mt-2 text-center text-sm text-slate-500 xl:text-left">
                            Super Admin, Admin, Member, Non-Member &amp; Machine Operator Portal
                        </p>

                        @if (session('status'))
                            <div class="mt-5 rounded-md border border-teal-200 bg-teal-50 px-3.5 py-2.5 text-xs text-teal-900">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="mt-5 rounded-md border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-800">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.attempt') }}" class="mt-7">
                            @csrf
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                                   placeholder="Email"
                                   class="enigma-input py-3 px-4">

                            <input id="password" name="password" type="password" required autocomplete="current-password"
                                   placeholder="Password"
                                   class="enigma-input mt-4 py-3 px-4">

                            <div class="mt-4 flex items-center justify-between text-xs text-slate-600 sm:text-sm">
                                <label class="inline-flex cursor-pointer items-center gap-2 select-none">
                                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#064e3b] focus:ring-[#064e3b]">
                                    <span>Remember me</span>
                                </label>
                                <a href="{{ route('home') }}" class="text-slate-500 hover:text-slate-800">Back to Home</a>
                            </div>

                            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                                <button type="submit" class="enigma-btn-primary w-full py-3 sm:w-36">
                                    Login
                                </button>
                                <a href="{{ route('register') }}" class="enigma-btn-outline w-full py-3 sm:w-36">
                                    Register
                                </a>
                            </div>
                        </form>

                        <p class="mt-10 text-center text-xs text-slate-500 xl:text-left">
                            San Agustin DAVSUR Agriculture Cooperative &middot; Digos City, Davao del Sur
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.guest>
