<x-layouts.portal title="Membership, PMES & Share Pledges" subtitle="Track membership verification, PMES attendance, annual share pledges, and Share Certificates">
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Membership Record</h2>
            @if ($profile)
                <dl class="mt-4 divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between py-2.5"><dt class="text-slate-500">Member Code</dt><dd class="font-mono font-semibold">{{ $profile->member_code }}</dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-slate-500">Joined At</dt><dd>{{ $profile->joined_at?->format('M d, Y') ?? '-' }}</dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-slate-500">Land Tenure</dt><dd>{{ ucfirst((string) ($profile->land_tenure ?? 'Not set')) }}</dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-slate-500">Farm Size</dt><dd>{{ number_format((float) $profile->farm_size_ha, 2) }} ha</dd></div>
                </dl>
            @else
                <p class="mt-4 text-sm text-slate-500">Member profile details will appear once initialized by Admin.</p>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Annual Share Pledges &amp; Certificates</h2>
            <div class="mt-4 space-y-3">
                @forelse ($pledges as $pledge)
                    <div class="rounded-xl border border-slate-200 p-4 text-sm">
                        <div class="flex items-center justify-between">
                            <p class="font-semibold">Year {{ $pledge->pledge_year }}</p>
                            <x-status-badge :status="$pledge->status" />
                        </div>
                        <p class="mt-1 text-xs text-slate-600">Paid PHP {{ number_format((float) $pledge->paid_amount, 2) }} of PHP {{ number_format((float) $pledge->pledged_amount, 2) }}</p>
                        @if ($pledge->shareCertificate)
                            <p class="mt-1 text-xs font-semibold text-emerald-700">Share Certificate: {{ $pledge->shareCertificate->certificate_number }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No annual share pledges recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.portal>
