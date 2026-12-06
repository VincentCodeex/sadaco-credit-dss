<x-layouts.portal title="Machinery Maintenance Reports" subtitle="Report machinery or facility maintenance needs from the field">
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-bold text-slate-900">Report Maintenance Need</h2>
        <form method="POST" action="{{ route('operator.maintenance.store') }}" class="mt-4 grid gap-3 sm:grid-cols-4 text-xs">
            @csrf
            <select name="facility_id" required class="rounded-xl border border-slate-300 px-3 py-2">
                @foreach ($facilities as $facility)
                    <option value="{{ $facility->id }}">{{ $facility->name }}</option>
                @endforeach
            </select>
            <select name="severity" required class="rounded-xl border border-slate-300 px-3 py-2">
                <option value="low">Low</option>
                <option value="medium" selected>Medium</option>
                <option value="high">High</option>
                <option value="critical">Critical</option>
            </select>
            <input type="text" name="description" required placeholder="Describe mechanical / facility issue..." class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-2">
            <div class="sm:col-span-4">
                <button type="submit" class="rounded-xl bg-rose-700 px-4 py-2 font-bold text-white hover:bg-rose-800">Submit Maintenance Report</button>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Facility</th>
                        <th class="px-5 py-3">Severity</th>
                        <th class="px-5 py-3">Description</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Reported At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($reports as $report)
                        <tr>
                            <td class="px-5 py-3 font-semibold">{{ $report->facility?->name }}</td>
                            <td class="px-5 py-3"><x-status-badge :status="$report->severity" /></td>
                            <td class="px-5 py-3 text-xs text-slate-700">{{ $report->description }}</td>
                            <td class="px-5 py-3"><x-status-badge :status="$report->status" /></td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $report->reported_at?->format('M d, Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No maintenance reports submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.portal>
