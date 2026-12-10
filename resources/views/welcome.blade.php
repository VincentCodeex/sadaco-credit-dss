<x-layouts.guest title="Welcome">
    <section class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-center">
                <div class="flex items-start gap-5">
                    <img src="{{ asset('images/sadaco-logo.jpg') }}" alt="San Agustin DAVSUR Agriculture Cooperative Official Seal"
                         class="h-20 w-20 shrink-0 rounded-full border border-slate-200 bg-white p-1 shadow-xs sm:h-24 sm:w-24">
                    <div class="max-w-2xl">
                        <p class="text-xs font-medium uppercase tracking-wider text-[#064e3b]">
                            San Agustin DAVSUR Agriculture Cooperative &middot; Digos City, Davao del Sur
                        </p>
                        <h1 class="mt-1 text-2xl font-medium tracking-tight text-slate-900 sm:text-3xl">
                            {{ __('SADACO Credit Decision Support & Facilities System') }}
                        </h1>
                        <p class="mt-2 text-sm text-slate-500">
                            Membership processing, digital e-Passbooks, explainable XGBoost + SHAP credit risk decision support, and Pre- &amp; Post-Harvest machinery booking.
                            <span class="font-medium text-slate-700">One Vision, One Belief, One Feeling.</span>
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap gap-2.5">
                    <a href="{{ route('login') }}" class="enigma-btn-primary px-5 py-2.5">
                        {{ __('Sign In to Portal') }}
                    </a>
                    <a href="{{ route('register') }}" class="enigma-btn-outline px-5 py-2.5">
                        {{ __('Register as Non-Member') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Configured Loan Programs --}}
            <div class="enigma-box p-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                    <div>
                        <h2 class="text-base font-medium text-slate-800">{{ __('Member Loan Programs') }}</h2>
                        <p class="text-xs text-slate-500">Decision-supported by XGBoost &amp; SHAP (final decision by Admin)</p>
                    </div>
                    <span class="rounded-md bg-teal-600/10 px-2.5 py-1 text-xs font-medium text-teal-700">
                        {{ $loanProducts->count() }} Active
                    </span>
                </div>

                <div class="mt-2 divide-y divide-slate-100">
                    @forelse ($loanProducts as $product)
                        <div class="flex items-center justify-between gap-4 py-3.5">
                            <div>
                                <p class="text-sm font-medium text-slate-800">{{ $product->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    PHP {{ number_format((float) $product->min_amount, 2) }} &ndash; {{ number_format((float) $product->max_amount, 2) }}
                                    &middot; {{ $product->min_term_months }}&ndash;{{ $product->max_term_months }} months
                                </p>
                            </div>
                            <span class="shrink-0 rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-[#064e3b]">
                                {{ number_format((float) $product->interest_rate, 2) }}% / mo ({{ ucfirst($product->interest_type) }})
                            </span>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-slate-500">No active loan products configured yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- Pre- and Post-Harvest Facilities --}}
            <div class="enigma-box p-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                    <div>
                        <h2 class="text-base font-medium text-slate-800">{{ __('Pre- & Post-Harvest Facilities') }}</h2>
                        <p class="text-xs text-slate-500">Available for booking by verified Members and approved Non-Members</p>
                    </div>
                    <span class="rounded-md bg-amber-500/15 px-2.5 py-1 text-xs font-medium text-amber-800">
                        {{ $facilities->count() }} Facilities
                    </span>
                </div>

                <div class="mt-2 divide-y divide-slate-100">
                    @forelse ($facilities as $facility)
                        <div class="flex items-center justify-between gap-4 py-3.5">
                            <div>
                                <p class="text-sm font-medium text-slate-800">{{ $facility->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ ucwords(str_replace('_', ' ', $facility->category)) }} &middot; per {{ $facility->unit_type }}
                                </p>
                            </div>
                            <div class="text-right text-xs">
                                <p class="font-medium text-[#064e3b]">Member: PHP {{ number_format((float) $facility->member_rate, 2) }}</p>
                                <p class="text-slate-500">Non-Member: PHP {{ number_format((float) $facility->non_member_rate, 2) }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-slate-500">No facilities configured yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
</x-layouts.guest>
