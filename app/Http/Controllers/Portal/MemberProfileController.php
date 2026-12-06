<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MemberProfileController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        /** @var User $member */
        $member = $request->user();

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:100'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'land_tenure' => ['nullable', 'string', 'max:60'],
            'farm_size_ha' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'monthly_income' => ['nullable', 'numeric', 'min:0'],
            'other_income' => ['nullable', 'numeric', 'min:0'],
            'household_size' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $member->update(['phone' => trim($validated['phone'])]);

        MemberProfile::query()->updateOrCreate(
            ['user_id' => $member->id],
            [
                'member_code' => $member->memberProfile?->member_code ?? ('SADACO-'.now()->year.'-'.str_pad((string) $member->id, 4, '0', STR_PAD_LEFT)),
                'address' => $validated['address'] ?? $member->memberProfile?->address,
                'barangay' => $validated['barangay'] ?? $member->memberProfile?->barangay,
                'occupation' => $validated['occupation'] ?? $member->memberProfile?->occupation,
                'land_tenure' => $validated['land_tenure'] ?? $member->memberProfile?->land_tenure,
                'farm_size_ha' => $validated['farm_size_ha'] ?? ($member->memberProfile?->farm_size_ha ?? 0),
                'monthly_income' => $validated['monthly_income'] ?? ($member->memberProfile?->monthly_income ?? 0),
                'other_income' => $validated['other_income'] ?? ($member->memberProfile?->other_income ?? 0),
                'household_size' => $validated['household_size'] ?? ($member->memberProfile?->household_size ?? 1),
            ]
        );

        return back()->with('status', 'Profile updated successfully.');
    }

    public function markNotificationsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
