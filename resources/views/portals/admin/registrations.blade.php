<x-layouts.portal title="Non-Member Account Registrations" subtitle="Approve and activate Non-Member accounts or reject with a reason">
    <div class="mb-5 flex flex-wrap gap-2">
        @foreach (['pending' => 'Pending', 'active' => 'Approved / Active', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
            <a href="{{ route('admin.registrations', ['status' => $key]) }}"
               class="rounded-xl px-4 py-2 text-sm font-semibold {{ $selectedStatus === $key ? 'bg-emerald-700 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Applicant</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Submitted</th>
                        <th class="px-5 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($registrations as $account)
                        <tr>
                            <td class="px-5 py-3">
                                <p class="font-semibold text-slate-900">{{ $account->name }}</p>
                                <p class="text-xs text-slate-500">{{ $account->email }} &middot; {{ $account->phone ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3"><x-status-badge :status="$account->account_status" /></td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $account->created_at?->format('M d, Y H:i') }}</td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($account->account_status !== \App\Enums\AccountStatus::Active)
                                        <form method="POST" action="{{ route('admin.registrations.approve', $account) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">
                                                Approve &amp; Activate
                                            </button>
                                        </form>
                                    @endif
                                    @if ($account->account_status !== \App\Enums\AccountStatus::Rejected)
                                        <form method="POST" action="{{ route('admin.registrations.reject', $account) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            <input type="text" name="rejection_reason" required placeholder="Rejection reason..."
                                                   class="w-40 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                            <button type="submit" class="rounded-lg bg-rose-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-800">
                                                Reject
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">No Non-Member registrations in this status.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($registrations->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $registrations->links() }}</div>
        @endif
    </div>
</x-layouts.portal>
