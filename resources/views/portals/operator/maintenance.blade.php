<x-layouts.portal title="Maintenance Reports" subtitle="Report any mechanical problem or repair need so Admin can schedule maintenance">
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
        <h2 class="text-base font-bold text-slate-900">Report a Machinery or Facility Problem</h2>
        <p class="mt-0.5 text-xs text-slate-500">Select the equipment, choose how urgent the repair is, and explain the issue clearly.</p>

        <form method="POST" action="{{ route('operator.maintenance.store') }}" class="mt-4 grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-4 text-xs">
            @csrf
            <label class="block">
                <span class="mb-1 block font-semibold text-slate-700">Select Machinery / Facility</span>
                <select name="facility_id" required class="enigma-input py-2 text-xs">
                    @foreach ($facilities as $facility)
                        <option value="{{ $facility->id }}">{{ $facility->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="block">
                <span class="mb-1 block font-semibold text-slate-700">Urgency / Severity</span>
                <select name="severity" required class="enigma-input py-2 text-xs">
                    <option value="low">Low — Minor check needed</option>
                    <option value="medium" selected>Medium — Needs repair soon</option>
                    <option value="high">High — Affecting operation</option>
                    <option value="critical">Critical — Machine cannot run</option>
                </select>
            </label>

            <label class="block sm:col-span-2">
                <span class="mb-1 block font-semibold text-slate-700">Describe the Problem</span>
                <input type="text" name="description" required placeholder="e.g., Tiller belt is worn out and slipping during field work" class="enigma-input py-2 text-xs">
            </label>

            <div class="sm:col-span-2 lg:col-span-4">
                <button type="submit" class="rounded-lg bg-rose-700 px-5 py-2.5 text-xs font-bold text-white hover:bg-rose-800">
                    Submit Maintenance Report
                </button>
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
                            <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $report->reported_at?->format('M d, Y h:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No maintenance reports submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.portal>
