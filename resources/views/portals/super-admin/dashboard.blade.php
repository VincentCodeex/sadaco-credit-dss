<x-layouts.portal title="Super Admin Dashboard">
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        <x-stat-card label="Total Accounts" :value="$stats['total_users']" accent="emerald" icon="users" />
        <x-stat-card label="Active Members" :value="$stats['active_members']" accent="emerald" icon="user-check" />
        <x-stat-card label="Pending Approvals" :value="$stats['pending_accounts']" accent="amber" icon="clipboard" />
        <x-stat-card label="Loan Products" :value="$stats['loan_products']" accent="sky" icon="banknotes" />
        <x-stat-card label="Facilities" :value="$stats['facilities']" accent="slate" icon="tractor" />
        <x-stat-card label="Risk Assessments" :value="$stats['assessments']" accent="emerald" icon="cpu" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-1">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Active ML Model Status</h2>
                <a href="{{ route('super-admin.dss') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Open DSS</a>
            </div>
            @if ($activeModel)
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Version</dt><dd class="font-semibold">{{ $activeModel->model_version }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Dataset</dt><dd><x-status-badge :status="$activeModel->dataset_source" /></dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Trained At</dt><dd>{{ $activeModel->trained_at?->format('M d, Y H:i') }}</dd></div>
                </dl>
            @else
                <div class="mt-4 rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4 text-xs text-slate-600">
                    No trained model run logged yet. Open <strong>Lending DSS &amp; SHAP</strong> to train from CSV or database records.
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Recent Audit Trail</h2>
                <a href="{{ route('super-admin.audit') }}" class="text-xs font-semibold text-emerald-700 hover:underline">View All Logs</a>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase text-slate-500">
                            <th class="py-2 pr-4">Action</th>
                            <th class="py-2 pr-4">Actor</th>
                            <th class="py-2 pr-4">IP Address</th>
                            <th class="py-2">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentAudits as $log)
                            <tr>
                                <td class="py-2.5 pr-4 font-mono text-xs text-slate-800">{{ $log->action }}</td>
                                <td class="py-2.5 pr-4 text-slate-700">{{ $log->user?->name ?? 'System' }}</td>
                                <td class="py-2.5 pr-4 text-xs text-slate-500">{{ $log->ip_address ?? '-' }}</td>
                                <td class="py-2.5 text-xs text-slate-500">{{ $log->created_at?->format('M d, Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-500">No audit entries recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.portal>
