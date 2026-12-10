<x-layouts.portal title="My Loans & Applications">
    {{-- Loan Application Form --}}
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-semibold text-slate-900">Apply for a Loan</h2>
        <p class="mt-1 text-xs text-slate-500">Attach required documents (PDF, JPG, or PNG). Declare outside loans if applicable.</p>

        <form method="POST" action="{{ route('member.loans.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4 text-sm">
            @csrf
            <div class="grid gap-4 sm:grid-cols-3">
                <label class="block">
                    <span class="text-xs font-semibold text-slate-700">Loan Program</span>
                    <select id="calc-product" name="loan_product_id" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($loanProducts as $product)
                            <option value="{{ $product->id }}"
                                    data-rate="{{ (float) $product->interest_rate }}"
                                    data-type="{{ $product->interest_type }}"
                                    data-proc="{{ (float) $product->processing_fee_rate }}"
                                    data-ins="{{ (float) $product->insurance_rate }}"
                                    data-ret="{{ (float) $product->retention_rate }}">
                                {{ $product->name }} ({{ number_format((float) $product->interest_rate, 2) }}%/mo, PHP {{ number_format((float) $product->min_amount) }}–{{ number_format((float) $product->max_amount) }})
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-xs font-semibold text-slate-700">Requested Amount (PHP)</span>
                    <input id="calc-amount" type="number" step="0.01" name="requested_amount" value="{{ old('requested_amount', 10000) }}" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </label>
                <label class="block">
                    <span class="text-xs font-semibold text-slate-700">Repayment Term (Months)</span>
                    <input id="calc-term" type="number" name="term_months" value="{{ old('term_months', 6) }}" min="1" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </label>
            </div>

            {{-- Live Amortization & Deductions Preview Calculator --}}
            <div class="grid gap-3 rounded-md border border-teal-200 bg-teal-50/50 p-3.5 text-xs sm:grid-cols-4">
                <div>
                    <p class="text-slate-500">Est. Total Interest</p>
                    <p id="preview-interest" class="mt-0.5 text-sm font-bold text-slate-800">PHP 0.00</p>
                </div>
                <div>
                    <p class="text-slate-500">Est. Total Deductions</p>
                    <p id="preview-deductions" class="mt-0.5 text-sm font-bold text-amber-800">PHP 0.00</p>
                </div>
                <div>
                    <p class="text-slate-500">Est. Net Proceeds</p>
                    <p id="preview-net" class="mt-0.5 text-sm font-bold text-[#064e3b]">PHP 0.00</p>
                </div>
                <div>
                    <p class="text-slate-500">Est. Avg Monthly Payment</p>
                    <p id="preview-monthly" class="mt-0.5 text-sm font-bold text-slate-900">PHP 0.00</p>
                </div>
            </div>

            <label class="block">
                <span class="text-xs font-semibold text-slate-700">Loan Purpose</span>
                <input type="text" name="loan_purpose" value="{{ old('loan_purpose') }}" required placeholder="e.g. Palay seeds, fertilizer, and farm inputs"
                       class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </label>

            <div class="grid gap-4 rounded-xl bg-slate-50 p-4 sm:grid-cols-3 text-xs">
                <label class="inline-flex items-center gap-2 font-semibold text-slate-700">
                    <input type="checkbox" name="collateral_declared" value="1" class="rounded border-slate-300 text-emerald-700">
                    Declare Collateral (if applicable)
                </label>
                <input type="text" name="collateral_description" value="{{ old('collateral_description') }}" placeholder="Collateral description (e.g. Land title / equipment)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                <input type="number" step="0.01" name="collateral_estimated_value" value="{{ old('collateral_estimated_value') }}" placeholder="Estimated Value (PHP)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
            </div>

            <div class="rounded-xl bg-amber-50/70 p-4 text-xs">
                <label class="inline-flex items-center gap-2 font-semibold text-amber-950">
                    <input type="checkbox" name="has_outside_loans" value="1" class="rounded border-amber-400 text-amber-700">
                    I have existing / outstanding loan(s) from other cooperatives or lending institutions
                </label>
                <div class="mt-3 grid gap-2 sm:grid-cols-4">
                    <input type="text" name="outside_loans[0][institution_name]" placeholder="Institution Name (if any)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                    <input type="text" name="outside_loans[0][loan_type]" placeholder="Loan Type" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                    <input type="number" step="0.01" name="outside_loans[0][remaining_balance]" placeholder="Remaining Balance" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                    <input type="number" step="0.01" name="outside_loans[0][monthly_amortization]" placeholder="Monthly Payment" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                </div>
                <div class="mt-3">
                    <span class="block font-semibold text-amber-950">Loan Commitment / Undertaking Form (Required if outside loans declared)</span>
                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        <label for="loan-commitment-file" class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-amber-700 bg-white px-3.5 py-1.5 text-xs font-semibold text-amber-900 hover:bg-amber-50">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                            </svg>
                            <span>{{ __('Attach File') }}</span>
                        </label>
                        <input id="loan-commitment-file" type="file" name="commitment_file" accept=".pdf,.jpg,.jpeg,.png" class="sr-only"
                               onchange="document.getElementById('loan-commitment-file-name').textContent = this.files[0] ? this.files[0].name : @json(__('No file selected yet'));">
                        <span id="loan-commitment-file-name" class="text-xs text-amber-900/75">{{ __('No file selected yet') }}</span>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-xs">
                <p class="font-semibold text-slate-800">Supporting Documents (Valid ID, Proof of Income, Collateral)</p>
                <input type="hidden" name="document_types[]" value="supporting_document">
                <div class="mt-2.5 flex flex-wrap items-center gap-3">
                    <label for="loan-supporting-docs" class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[#064e3b] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#064e3b] hover:bg-emerald-50">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                        </svg>
                        <span>{{ __('Attach Files') }}</span>
                    </label>
                    <input id="loan-supporting-docs" type="file" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="sr-only"
                           onchange="const out = document.getElementById('loan-supporting-docs-name'); out.textContent = this.files.length ? Array.from(this.files).map(f => f.name).join(', ') : @json(__('No file selected yet'));">
                    <span id="loan-supporting-docs-name" class="text-xs text-slate-500">{{ __('No file selected yet') }}</span>
                </div>
            </div>

            <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
                Submit Loan Application
            </button>
        </form>
    </div>

    {{-- Applications List --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-slate-900">My Loan Applications</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">App No.</th>
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3">Requested</th>
                        <th class="px-5 py-3">Approved</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($applications as $app)
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs">{{ $app->application_no }}</td>
                            <td class="px-5 py-3">{{ $app->loanProduct?->name }}</td>
                            <td class="px-5 py-3">PHP {{ number_format((float) $app->requested_amount, 2) }} ({{ $app->term_months }}m)</td>
                            <td class="px-5 py-3">{{ $app->approved_amount ? 'PHP '.number_format((float) $app->approved_amount, 2) : '-' }}</td>
                            <td class="px-5 py-3"><x-status-badge :status="$app->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No loan applications yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Active Loans & Schedules --}}
    @if ($loans->isNotEmpty())
        <div class="mt-6 space-y-4">
            <h2 class="text-base font-bold text-slate-900">Disbursements, Deductions &amp; Repayment Schedules</h2>
            @foreach ($loans as $loan)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-slate-900">{{ $loan->loan_no }} &middot; {{ $loan->loanProduct?->name }}</p>
                            <p class="text-xs text-slate-600">Principal: PHP {{ number_format((float) $loan->principal_amount, 2) }} &middot; Deductions: PHP {{ number_format((float) $loan->total_deductions, 2) }} &middot; Net Proceeds: PHP {{ number_format((float) $loan->net_proceeds, 2) }} &middot; Balance: <strong>PHP {{ number_format((float) $loan->outstanding_balance, 2) }}</strong></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('files.loan-disclosure', $loan) }}" class="enigma-btn-outline px-2.5 py-1 text-xs">
                                Disclosure PDF
                            </a>
                            <x-status-badge :status="$loan->status" />
                        </div>
                    </div>
                    @if ($loan->repaymentSchedules->isNotEmpty())
                        <div class="mt-3 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-xs">
                                <thead class="text-left text-slate-500">
                                    <tr>
                                        <th class="py-1.5 pr-3">#</th>
                                        <th class="py-1.5 pr-3">Due Date</th>
                                        <th class="py-1.5 pr-3">Total Due</th>
                                        <th class="py-1.5 pr-3">Penalty</th>
                                        <th class="py-1.5 pr-3">Paid</th>
                                        <th class="py-1.5">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($loan->repaymentSchedules as $sched)
                                        <tr>
                                            <td class="py-1.5 pr-3">{{ $sched->installment_no }}</td>
                                            <td class="py-1.5 pr-3">{{ $sched->due_date?->format('M d, Y') }}</td>
                                            <td class="py-1.5 pr-3">PHP {{ number_format((float) $sched->total_due, 2) }}</td>
                                            <td class="py-1.5 pr-3 text-rose-700">PHP {{ number_format((float) $sched->penalty_due, 2) }}</td>
                                            <td class="py-1.5 pr-3">PHP {{ number_format((float) $sched->amount_paid, 2) }}</td>
                                            <td class="py-1.5"><x-status-badge :status="$sched->status" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <script>
        (function () {
            const productEl = document.getElementById('calc-product');
            const amountEl = document.getElementById('calc-amount');
            const termEl = document.getElementById('calc-term');
            if (!productEl || !amountEl || !termEl) return;

            const fmt = (n) => 'PHP ' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            function recompute() {
                const opt = productEl.options[productEl.selectedIndex];
                const principal = Math.max(0, parseFloat(amountEl.value) || 0);
                const months = Math.max(1, parseInt(termEl.value, 10) || 1);
                const rate = (parseFloat(opt.dataset.rate) || 0) / 100;
                const type = opt.dataset.type || 'diminishing';
                const dedRate = ((parseFloat(opt.dataset.proc) || 0) + (parseFloat(opt.dataset.ins) || 0) + (parseFloat(opt.dataset.ret) || 0)) / 100;

                const deductions = principal * dedRate;
                let totalInterest = 0;
                if (type === 'flat') {
                    totalInterest = principal * rate * months;
                } else {
                    const baseP = principal / months;
                    let rem = principal;
                    for (let i = 0; i < months; i++) {
                        totalInterest += rem * rate;
                        rem = Math.max(0, rem - baseP);
                    }
                }
                const net = Math.max(0, principal - deductions);
                const avgMonthly = (principal + totalInterest) / months;

                document.getElementById('preview-interest').textContent = fmt(totalInterest);
                document.getElementById('preview-deductions').textContent = fmt(deductions);
                document.getElementById('preview-net').textContent = fmt(net);
                document.getElementById('preview-monthly').textContent = fmt(avgMonthly);
            }

            productEl.addEventListener('change', recompute);
            amountEl.addEventListener('input', recompute);
            termEl.addEventListener('input', recompute);
            recompute();
        })();
    </script>
</x-layouts.portal>
