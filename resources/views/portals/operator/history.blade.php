<x-layouts.portal title="Completed Job History" subtitle="Past assignments and recorded field work outputs (hectares tilled, sacks threshed/sun-dried, kg milled)">
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Machinery</th>
                        <th class="px-5 py-3">Client &amp; Location</th>
                        <th class="px-5 py-3">Recorded Outputs</th>
                        <th class="px-5 py-3">Completed At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($completedJobs as $job)
                        <tr>
                            <td class="px-5 py-3 font-semibold">{{ $job->facility?->name }}</td>
                            <td class="px-5 py-3 text-xs">{{ $job->booking?->user?->name }} &middot; {{ $job->booking?->operating_location }}</td>
                            <td class="px-5 py-3 text-xs">
                                @forelse ($job->workOutputs as $output)
                                    <span class="mr-2 inline-block rounded-md bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-800">
                                        {{ number_format((float) $output->quantity, 2) }} {{ str_replace('_', ' ', $output->output_metric) }}
                                    </span>
                                @empty
                                    <span class="text-slate-400">None recorded</span>
                                @endforelse
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $job->completed_at?->format('M d, Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">No completed job orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.portal>
