<x-layouts.portal title="Machine Operator Dashboard" subtitle="Assigned Pre- & Post-Harvest machinery, job schedules, operating locations, and work outputs">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Scheduled Jobs" :value="$stats['scheduled']" accent="amber" />
        <x-stat-card label="In Progress" :value="$stats['in_progress']" accent="sky" />
        <x-stat-card label="Completed Jobs" :value="$stats['completed']" accent="emerald" />
        <x-stat-card label="Open Maintenance Reports" :value="$stats['open_maintenance']" accent="rose" />
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-slate-900">Active &amp; Scheduled Assignments</h2>
            <a href="{{ route('operator.jobs') }}" class="text-xs font-semibold text-emerald-700 hover:underline">View All Jobs</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Machinery</th>
                        <th class="px-5 py-3">Schedule</th>
                        <th class="px-5 py-3">Operating Location</th>
                        <th class="px-5 py-3">Client Name</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($activeJobs as $job)
                        <tr>
                            <td class="px-5 py-3 font-semibold text-slate-900">{{ $job->facility?->name }}</td>
                            <td class="px-5 py-3 text-xs">{{ $job->booking?->scheduled_date?->format('M d, Y') }}</td>
                            <td class="px-5 py-3 text-xs">{{ $job->booking?->operating_location }}</td>
                            <td class="px-5 py-3">{{ $job->booking?->user?->name }}</td>
                            <td class="px-5 py-3"><x-status-badge :status="$job->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No active job assignments right now.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.portal>
