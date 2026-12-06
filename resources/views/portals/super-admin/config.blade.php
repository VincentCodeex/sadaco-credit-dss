<x-layouts.portal title="System Configuration" subtitle="Dynamically configure membership policies, loan parameters, and Pre- & Post-Harvest facility rates">
    <div class="space-y-6">
        {{-- Global Policy Settings --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Membership, Lending &amp; DSS Policy Settings</h2>
            <div class="mt-4 divide-y divide-slate-100">
                @foreach ($settings as $setting)
                    <form method="POST" action="{{ route('super-admin.settings.update', $setting) }}" class="grid gap-3 py-3.5 lg:grid-cols-12 lg:items-center">
                        @csrf
                        @method('PATCH')
                        <div class="lg:col-span-4">
                            <span class="text-[11px] font-bold uppercase text-emerald-700">{{ $setting->group }}</span>
                            <p class="text-sm font-semibold text-slate-900">{{ $setting->label }}</p>
                            <p class="text-xs text-slate-500">{{ $setting->description }}</p>
                        </div>
                        <div class="lg:col-span-6">
                            @php
                                $val = $setting->value_json['value'] ?? $setting->value_json;
                                $formatted = is_array($val) ? json_encode($val) : (string) $val;
                            @endphp
                            <input type="text" name="raw_value" value="{{ $formatted }}" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-xs focus:border-emerald-600 focus:outline-none">
                        </div>
                        <div class="lg:col-span-2 lg:text-right">
                            <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                                Save Policy
                            </button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>

        {{-- Loan Products Configuration --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Loan Products &amp; Formula Parameters</h2>
            <div class="mt-4 space-y-5">
                @foreach ($loanProducts as $product)
                    <form method="POST" action="{{ route('super-admin.loan-products.update', $product) }}" class="rounded-xl border border-slate-200 p-4">
                        @csrf
                        @method('PATCH')
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <p class="font-bold text-slate-900">{{ $product->name }}</p>
                                <p class="text-xs text-slate-500">Code: <code>{{ $product->code }}</code></p>
                            </div>
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                                <input type="checkbox" name="is_active" value="1" @checked($product->is_active) class="rounded border-slate-300 text-emerald-700">
                                Active Product
                            </label>
                        </div>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4 text-xs">
                            <label class="block">
                                <span class="font-semibold text-slate-600">Interest Rate (%/mo)</span>
                                <input type="number" step="0.01" name="interest_rate" value="{{ $product->interest_rate }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </label>
                            <label class="block">
                                <span class="font-semibold text-slate-600">Interest Method</span>
                                <select name="interest_type" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    <option value="diminishing" @selected($product->interest_type === 'diminishing')>Diminishing</option>
                                    <option value="flat" @selected($product->interest_type === 'flat')>Flat</option>
                                </select>
                            </label>
                            <label class="block">
                                <span class="font-semibold text-slate-600">Processing Fee (%)</span>
                                <input type="number" step="0.01" name="processing_fee_rate" value="{{ $product->processing_fee_rate }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </label>
                            <label class="block">
                                <span class="font-semibold text-slate-600">Insurance (%)</span>
                                <input type="number" step="0.01" name="insurance_rate" value="{{ $product->insurance_rate }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </label>
                            <label class="block">
                                <span class="font-semibold text-slate-600">Retention / CBU (%)</span>
                                <input type="number" step="0.01" name="retention_rate" value="{{ $product->retention_rate }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </label>
                            <label class="block">
                                <span class="font-semibold text-slate-600">Late Penalty (%)</span>
                                <input type="number" step="0.01" name="late_penalty_rate" value="{{ $product->late_penalty_rate }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </label>
                            <label class="block">
                                <span class="font-semibold text-slate-600">Penalty Grace Days</span>
                                <input type="number" name="penalty_grace_days" value="{{ $product->penalty_grace_days }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </label>
                            <label class="block">
                                <span class="font-semibold text-slate-600">CBU Multiplier</span>
                                <input type="number" step="0.01" name="cbu_multiplier" value="{{ $product->cbu_multiplier }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </label>
                            <label class="block">
                                <span class="font-semibold text-slate-600">Min Amount (PHP)</span>
                                <input type="number" step="0.01" name="min_amount" value="{{ $product->min_amount }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </label>
                            <label class="block">
                                <span class="font-semibold text-slate-600">Max Amount (PHP)</span>
                                <input type="number" step="0.01" name="max_amount" value="{{ $product->max_amount }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </label>
                            <label class="block">
                                <span class="font-semibold text-slate-600">Term (Min / Max Months)</span>
                                <div class="mt-1 flex gap-2">
                                    <input type="number" name="min_term_months" value="{{ $product->min_term_months }}" required class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5">
                                    <input type="number" name="max_term_months" value="{{ $product->max_term_months }}" required class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5">
                                </div>
                            </label>
                            <label class="block">
                                <span class="font-semibold text-slate-600">Collateral Required Above</span>
                                <input type="number" step="0.01" name="requires_collateral_above" value="{{ $product->requires_collateral_above }}" placeholder="Optional" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </label>
                        </div>
                        <div class="mt-3 text-right">
                            <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                                Save {{ $product->name }}
                            </button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>

        {{-- Facility Rates Configuration --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Pre- &amp; Post-Harvest Facility Rates</h2>
            <div class="mt-4 space-y-3">
                @foreach ($facilities as $facility)
                    <form method="POST" action="{{ route('super-admin.facilities.update', $facility) }}" class="grid gap-3 rounded-xl border border-slate-200 p-4 text-xs sm:grid-cols-2 lg:grid-cols-7 lg:items-end">
                        @csrf
                        @method('PATCH')
                        <div class="lg:col-span-2">
                            <p class="text-sm font-bold text-slate-900">{{ $facility->name }}</p>
                            <p class="text-slate-500">per {{ $facility->unit_type }} &middot; {{ $facility->output_metric }}</p>
                        </div>
                        <label>
                            <span class="font-semibold text-slate-600">Member Rate</span>
                            <input type="number" step="0.01" name="member_rate" value="{{ $facility->member_rate }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                        </label>
                        <label>
                            <span class="font-semibold text-slate-600">Non-Member Rate</span>
                            <input type="number" step="0.01" name="non_member_rate" value="{{ $facility->non_member_rate }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                        </label>
                        <label>
                            <span class="font-semibold text-slate-600">Daily Capacity</span>
                            <input type="number" name="daily_capacity" value="{{ $facility->daily_capacity }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                        </label>
                        <label>
                            <span class="font-semibold text-slate-600">Status</span>
                            <select name="status" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                <option value="available" @selected($facility->status === 'available')>Available</option>
                                <option value="maintenance" @selected($facility->status === 'maintenance')>Maintenance</option>
                                <option value="unavailable" @selected($facility->status === 'unavailable')>Unavailable</option>
                            </select>
                        </label>
                        <div class="flex items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
                                <input type="checkbox" name="requires_operator" value="1" @checked($facility->requires_operator) class="rounded border-slate-300 text-emerald-700">
                                Operator
                            </label>
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 font-semibold text-white hover:bg-emerald-800">Save</button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.portal>
