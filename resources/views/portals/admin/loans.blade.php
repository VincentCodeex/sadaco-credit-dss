<x-layouts.portal title="Loan Processing, Credit DSS & Demand Letters" subtitle="Verify applications, run XGBoost + SHAP risk support, approve/reject loans, disburse, record repayments & issue Demand Letters">
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Applications in Queue" :value="$applications->total()" accent="emerald" />
        <x-stat-card label="Loans (Approved / Active)" :value="$activeLoans->count()" accent="sky" />
        <x-stat-card label="Demand Letters Issued" :value="$demandLettersCount" subtext="1st, 2nd & 3rd overdue notices" accent="rose" />
    </div>

    <div class="space-y-5">
        <h2 class="text-base font-bold text-slate-900">1. Loan Applications Verification, XGBoost + SHAP DSS &amp; Admin Decision</h2>
        @forelse ($applications as $app)
            @php $assessment = $app->latestRiskAssessment; @endphp
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <p class="font-bold text-slate-900">{{ $app->user?->name }} &middot; {{ $app->loanProduct?->name }} <span class="font-mono text-xs text-slate-500">({{ $app->application_no }})</span></p>
                        <p class="text-xs text-slate-600">Requested: <strong>PHP {{ number_format((float) $app->requested_amount, 2) }}</strong> for {{ $app->term_months }} mos &middot; Purpose: {{ $app->loan_purpose }}</p>
                    </div>
                    <x-status-badge :status="$app->status" />
                </div>

                {{-- Documents, Outside Loans, Commitment & DSS Risk Summary --}}
                <div class="mt-3 grid gap-3 text-xs lg:grid-cols-3">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="font-bold text-slate-700">Supporting Documents &amp; Collateral</p>
                        @if ($app->collateral_declared)
                            <p class="mt-1 text-emerald-800">Collateral: {{ $app->collateral_description }} (PHP {{ number_format((float) $app->collateral_estimated_value, 2) }})</p>
                        @endif
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            @forelse ($app->documents as $doc)
                                <a href="{{ route('files.loan-document', $doc) }}" class="rounded bg-white px-2 py-1 font-medium text-emerald-700 ring-1 ring-slate-200 hover:bg-emerald-50">
                                    {{ $doc->document_type }}
                                </a>
                            @empty
                                <span class="text-slate-400">No files</span>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="font-bold text-slate-700">Outside Loans &amp; Commitment Form</p>
                        @forelse ($app->outsideLoans as $out)
                            <p class="mt-1">{{ $out->institution_name }}: Bal PHP {{ number_format((float) $out->remaining_balance, 2) }} (PHP {{ number_format((float) $out->monthly_amortization, 2) }}/mo)</p>
                        @empty
                            <p class="mt-1 text-slate-400">None declared</p>
                        @endforelse
                        @if ($app->commitment)
                            <a href="{{ route('files.loan-commitment', $app->commitment) }}" class="mt-1.5 inline-block font-semibold text-emerald-700 hover:underline">
                                View Commitment / Undertaking Form
                            </a>
                        @endif
                    </div>

                    <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-bold text-amber-950">XGBoost Risk Support (Advisory Only)</p>
                            @if (! in_array($app->status, [\App\Enums\LoanApplicationStatus::Approved, \App\Enums\LoanApplicationStatus::Rejected, \App\Enums\LoanApplicationStatus::Disbursed], true))
                                <form method="POST" action="{{ route('admin.loans.assess', $app) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-amber-500 px-2.5 py-1 text-[11px] font-bold text-emerald-950 hover:bg-amber-400">
                                        {{ $assessment ? 'Re-Run DSS' : 'Run XGBoost + SHAP' }}
                                    </button>
                                </form>
                            @endif
                        </div>

                        @if ($assessment)
                            <div class="mt-2 space-y-1">
                                <p>Risk Tier: <x-status-badge :status="$assessment->risk_level" /> &middot; Default Prob: <strong>{{ number_format(((float) $assessment->default_probability) * 100, 2) }}%</strong></p>
                                <p class="font-bold text-emerald-800">Recommended Limit: PHP {{ number_format((float) $assessment->recommended_loan_limit, 2) }}</p>
                                @php $bk = $assessment->limit_rule_breakdown_json ?? []; @endphp
                                @if (! empty($bk))
                                    <p class="text-[11px] text-slate-600">
                                        CBU Cap: PHP {{ number_format((float) ($bk['cbu_based_cap'] ?? 0), 2) }} &middot;
                                        Cycle Cap: PHP {{ number_format((float) ($bk['cycle_based_cap'] ?? 0), 2) }} &middot;
                                        Risk Mult: {{ $bk['risk_multiplier'] ?? '-' }}x
                                    </p>
                                @endif
                            </div>
                        @else
                            <p class="mt-2 text-slate-600">Verify borrower data first, then click <strong>Run XGBoost + SHAP</strong> to generate credit risk &amp; loan limit support.</p>
                        @endif
                    </div>
                </div>

                {{-- Per-Borrower SHAP Visual Explanation Chart + Objective 8.4 Feedback --}}
                @if ($assessment)
                    <div class="mt-3 space-y-2.5">
                        <x-shap-local-chart :factors="$assessment->shap_values_json ?? []" :base-value="$assessment->shap_base_value" :limit="8" />

                        <form method="POST" action="{{ route('dss.feedback.store', $assessment) }}"
                              class="flex flex-wrap items-center gap-2 rounded-md border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs">
                            @csrf
                            <span class="font-medium text-slate-700">Rate SHAP Clarity &amp; Usefulness (Obj. 8.4):</span>
                            <label class="flex items-center gap-1 text-slate-600">
                                Clarity
                                <select name="clarity_rating" class="rounded border border-slate-300 bg-white px-1.5 py-1 text-xs">
                                    @for ($r = 5; $r >= 1; $r--)
                                        <option value="{{ $r }}">{{ $r }}/5</option>
                                    @endfor
                                </select>
                            </label>
                            <label class="flex items-center gap-1 text-slate-600">
                                Usefulness
                                <select name="usefulness_rating" class="rounded border border-slate-300 bg-white px-1.5 py-1 text-xs">
                                    @for ($r = 5; $r >= 1; $r--)
                                        <option value="{{ $r }}">{{ $r }}/5</option>
                                    @endfor
                                </select>
                            </label>
                            <input type="text" name="comments" placeholder="Optional feedback on SHAP explanation..."
                                   class="min-w-44 flex-1 rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                            <button type="submit" class="rounded bg-[#064e3b] px-2.5 py-1 font-medium text-white hover:bg-[#065f46]">
                                Save Rating
                            </button>
                        </form>
                    </div>
                @endif

                @if (! in_array($app->status, [\App\Enums\LoanApplicationStatus::Approved, \App\Enums\LoanApplicationStatus::Rejected, \App\Enums\LoanApplicationStatus::Disbursed], true))
                    <div class="mt-4 grid gap-3 lg:grid-cols-2">
                        <form method="POST" action="{{ route('admin.loans.verify', $app) }}" class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 p-3 text-xs">
                            @csrf
                            <input type="number" step="0.01" name="verified_income" value="{{ $app->verified_income ?? ($app->user?->memberProfile?->monthly_income ?? 0) }}" required placeholder="Verified Income" class="w-32 rounded-lg border border-slate-300 px-2 py-1.5">
                            <input type="number" step="0.01" name="verified_liabilities" value="{{ $app->verified_liabilities ?? $app->outsideLoans->sum('remaining_balance') }}" required placeholder="Verified Liabilities" class="w-36 rounded-lg border border-slate-300 px-2 py-1.5">
                            <button type="submit" class="rounded-lg bg-sky-700 px-3 py-1.5 font-semibold text-white hover:bg-sky-800">Mark Verified</button>
                        </form>

                        <form method="POST" action="{{ route('admin.loans.decide', $app) }}" class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 p-3 text-xs">
                            @csrf
                            <select name="decision" class="rounded-lg border border-slate-300 px-2 py-1.5">
                                <option value="approved">Approve</option>
                                <option value="rejected">Reject</option>
                            </select>
                            <input type="number" step="0.01" name="approved_amount" value="{{ $assessment ? min((float) $app->requested_amount, (float) $assessment->recommended_loan_limit) : $app->requested_amount }}" placeholder="Approved Amt" class="w-28 rounded-lg border border-slate-300 px-2 py-1.5">
                            <input type="text" name="decision_remarks" placeholder="Admin final decision remarks" class="min-w-32 flex-1 rounded-lg border border-slate-300 px-2 py-1.5">
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 font-bold text-white hover:bg-emerald-800">Submit Final Decision</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">No loan applications yet.</div>
        @endforelse
    </div>

    <div class="mt-8 space-y-5">
        <h2 class="text-base font-bold text-slate-900">2. Approved / Active Loans — Disbursement, Repayments, Penalties &amp; Demand Letters</h2>
        @forelse ($activeLoans as $loan)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <p class="font-bold text-slate-900">{{ $loan->loan_no }} &middot; {{ $loan->user?->name }} ({{ $loan->loanProduct?->name }})</p>
                        <p class="text-xs text-slate-600">Principal: PHP {{ number_format((float) $loan->principal_amount, 2) }} &middot; Deductions: PHP {{ number_format((float) $loan->total_deductions, 2) }} &middot; Net Proceeds: <strong>PHP {{ number_format((float) $loan->net_proceeds, 2) }}</strong> &middot; Outstanding: <strong>PHP {{ number_format((float) $loan->outstanding_balance, 2) }}</strong></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('files.loan-disclosure', $loan) }}" class="enigma-btn-outline px-2.5 py-1 text-xs">
                            Disclosure PDF
                        </a>
                        <x-status-badge :status="$loan->status" />
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap gap-3 text-xs">
                    @if ($loan->status === \App\Enums\LoanStatus::PendingDisbursement)
                        <form method="POST" action="{{ route('admin.loans.disburse', $loan) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-bold text-white hover:bg-emerald-800">
                                Record Manual Disbursement &amp; Generate Schedule
                            </button>
                        </form>
                    @elseif (in_array($loan->status, [\App\Enums\LoanStatus::Active, \App\Enums\LoanStatus::Overdue], true))
                        <form method="POST" action="{{ route('admin.loans.repayments.store', $loan) }}" class="flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 p-2.5">
                            @csrf
                            <input type="number" step="0.01" min="0.01" name="amount_paid" required placeholder="Payment Amount" class="w-28 rounded-lg border border-slate-300 bg-white px-2 py-1.5">
                            <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required class="rounded-lg border border-slate-300 bg-white px-2 py-1.5">
                            <input type="text" name="or_number" required placeholder="OR Number" class="w-28 rounded-lg border border-slate-300 bg-white px-2 py-1.5">
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 font-semibold text-white">Post Repayment</button>
                        </form>

                        <form method="POST" action="{{ route('admin.loans.demand-letters.store', $loan) }}" class="flex flex-wrap items-center gap-2 rounded-xl bg-rose-50 p-2.5">
                            @csrf
                            <select name="letter_level" class="rounded-lg border border-rose-200 bg-white px-2 py-1.5">
                                <option value="1st">1st Demand Letter</option>
                                <option value="2nd">2nd Demand Letter</option>
                                <option value="3rd">3rd Demand Letter</option>
                            </select>
                            <button type="submit" class="rounded-lg bg-rose-700 px-3 py-1.5 font-semibold text-white">Generate PDF</button>
                        </form>
                    @endif
                </div>

                @if ($loan->demandLetters->isNotEmpty())
                    <div class="mt-3 flex flex-wrap gap-2 text-xs">
                        <span class="font-semibold text-rose-800">Issued Demand Letters:</span>
                        @foreach ($loan->demandLetters as $letter)
                            <a href="{{ route('files.demand-letter', $letter) }}" class="rounded bg-rose-50 px-2.5 py-1 font-semibold text-rose-700 ring-1 ring-rose-200 hover:bg-rose-100">
                                {{ strtoupper($letter->letter_level) }} ({{ $letter->reference_no }}) PDF
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">No approved or active loans yet.</div>
        @endforelse
    </div>
</x-layouts.portal>
