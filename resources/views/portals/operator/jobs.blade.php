<x-layouts.portal title="Assigned Jobs & Outputs" subtitle="Update your field job status and record actual work completed">
    <div class="space-y-4">
        @forelse ($jobs as $job)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3.5">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">{{ $job->facility?->name }}</h2>
                            <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-600">{{ $job->booking?->booking_no }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600">
                            <strong>Farmer / Client:</strong> {{ $job->booking?->user?->name }} &middot;
                            <strong>Scheduled Date:</strong> {{ $job->booking?->scheduled_date?->format('M d, Y') }} &middot;
                            <strong>Farm Location:</strong> {{ $job->booking?->operating_location }}
                        </p>
                    </div>
                    <x-status-badge :status="$job->status" />
                </div>

                <div class="mt-4 grid gap-4 lg:grid-cols-2 text-xs">
                    <form method="POST" action="{{ route('operator.jobs.status', $job) }}" class="rounded-xl border border-slate-200/80 bg-white/75 p-4">
                        @csrf
                        @method('PATCH')
                        <p class="font-bold uppercase tracking-wider text-[#064e3b]">Step 1: Update Job Status</p>
                        <div class="mt-2.5 flex flex-wrap items-end gap-2.5">
                            <label class="min-w-[160px] flex-1">
                                <span class="mb-1 block font-semibold text-slate-700">Current Job Status</span>
                                <select name="status" class="enigma-input py-2 text-xs">
                                    @foreach (\App\Enums\JobOrderStatus::cases() as $st)
                                        <option value="{{ $st->value }}" @selected($job->status === $st)>{{ ucwords(str_replace('_', ' ', $st->value)) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <button type="submit" class="enigma-btn-primary py-2 text-xs">Save Status</button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('operator.jobs.outputs', $job) }}" class="rounded-xl border border-slate-200/80 bg-white/75 p-4">
                        @csrf
                        <p class="font-bold uppercase tracking-wider text-[#064e3b]">Step 2: Record Field Work Output</p>
                        <div class="mt-2.5 flex flex-wrap items-end gap-2.5">
                            <label class="min-w-[150px] flex-1">
                                <span class="mb-1 block font-semibold text-slate-700">Output Measurement</span>
                                <select name="output_metric" class="enigma-input py-2 text-xs">
                                    <option value="hectares_tilled" @selected($job->facility?->output_metric === 'hectares_tilled')>Hectares Tilled</option>
                                    <option value="sacks_threshed" @selected($job->facility?->output_metric === 'sacks_threshed')>Sacks Threshed</option>
                                    <option value="sacks_sun_dried" @selected($job->facility?->output_metric === 'sacks_sun_dried')>Sacks Sun-Dried</option>
                                    <option value="kg_rice_milled" @selected($job->facility?->output_metric === 'kg_rice_milled')>Kilograms Rice Milled</option>
                                    <option value="trips_completed" @selected($job->facility?->output_metric === 'trips_completed')>Trips Completed</option>
                                </select>
                            </label>
                            <label class="w-28">
                                <span class="mb-1 block font-semibold text-slate-700">Quantity</span>
                                <input type="number" step="0.01" min="0.01" name="quantity" required placeholder="e.g., 2.5" class="enigma-input py-2 text-xs">
                            </label>
                            <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-2 font-semibold text-white hover:bg-slate-800">Record Output</button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">No active job orders assigned yet.</div>
        @endforelse
    </div>
</x-layouts.portal>
