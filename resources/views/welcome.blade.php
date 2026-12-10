<x-layouts.guest title="Welcome">
    {{-- Premium Agricultural Cooperative Hero --}}
    <section class="relative overflow-hidden bg-[#053b2c] text-white">
        <img src="{{ asset('images/sadaco-auth-bg.jpg') }}" alt="" aria-hidden="true"
             class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center opacity-30">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#042f23]/95 via-[#064e3b]/85 to-[#064e3b]/60"></div>

        <div class="relative z-10 mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 lg:py-20">
            <div class="grid items-center gap-10 lg:grid-cols-12">
                <div class="lg:col-span-8">
                    <div class="inline-flex items-center gap-2 rounded-full border border-amber-300/30 bg-amber-400/15 px-3.5 py-1 text-xs font-medium text-amber-200">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-300"></span>
                        <span>Digos City, Davao del Sur &middot; CDA Reg. No. 9520-11018448</span>
                    </div>

                    <div class="mt-5 flex flex-col items-start gap-4 sm:flex-row sm:items-center">
                        <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="San Agustin DAVSUR Agriculture Cooperative Seal"
                             class="h-20 w-20 shrink-0 rounded-full bg-white p-1 shadow-xl ring-4 ring-white/20 sm:h-24 sm:w-24">
                        <div>
                            <h1 class="text-2xl font-bold tracking-tight text-white sm:text-4xl lg:leading-tight">
                                San Agustin DAVSUR Agriculture Cooperative
                            </h1>
                            <p class="mt-1 text-xs font-semibold tracking-widest uppercase text-amber-300">
                                One Vision, One Belief, One Feeling
                            </p>
                        </div>
                    </div>

                    <p class="mt-5 max-w-2xl text-sm leading-relaxed text-emerald-50/90 sm:text-base">
                        Easy access to cooperative member loans, digital passbooks, and pre- and post-harvest farm machinery for San Agustin and Davao del Sur farmers.
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a href="{{ route('login') }}" class="sadaco-btn-gold px-6 py-3">
                            {{ __('Sign In to Portal') }}
                        </a>
                        <a href="{{ route('register', ['type' => 'member']) }}"
                           class="inline-flex items-center justify-center rounded-lg border border-white/30 bg-white/10 px-5 py-3 text-sm font-semibold text-white backdrop-blur-xs transition hover:bg-white/20">
                            {{ __('Register as Member') }}
                        </a>
                        <a href="{{ route('register', ['type' => 'non_member']) }}"
                           class="inline-flex items-center justify-center rounded-lg border border-white/25 bg-transparent px-5 py-3 text-sm font-semibold text-emerald-50 transition hover:bg-white/10">
                            {{ __('Register as Non-Member') }}
                        </a>
                    </div>
                </div>

                {{-- Quick Cooperative Summary Card --}}
                <div class="lg:col-span-4">
                    <div class="rounded-2xl border border-white/15 bg-white/10 p-6 backdrop-blur-md">
                        <p class="text-xs font-semibold uppercase tracking-wider text-amber-300">Member &amp; Farmer Services</p>
                        <ul class="mt-4 space-y-3.5 text-sm text-emerald-50">
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-400/20 text-xs font-bold text-amber-300">1</span>
                                <span><strong class="text-white">Cooperative Loans</strong> — Agricultural, Microfinance, and RELOD programs with transparent rates.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-400/20 text-xs font-bold text-amber-300">2</span>
                                <span><strong class="text-white">Farm Facilities</strong> — Book Tiller, Bao-bao, Thresher, Rice Mill, and Sun-Drying Floor online.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-400/20 text-xs font-bold text-amber-300">3</span>
                                <span><strong class="text-white">Digital e-Passbook</strong> — Track your Share Capital, CBU, and Savings balances anytime.</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Step-by-Step Guide for Farmers --}}
    <section class="border-b border-slate-200/80 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">How to Get Started</h2>
                    <p class="text-xs text-slate-500">Simple steps to book farm machinery or become a SADACO Member</p>
                </div>
            </div>
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['step' => 'Step 1', 'title' => 'Create Your Account', 'desc' => 'Choose Member or Non-Member registration and fill in your name, email, and mobile number.'],
                    ['step' => 'Step 2', 'title' => 'Wait for Activation', 'desc' => 'SADACO office staff reviews and activates your account so you can sign in safely.'],
                    ['step' => 'Step 3', 'title' => 'Book or Apply Online', 'desc' => 'Reserve farm facilities right away, or upload your membership documents step by step.'],
                    ['step' => 'Step 4', 'title' => 'Visit SADACO Office', 'desc' => 'Complete PMES seminar and office payments with Official Receipts at Purok 5, San Agustin.'],
                ] as $guide)
                    <div class="rounded-xl border border-slate-200/80 bg-[#f8faf8] p-4">
                        <span class="inline-block rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-[#064e3b]">{{ $guide['step'] }}</span>
                        <h3 class="mt-2 text-sm font-semibold text-slate-900">{{ $guide['title'] }}</h3>
                        <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $guide['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Loan Programs & Agricultural Facilities Showcase --}}
    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Member Loan Programs --}}
            <div class="enigma-box overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 bg-gradient-to-r from-emerald-50/80 to-white px-6 py-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">{{ __('Member Loan Programs') }}</h2>
                        <p class="text-xs text-slate-500">Available to active SADACO regular members</p>
                    </div>
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-[#064e3b]">
                        {{ $loanProducts->count() }} Active
                    </span>
                </div>

                <div class="divide-y divide-slate-100 px-6 py-2">
                    @forelse ($loanProducts as $product)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-4">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900">{{ $product->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500 tabular-nums">
                                    &#8369;{{ number_format((float) $product->min_amount, 2) }} &ndash; &#8369;{{ number_format((float) $product->max_amount, 2) }}
                                    &middot; {{ $product->min_term_months }}&ndash;{{ $product->max_term_months }} mos.
                                </p>
                            </div>
                            <span class="shrink-0 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-[#064e3b] tabular-nums">
                                {{ number_format((float) $product->interest_rate, 2) }}% / mo
                            </span>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-slate-500">No loan programs available.</p>
                    @endforelse
                </div>
            </div>

            {{-- Pre- and Post-Harvest Facilities --}}
            <div class="enigma-box overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 bg-gradient-to-r from-amber-50/70 to-white px-6 py-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">{{ __('Pre- & Post-Harvest Facilities') }}</h2>
                        <p class="text-xs text-slate-500">Open to both Members and Non-Members</p>
                    </div>
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">
                        {{ $facilities->count() }} Facilities
                    </span>
                </div>

                <div class="divide-y divide-slate-100 px-6 py-2">
                    @forelse ($facilities as $facility)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3.5">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900">{{ $facility->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ ucwords(str_replace('_', ' ', $facility->category)) }} &middot; per {{ $facility->unit_type }}
                                </p>
                            </div>
                            <div class="text-right text-xs tabular-nums">
                                <p class="font-semibold text-[#064e3b]">Member: &#8369;{{ number_format((float) $facility->member_rate, 2) }}</p>
                                <p class="text-slate-500">Non-Member: &#8369;{{ number_format((float) $facility->non_member_rate, 2) }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-slate-500">No facilities available.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
</x-layouts.guest>
