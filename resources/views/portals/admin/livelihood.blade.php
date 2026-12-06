<x-layouts.portal title="Livelihood Reward Review" subtitle="Run eligibility evaluation and record SADACO's final decision on identified Members">
    <form method="POST" action="{{ route('admin.livelihood.run') }}" class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        @csrf
        <input type="text" name="period_label" value="{{ now()->year.'-Q'.now()->quarter }}" required placeholder="Period label (e.g. 2026-Q4)"
               class="w-56 rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        <button type="submit" class="rounded-xl bg-amber-500 px-4 py-2 text-sm font-bold text-emerald-950 hover:bg-amber-400">
            Identify Eligible Members
        </button>
        <span class="text-xs text-slate-500">Algorithm identifies candidates only; final approval stays with SADACO personnel.</span>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Period &amp; Member</th>
                        <th class="px-5 py-3">Algorithm Score</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Admin Final Review</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($candidates as $candidate)
                        <tr>
                            <td class="px-5 py-3">
                                <p class="font-semibold text-slate-900">{{ $candidate->user?->name }}</p>
                                <p class="text-xs text-slate-500">{{ $candidate->run?->period_label }} &middot; {{ $candidate->user?->memberProfile?->member_code }}</p>
                            </td>
                            <td class="px-5 py-3 text-xs">
                                <span class="font-mono font-bold">{{ number_format((float) $candidate->score, 1) }}%</span>
                                <x-status-badge :status="$candidate->is_eligible ? 'approved' : 'rejected'" />
                            </td>
                            <td class="px-5 py-3"><x-status-badge :status="$candidate->review_status" /></td>
                            <td class="px-5 py-3">
                                <form method="POST" action="{{ route('admin.livelihood.candidates.review', $candidate) }}" class="flex flex-wrap items-center gap-2 text-xs">
                                    @csrf
                                    @method('PATCH')
                                    <select name="review_status" class="rounded-lg border border-slate-300 px-2 py-1.5">
                                        @foreach (\App\Enums\LivelihoodReviewStatus::cases() as $st)
                                            <option value="{{ $st->value }}" @selected($candidate->review_status === $st)>{{ ucwords(str_replace('_', ' ', $st->value)) }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="review_remarks" value="{{ $candidate->review_remarks }}" placeholder="Remarks..." class="w-40 rounded-lg border border-slate-300 px-2 py-1.5">
                                    <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 font-semibold text-white">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">No livelihood reward candidates evaluated yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.portal>
