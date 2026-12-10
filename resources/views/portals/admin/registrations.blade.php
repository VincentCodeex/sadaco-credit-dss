<x-layouts.portal title="Account Approvals" subtitle="Review and activate newly registered Member and Non-Member accounts">
    <div class="mb-5 flex flex-wrap gap-2">
        @foreach (['pending' => 'Pending Review', 'active' => 'Approved / Active', 'rejected' => 'Rejected', 'all' => 'All Accounts'] as $key => $label)
            <a href="{{ route('admin.registrations', ['status' => $key]) }}"
               class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $selectedStatus === $key ? 'bg-[#064e3b] text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Applicant</th>
                        <th class="px-5 py-3.5">Account Type</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Submitted</th>
                        <th class="px-5 py-3.5">Staff Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($registrations as $account)
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $account->name }}</p>
                                <p class="text-xs text-slate-500">{{ $account->email }} &middot; {{ $account->phone ?? 'No phone' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $account->isMember() ? 'bg-emerald-100 text-[#064e3b]' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $account->role->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5"><x-status-badge :status="$account->account_status" /></td>
                            <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap">{{ $account->created_at?->format('M d, Y h:i A') }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap items-end gap-2">
                                    @if ($account->account_status !== \App\Enums\AccountStatus::Active)
                                        <form method="POST" action="{{ route('admin.registrations.approve', $account) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-[#064e3b] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#065f46]">
                                                Approve &amp; Activate
                                            </button>
                                        </form>
                                    @endif
                                    @if ($account->account_status !== \App\Enums\AccountStatus::Rejected)
                                        <form method="POST" action="{{ route('admin.registrations.reject', $account) }}" class="flex flex-wrap items-end gap-1.5">
                                            @csrf
                                            <label class="block">
                                                <span class="sr-only">Rejection Reason</span>
                                                <input type="text" name="rejection_reason" required placeholder="Reason if rejecting..."
                                                       class="w-44 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                            </label>
                                            <button type="submit" class="rounded-lg bg-rose-700 px-3 py-2 text-xs font-semibold text-white hover:bg-rose-800">
                                                Reject
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No registrations found for this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($registrations->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $registrations->links() }}</div>
        @endif
    </div>
</x-layouts.portal>
