<x-layouts.portal title="Financial & System Audit Trails" subtitle="Immutable log of authentication, approvals, lending, configuration, and ML events">
    <form method="GET" action="{{ route('super-admin.audit') }}" class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <input type="text" name="action" value="{{ $actionFilter }}" placeholder="Filter by action (e.g. auth.login, loan.approved)..."
               class="min-w-60 flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-emerald-600 focus:outline-none">
        <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Filter</button>
        <a href="{{ route('super-admin.audit') }}" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Timestamp</th>
                        <th class="px-5 py-3">Action</th>
                        <th class="px-5 py-3">Actor</th>
                        <th class="px-5 py-3">Target</th>
                        <th class="px-5 py-3">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $log->created_at?->format('M d, Y H:i:s') }}</td>
                            <td class="px-5 py-3 font-mono text-xs font-semibold text-slate-900">{{ $log->action }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : '-' }}</td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No audit records match your filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $logs->links() }}</div>
        @endif
    </div>
</x-layouts.portal>
