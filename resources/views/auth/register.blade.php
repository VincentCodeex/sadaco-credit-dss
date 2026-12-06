<x-layouts.guest title="Non-Member Registration" :bare="true">
    <div class="enigma-login px-4 py-6 sm:px-8">
        <div class="relative z-10 mx-auto max-w-7xl">
            <div class="block min-h-screen xl:grid xl:grid-cols-2 xl:gap-4">
                {{-- Left Curved Primary Info Panel --}}
                <div class="hidden min-h-screen flex-col xl:flex">
                    <a href="{{ route('home') }}" class="flex items-center pt-5">
                        <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Official Seal"
                             class="h-10 w-10 rounded-full bg-white p-0.5 object-cover shadow-xs">
                        <span class="ml-3 text-lg font-medium text-white">SADACO</span>
                    </a>

                    <div class="my-auto pr-16">
                        <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="SADACO Cooperative Seal"
                             class="h-32 w-32 rounded-full bg-white p-1.5 shadow-xl ring-4 ring-white/15">
                        <div class="mt-8 text-4xl font-medium leading-tight text-white">
                            Create your SADACO <br> Non-Member account.
                        </div>
                        <div class="mt-4 text-base text-white/75">
                            Book Pre- &amp; Post-Harvest agricultural facilities or submit your cooperative membership application once activated by Admin.
                        </div>
                    </div>
                </div>

                {{-- Right Registration Form --}}
                <div class="my-8 flex min-h-[85vh] items-center xl:my-0 xl:min-h-screen">
                    <div class="mx-auto w-full max-w-md rounded-md bg-white px-6 py-8 shadow-md xl:ml-20 xl:bg-transparent xl:p-0 xl:shadow-none">
                        <h1 class="text-center text-2xl font-bold text-slate-800 xl:text-left xl:text-3xl">Non-Member Account Registration</h1>
                        <p class="mt-2 text-center text-xs text-slate-500 xl:text-left">
                            Submit your account for SADACO Admin approval.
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
                                   placeholder="Full Name" class="enigma-input py-2.5 px-4">

                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                                   placeholder="Email Address" class="enigma-input py-2.5 px-4">

                            <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required
                                   placeholder="Mobile Number (09XXXXXXXXX)" class="enigma-input py-2.5 px-4">

                            <div class="grid gap-3 sm:grid-cols-2">
                                <input id="password" name="password" type="password" required autocomplete="new-password"
                                       placeholder="Password (8+ chars)" class="enigma-input py-2.5 px-4">
                                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                                       placeholder="Confirm Password" class="enigma-input py-2.5 px-4">
                            </div>

                            <label class="flex items-start gap-2.5 rounded-md border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
                                <input type="checkbox" name="privacy_consent" value="1" required @checked(old('privacy_consent'))
                                       class="mt-0.5 rounded border-slate-300 text-[#064e3b] focus:ring-[#064e3b]">
                                <span>
                                    I consent to the collection and processing of my personal and cooperative transaction records by <strong>SADACO</strong> in accordance with the Philippine Data Privacy Act of 2012 (RA 10173).
                                </span>
                            </label>

                            <div class="pt-2 flex flex-col gap-3 sm:flex-row">
                                <button type="submit" class="enigma-btn-primary w-full py-3 sm:w-44">
                                    Register
                                </button>
                                <a href="{{ route('login') }}" class="enigma-btn-outline w-full py-3 sm:w-36">
                                    Sign In
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.guest>
