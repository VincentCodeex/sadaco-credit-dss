<x-layouts.portal title="Lending DSS & SHAP Oversight">
    {{-- Governance & ML Health Banner --}}
    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-950 lg:col-span-2">
            <p class="font-semibold">Decision Support Notice</p>
            <p class="mt-1">Risk scores, suggested limits, and SHAP charts are advisory only. Final loan decisions remain with authorized SADACO officers.</p>
        </div>
        <div class="rounded-2xl border {{ $mlHealth['online'] ? 'border-emerald-200 bg-emerald-50 text-emerald-950' : 'border-rose-200 bg-rose-50 text-rose-950' }} p-4 text-xs">
            <div class="flex items-center justify-between">
                <p class="font-semibold">ML Risk Service</p>
                <x-status-badge :status="$mlHealth['online'] ? 'active' : 'overdue'" />
            </div>
            <p class="mt-1">{{ $mlHealth['message'] }}</p>
            @if ($mlHealth['active_model_version'])
                <p class="mt-1 font-mono text-[11px]">Active: {{ $mlHealth['active_model_version'] }}</p>
            @endif
        </div>
    </div>

    {{-- Retraining Controls --}}
    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        {{-- 1. Historical CSV Upload --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-slate-900">Train from CSV</h2>
                <a href="{{ route('super-admin.dss.csv-template') }}" class="text-xs font-medium text-emerald-700 hover:underline">Template</a>
            </div>
            <p class="mt-1 text-xs text-slate-500">Upload historical loan records (requires a <code>defaulted</code> column: 0 = paid, 1 = defaulted).</p>
            <form method="POST" action="{{ route('super-admin.dss.retrain-csv') }}" enctype="multipart/form-data" class="mt-3 space-y-2.5">
                @csrf
                <div class="flex items-center gap-2">
                    <label for="dss-csv-upload" class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[#064e3b] bg-white px-3 py-1.5 text-xs font-semibold text-[#064e3b] hover:bg-emerald-50">
                        <span>{{ __('Attach File') }}</span>
                    </label>
                    <input id="dss-csv-upload" type="file" name="dataset_csv" accept=".csv,.txt" required class="sr-only"
                           onchange="document.getElementById('dss-csv-name').textContent = this.files[0] ? this.files[0].name : @json(__('No file selected yet'));">
                    <span id="dss-csv-name" class="truncate text-xs text-slate-500">{{ __('No file selected yet') }}</span>
                </div>
                <button type="submit" class="w-full rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                    Upload CSV &amp; Train
                </button>
            </form>
        </div>

        {{-- 2. Retrain from Database Outcomes --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-sm font-semibold text-slate-900">Retrain from Database</h2>
            <p class="mt-1 text-xs text-slate-500">Uses completed (Fully Paid / Defaulted) SADACO loans recorded in the database.</p>
            <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700">
                Completed loans available: <strong>{{ $completedDbLoansCount }}</strong> <span class="text-slate-400">(min. 30)</span>
            </p>
            <form method="POST" action="{{ route('super-admin.dss.retrain-db') }}" class="mt-3">
                @csrf
                <button type="submit" class="w-full rounded-xl bg-sky-700 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-800">
                    Retrain from Database
                </button>
            </form>
        </div>

        {{-- 3. Development Synthetic Data --}}
        <div class="rounded-2xl border border-dashed border-amber-300 bg-amber-50/40 p-5 shadow-xs">
            <h2 class="text-sm font-semibold text-amber-950">Synthetic Test Mode</h2>
            <p class="mt-1 text-xs text-amber-900/80">Trains a <code>synthetic_dev</code> model for testing only (never reported as live results).</p>
            <form method="POST" action="{{ route('super-admin.dss.retrain-dev') }}" class="mt-3 flex items-center gap-2">
                @csrf
                <input type="number" name="synthetic_samples" value="600" min="150" max="3000" class="w-24 rounded-xl border border-amber-300 bg-white px-2.5 py-2 text-xs">
                <button type="submit" class="flex-1 rounded-xl bg-amber-500 px-3 py-2 text-xs font-semibold text-emerald-950 hover:bg-amber-400">
                    Run Test Train
                </button>
            </form>
        </div>
    </div>

    {{-- Active Model Evaluation Comparison & Global SHAP --}}
    @if ($activeRun)
        @php
            $xgb = $activeRun->xgboost_metrics_json ?? [];
            $lr = $activeRun->logistic_regression_metrics_json ?? [];
        @endphp
        <div class="mb-6 grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Active Model Evaluation (Objective 8.3)</h2>
                        <p class="text-xs text-slate-500">Version: <code class="font-semibold">{{ $activeRun->model_version }}</code> &middot; Train/Test: {{ $activeRun->training_samples }}/{{ $activeRun->test_samples }} &middot; SMOTE: {{ $activeRun->smote_applied ? 'Yes' : 'No' }}</p>
                    </div>
                    <x-status-badge :status="$activeRun->dataset_source" />
                </div>

                @if ($activeRun->dataset_source === 'synthetic_dev')
                    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900">
                        Development-only synthetic dataset — upload real SADACO CSV records above before recording Capstone evaluation findings.
                    </div>
                @endif

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-2">Metric (Held-Out Test Set)</th>
                                <th class="px-3 py-2 text-emerald-800">XGBoost (Tuned)</th>
                                <th class="px-3 py-2 text-slate-600">Logistic Regression</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-mono text-xs">
                            @foreach (['accuracy' => 'Accuracy', 'precision' => 'Precision', 'recall' => 'Recall', 'f1' => 'F1-Score', 'roc_auc' => 'ROC-AUC'] as $key => $label)
                                <tr>
                                    <td class="px-3 py-2.5 font-sans font-semibold text-slate-800">{{ $label }}</td>
                                    <td class="px-3 py-2.5 font-bold text-emerald-700">{{ isset($xgb[$key]) ? number_format((float) $xgb[$key], 4) : '-' }}</td>
                                    <td class="px-3 py-2.5 text-slate-600">{{ isset($lr[$key]) ? number_format((float) $lr[$key], 4) : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-base font-bold text-slate-900">Global SHAP Feature Importance Ranking</h2>
                <p class="mt-1 text-xs text-slate-500">Mean absolute SHAP contribution across the held-out test set.</p>
                <div class="mt-4">
                    <x-shap-global-chart :factors="$activeRun->global_shap_json ?? []" />
                </div>
            </div>
        </div>
    @endif

    {{-- Objective 8.4 SHAP Explanation Clarity & Usefulness Summary --}}
    <div class="enigma-box mb-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-medium text-slate-800">SHAP Explanation Feedback Summary (Objective 8.4)</h2>
                <p class="text-xs text-slate-500">Collected clarity and decision-support usefulness ratings from SADACO Admin &amp; Super Admin reviewers.</p>
            </div>
            <div class="flex flex-wrap gap-3 text-xs">
                <span class="rounded-md bg-teal-600/10 px-2.5 py-1 font-medium text-teal-800">Responses: {{ $shapFeedbackStats['count'] }}</span>
                <span class="rounded-md bg-slate-100 px-2.5 py-1 font-medium text-slate-800">Avg Clarity: {{ number_format($shapFeedbackStats['avg_clarity'], 2) }} / 5</span>
                <span class="rounded-md bg-slate-100 px-2.5 py-1 font-medium text-slate-800">Avg Usefulness: {{ number_format($shapFeedbackStats['avg_usefulness'], 2) }} / 5</span>
            </div>
        </div>
        @if ($shapFeedbackStats['recent']->isNotEmpty())
            <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3 text-xs">
                @foreach ($shapFeedbackStats['recent'] as $fb)
                    <div class="rounded-md border border-slate-200 bg-slate-50/50 p-3">
                        <p class="font-medium text-slate-800">{{ $fb->user?->name }} &middot; <span class="font-mono text-[11px] text-slate-500">{{ $fb->assessment?->loanApplication?->application_no }}</span></p>
                        <p class="mt-0.5 text-teal-800">Clarity: {{ $fb->clarity_rating }}/5 &middot; Usefulness: {{ $fb->usefulness_rating }}/5</p>
                        @if ($fb->comments)
                            <p class="mt-1 text-slate-600">"{{ $fb->comments }}"</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="mt-3 text-xs text-slate-500">No SHAP feedback ratings submitted yet. Admin and Super Admin reviewers can rate any per-borrower SHAP chart on the Loan Processing page.</p>
        @endif
    </div>

    {{-- Recent Per-Borrower Risk Assessments & SHAP Drilldown --}}
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Recent Borrower Risk Predictions &amp; SHAP Explanations</h2>
            <div class="mt-4 space-y-4">
                @forelse ($assessments as $item)
                    <div class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3">
                            <div>
                                <p class="text-sm font-bold text-slate-900">
                                    {{ $item->loanApplication?->user?->name }}
                                    <span class="font-mono text-xs text-slate-500">({{ $item->loanApplication?->application_no }})</span>
                                </p>
                                <p class="text-xs text-slate-600">
                                    {{ $item->loanApplication?->loanProduct?->name }} &middot;
                                    Default Prob: <strong>{{ number_format(((float) $item->default_probability) * 100, 2) }}%</strong> &middot;
                                    Recommended Limit: <strong class="text-emerald-700">PHP {{ number_format((float) $item->recommended_loan_limit, 2) }}</strong>
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-status-badge :status="$item->risk_level" />
                                <span class="text-xs text-slate-400">{{ $item->assessed_at?->format('M d, Y H:i') }}</span>
                            </div>
                        </div>
                        <x-shap-local-chart :factors="$item->shap_values_json ?? []" :base-value="$item->shap_base_value" :limit="6" />
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">No borrower risk assessments logged yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Model Training History Table --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Model Training History</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Version</th>
                            <th class="px-4 py-2.5">Source</th>
                            <th class="px-4 py-2.5">Train / Test</th>
                            <th class="px-4 py-2.5">XGBoost ROC-AUC / F1</th>
                            <th class="px-4 py-2.5">LR ROC-AUC / F1</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Trained</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($modelRuns as $run)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-semibold">{{ $run->model_version }}</td>
                                <td class="px-4 py-3"><x-status-badge :status="$run->dataset_source" /></td>
                                <td class="px-4 py-3 text-xs">{{ $run->training_samples }} / {{ $run->test_samples }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-emerald-700">
                                    {{ $run->xgboost_metrics_json['roc_auc'] ?? '-' }} / {{ $run->xgboost_metrics_json['f1'] ?? '-' }}
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">
                                    {{ $run->logistic_regression_metrics_json['roc_auc'] ?? '-' }} / {{ $run->logistic_regression_metrics_json['f1'] ?? '-' }}
                                </td>
                                <td class="px-4 py-3"><x-status-badge :status="$run->is_active ? 'active' : 'completed'" /></td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ $run->trained_at?->format('M d, Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No model training runs recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.portal>
