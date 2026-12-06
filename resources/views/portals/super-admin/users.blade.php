<x-layouts.portal title="User Accounts & Roles" subtitle="Create, search, and manage system-wide user accounts, roles, privileges, and statuses">
    {{-- Create Account Form --}}
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <h2 class="text-sm font-bold text-slate-900">Create New Account (Admin, Operator, Super Admin, Member, Non-Member)</h2>
        <form method="POST" action="{{ route('super-admin.users.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            @csrf
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Full Name"
                   class="rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none">
            <input type="email" name="email" value="{{ old('email') }}" required placeholder="Email Address"
                   class="rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none">
            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="Mobile (09...)"
                   class="rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none">
            <select name="role" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                @endforeach
            </select>
            <select name="account_status" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none">
                @foreach (\App\Enums\AccountStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected($status === \App\Enums\AccountStatus::Active)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <input type="password" name="password" required placeholder="Password (8+ chars)"
                       class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none">
                <button type="submit" class="shrink-0 rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                    Create
                </button>
            </div>
        </form>
    </div>

    {{-- Search & Filter --}}
    <form method="GET" action="{{ route('super-admin.users') }}" class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search by name or email..."
               class="min-w-56 flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-emerald-600 focus:outline-none">
        <select name="role" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-emerald-600 focus:outline-none">
            <option value="">All Roles</option>
            @foreach ($roles as $role)
                <option value="{{ $role->value }}" @selected($selectedRole === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Filter</button>
        <a href="{{ route('super-admin.users') }}" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">User</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Update Role, Status &amp; Password</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $account)
                        <tr>
                            <td class="px-5 py-3">
                                <p class="font-semibold text-slate-900">{{ $account->name }}</p>
                                <p class="text-xs text-slate-500">{{ $account->email }} &middot; {{ $account->phone ?? 'No phone' }}</p>
                            </td>
                            <td class="px-5 py-3"><x-status-badge :status="$account->account_status" /></td>
                            <td class="px-5 py-3">
                                <form method="POST" action="{{ route('super-admin.users.update', $account) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->value }}" @selected($account->role === $role)>{{ $role->label() }}</option>
                                        @endforeach
                                    </select>
                                    <select name="account_status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                        @foreach (\App\Enums\AccountStatus::cases() as $status)
                                            <option value="{{ $status->value }}" @selected($account->account_status === $status)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                    <input type="password" name="new_password" placeholder="Optional new password"
                                           class="w-40 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">
                                        Save
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-8 text-center text-slate-500">No matching users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $users->links() }}</div>
        @endif
    </div>
</x-layouts.portal>
