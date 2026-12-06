<x-layouts.guest title="Account Registration Status">
    <div class="mx-auto max-w-xl px-4 py-12 sm:px-6">
        <div class="enigma-box p-7">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                <div>
                    <h1 class="text-lg font-medium text-slate-800">Account Registration Status</h1>
                    <p class="mt-0.5 text-xs text-slate-500">Track your SADACO account activation progress.</p>
                </div>
                <x-status-badge :status="$user->account_status" />
            </div>

            @if (session('status'))
                <div class="mt-4 rounded-md border border-teal-200 bg-teal-50 px-4 py-3 text-xs text-teal-900">
                    {{ session('status') }}
                </div>
            @endif

            <dl class="mt-4 divide-y divide-slate-100 text-sm">
                <div class="flex justify-between py-2.5">
                    <dt class="text-slate-500">Account Holder</dt>
                    <dd class="font-medium text-slate-800">{{ $user->name }}</dd>
                </div>
                <div class="flex justify-between py-2.5">
                    <dt class="text-slate-500">Email</dt>
                    <dd class="text-slate-700">{{ $user->email }}</dd>
                </div>
                <div class="flex justify-between py-2.5">
                    <dt class="text-slate-500">Phone</dt>
                    <dd class="text-slate-700">{{ $user->phone ?? 'Not provided' }}</dd>
                </div>
                <div class="flex justify-between py-2.5">
                    <dt class="text-slate-500">Assigned Role</dt>
                    <dd class="text-slate-700">{{ $user->role->label() }}</dd>
                </div>
                <div class="flex justify-between py-2.5">
                    <dt class="text-slate-500">Registered On</dt>
                    <dd class="text-slate-700">{{ $user->created_at?->format('M d, Y h:i A') }}</dd>
                </div>
            </dl>

            @if ($user->account_status === \App\Enums\AccountStatus::Pending)
                <div class="mt-5 rounded-md border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                    Your account is currently <strong>Pending Admin Approval</strong>. Once SADACO staff verifies and activates your registration, you will be able to access your portal immediately.
                </div>
            @elseif ($user->account_status === \App\Enums\AccountStatus::Rejected)
                <div class="mt-5 rounded-md border border-red-200 bg-red-50 p-4 text-xs text-red-900">
                    <p class="font-medium">Registration Rejected</p>
                    <p class="mt-1">{{ $user->rejection_reason ?: 'Please contact the SADACO office for details regarding your registration.' }}</p>
                </div>
            @elseif ($user->account_status === \App\Enums\AccountStatus::Suspended)
                <div class="mt-5 rounded-md border border-red-200 bg-red-50 p-4 text-xs text-red-900">
                    Your account is currently suspended. Please contact the SADACO Super Admin or office.
                </div>
            @elseif ($portalUrl)
                <div class="mt-5">
                    <a href="{{ $portalUrl }}" class="enigma-btn-primary w-full py-2.5">
                        Enter {{ $user->role->label() }} Portal
                    </a>
                </div>
            @endif

            <div class="mt-5 border-t border-slate-100 pt-4 text-right">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-xs font-medium text-slate-600 hover:text-slate-900">
                        Sign Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.guest>
