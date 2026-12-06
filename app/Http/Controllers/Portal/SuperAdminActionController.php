<?php

namespace App\Http\Controllers\Portal;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\LivelihoodRewardCriteria;
use App\Models\LoanProduct;
use App\Models\MemberProfile;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LivelihoodRewardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SuperAdminActionController extends Controller
{
    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'account_status' => ['required', Rule::enum(AccountStatus::class)],
            'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $user = User::query()->create([
            'name' => trim($validated['name']),
            'email' => Str::lower(trim($validated['email'])),
            'phone' => $validated['phone'] ? trim($validated['phone']) : null,
            'role' => $validated['role'],
            'account_status' => $validated['account_status'],
            'password' => Hash::make($validated['password']),
            'approved_by' => $validated['account_status'] === AccountStatus::Active->value ? $actor->id : null,
            'approved_at' => $validated['account_status'] === AccountStatus::Active->value ? now() : null,
        ]);

        if ($user->role === UserRole::Member) {
            MemberProfile::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'member_code' => 'SADACO-'.now()->year.'-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
                    'joined_at' => now(),
                ]
            );
        }

        AuditLogger::record('super_admin.user.created', $actor, $user, null, [
            'email' => $user->email,
            'role' => $user->role->value,
            'account_status' => $user->account_status->value,
        ], $request);

        return back()->with('status', "Account for {$user->name} created successfully.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
            'account_status' => ['required', Rule::enum(AccountStatus::class)],
            'new_password' => ['nullable', Password::min(8)->letters()->numbers()],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        if ($user->id === $actor->id && $validated['account_status'] !== AccountStatus::Active->value) {
            return back()->with('error', 'You cannot deactivate your own Super Admin account.');
        }

        $old = [
            'role' => $user->role->value,
            'account_status' => $user->account_status->value,
        ];

        $updates = [
            'role' => $validated['role'],
            'account_status' => $validated['account_status'],
        ];

        if (! empty($validated['new_password'])) {
            $updates['password'] = Hash::make($validated['new_password']);
        }

        if ($validated['account_status'] === AccountStatus::Active->value && $user->approved_at === null) {
            $updates['approved_by'] = $actor->id;
            $updates['approved_at'] = now();
        }

        $user->update($updates);

        if ($user->fresh()->role === UserRole::Member) {
            MemberProfile::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'member_code' => 'SADACO-'.now()->year.'-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
                    'joined_at' => now(),
                ]
            );
        }

        AuditLogger::record('super_admin.user.updated', $actor, $user, $old, [
            'role' => $validated['role'],
            'account_status' => $validated['account_status'],
            'password_reset' => ! empty($validated['new_password']),
        ], $request);

        return back()->with('status', "Updated account privileges for {$user->name}.");
    }

    public function updateSetting(Request $request, SystemSetting $setting): RedirectResponse
    {
        $validated = $request->validate([
            'raw_value' => ['required', 'string'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $old = $setting->value_json;

        $trimmed = trim($validated['raw_value']);
        $decoded = json_decode($trimmed, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            $newValue = ['value' => $decoded];
        } elseif (is_numeric($trimmed)) {
            $newValue = ['value' => (float) $trimmed];
        } else {
            $newValue = ['value' => $trimmed];
        }

        $setting->update([
            'value_json' => $newValue,
            'updated_by' => $actor->id,
        ]);

        AuditLogger::record('super_admin.setting.updated', $actor, $setting, $old, $newValue, $request);

        return back()->with('status', "Updated setting: {$setting->label}.");
    }

    public function updateLoanProduct(Request $request, LoanProduct $loanProduct): RedirectResponse
    {
        $validated = $request->validate([
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'interest_type' => ['required', Rule::in(['diminishing', 'flat'])],
            'processing_fee_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'insurance_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'retention_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'late_penalty_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'penalty_grace_days' => ['required', 'integer', 'min:0', 'max:90'],
            'min_amount' => ['required', 'numeric', 'min:0'],
            'max_amount' => ['required', 'numeric', 'gte:min_amount'],
            'min_term_months' => ['required', 'integer', 'min:1', 'max:60'],
            'max_term_months' => ['required', 'integer', 'gte:min_term_months', 'max:120'],
            'cbu_multiplier' => ['required', 'numeric', 'min:0', 'max:20'],
            'requires_collateral_above' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $old = $loanProduct->only(array_keys($validated));

        $loanProduct->update([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
            'updated_by' => $actor->id,
        ]);

        AuditLogger::record('super_admin.loan_product.updated', $actor, $loanProduct, $old, $validated, $request);

        return back()->with('status', "Updated loan parameters for {$loanProduct->name}.");
    }

    public function updateFacility(Request $request, Facility $facility): RedirectResponse
    {
        $validated = $request->validate([
            'member_rate' => ['required', 'numeric', 'min:0'],
            'non_member_rate' => ['required', 'numeric', 'min:0'],
            'daily_capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'requires_operator' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::in(['available', 'maintenance', 'unavailable'])],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $old = $facility->only(['member_rate', 'non_member_rate', 'daily_capacity', 'requires_operator', 'status']);

        $facility->update([
            'member_rate' => $validated['member_rate'],
            'non_member_rate' => $validated['non_member_rate'],
            'daily_capacity' => $validated['daily_capacity'],
            'requires_operator' => $request->boolean('requires_operator'),
            'status' => $validated['status'],
            'updated_by' => $actor->id,
        ]);

        AuditLogger::record('super_admin.facility.updated', $actor, $facility, $old, $validated, $request);

        return back()->with('status', "Updated facility configuration for {$facility->name}.");
    }

    public function updateLivelihoodCriteria(Request $request, LivelihoodRewardCriteria $criteria): RedirectResponse
    {
        $validated = $request->validate([
            'min_membership_months' => ['required', 'integer', 'min:0', 'max:240'],
            'min_cbu_balance' => ['required', 'numeric', 'min:0'],
            'min_share_capital' => ['required', 'numeric', 'min:0'],
            'min_completed_loans' => ['required', 'integer', 'min:0', 'max:50'],
            'max_overdue_installments' => ['required', 'integer', 'min:0', 'max:50'],
            'require_active_status' => ['sometimes', 'boolean'],
            'require_paid_annual_pledge' => ['sometimes', 'boolean'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $old = $criteria->criteria_json;

        $newRules = [
            'min_membership_months' => (int) $validated['min_membership_months'],
            'min_cbu_balance' => (float) $validated['min_cbu_balance'],
            'min_share_capital' => (float) $validated['min_share_capital'],
            'min_completed_loans' => (int) $validated['min_completed_loans'],
            'max_overdue_installments' => (int) $validated['max_overdue_installments'],
            'require_active_status' => $request->boolean('require_active_status'),
            'require_paid_annual_pledge' => $request->boolean('require_paid_annual_pledge'),
        ];

        $criteria->update([
            'criteria_json' => $newRules,
            'updated_by' => $actor->id,
        ]);

        AuditLogger::record('super_admin.livelihood_criteria.updated', $actor, $criteria, $old, $newRules, $request);

        return back()->with('status', 'Updated Livelihood Reward Algorithm criteria.');
    }

    public function runLivelihoodEvaluation(Request $request, LivelihoodRewardService $service): RedirectResponse
    {
        $validated = $request->validate([
            'period_label' => ['required', 'string', 'max:80'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $run = $service->evaluateMembers(trim($validated['period_label']), $actor);

        return back()->with('status', "Livelihood Reward evaluation '{$run->period_label}' completed: {$run->total_qualified} of {$run->total_evaluated} Members identified for Admin review.");
    }
}
