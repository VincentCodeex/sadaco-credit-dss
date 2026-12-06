<x-layouts.portal title="Assigned Jobs & Work Outputs" subtitle="Update job status (Scheduled, In Progress, Completed) and record completed field work outputs">
    <div class="space-y-4">
        @forelse ($jobs as $job)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <p class="font-bold text-slate-900">{{ $job->facility?->name }} <span class="font-mono text-xs text-slate-500">({{ $job->booking?->booking_no }})</span></p>
                        <p class="text-xs text-slate-600">Client: <strong>{{ $job->booking?->user?->name }}</strong> &middot; Date: {{ $job->booking?->scheduled_date?->format('M d, Y') }} &middot; Location: <strong>{{ $job->booking?->operating_location }}</strong></p>
                    </div>
                    <x-status-badge :status="$job->status" />
                </div>

                <div class="mt-4 grid gap-3 lg:grid-cols-2 text-xs">
                    <form method="POST" action="{{ route('operator.jobs.status', $job) }}" class="flex items-center gap-2 rounded-xl bg-slate-50 p-3">
                        @csrf
                        @method('PATCH')
                        <span class="font-semibold text-slate-700">Job Status:</span>
                        <select name="status" class="flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                            @foreach (\App\Enums\JobOrderStatus::cases() as $st)
                                <option value="{{ $st->value }}" @selected($job->status === $st)>{{ ucwords(str_replace('_', ' ', $st->value)) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 font-semibold text-white">Update</button>
                    </form>

                    <form method="POST" action="{{ route('operator.jobs.outputs', $job) }}" class="flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 p-3">
                        @csrf
                        <select name="output_metric" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5">
                            <option value="hectares_tilled" @selected($job->facility?->output_metric === 'hectares_tilled')>Hectares Tilled</option>
                            <option value="sacks_threshed" @selected($job->facility?->output_metric === 'sacks_threshed')>Sacks Threshed</option>
                            <option value="sacks_sun_dried" @selected($job->facility?->output_metric === 'sacks_sun_dried')>Sacks Sun-Dried</option>
                            <option value="kg_rice_milled" @selected($job->facility?->output_metric === 'kg_rice_milled')>Kilograms Rice Milled</option>
                            <option value="trips_completed" @selected($job->facility?->output_metric === 'trips_completed')>Trips Completed</option>
                        </select>
                        <input type="number" step="0.01" min="0.01" name="quantity" required placeholder="Output Qty" class="w-24 rounded-lg border border-slate-300 bg-white px-2 py-1.5">
                        <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 font-semibold text-white">Record Output</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">No active job orders assigned.</div>
        @endforelse
    </div>
</x-layouts.portal>
