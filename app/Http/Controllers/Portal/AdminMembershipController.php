<?php

namespace App\Http\Controllers\Portal;

use App\Enums\AccountStatus;
use App\Enums\MembershipApplicationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AnnualSharePledge;
use App\Models\MemberProfile;
use App\Models\MembershipApplication;
use App\Models\PassbookTransaction;
use App\Models\PmesAttendance;
use App\Models\PmesSchedule;
use App\Models\ShareCertificate;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\SadacoNotification;
use App\Services\AuditLogger;
use App\Services\PdfDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminMembershipController extends Controller
{
    public function approveRegistration(Request $request, User $user): RedirectResponse
    {
        abort_unless(
            in_array($user->role, [UserRole::NonMember, UserRole::Member], true),
            422,
            'Only Member or Non-Member accounts can be approved here.'
        );

        /** @var User $admin */
        $admin = $request->user();

        $user->update([
            'account_status' => AccountStatus::Active,
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'rejection_reason' => null,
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

        $roleLabel = $user->role->label();
        $message = $user->role === UserRole::Member
            ? 'Your SADACO Member account has been approved and activated. You may now access your e-Passbook, loan services, and facility bookings.'
            : 'Your SADACO Non-Member account has been approved and activated. You may now book facilities or apply for membership.';

        $user->notify(new SadacoNotification(
            'Account Approved',
            $message,
            'registration',
        ));

        AuditLogger::record('admin.registration.approved', $admin, $user, null, [
            'role' => $user->role->value,
            'account_status' => 'active',
        ], $request);

        return back()->with('status', "Approved and activated {$roleLabel} account for {$user->name}.");
    }

    public function rejectRegistration(Request $request, User $user): RedirectResponse
    {
        abort_unless(
            in_array($user->role, [UserRole::NonMember, UserRole::Member], true),
            422,
            'Only Member or Non-Member accounts can be rejected here.'
        );

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $roleLabel = $user->role->label();

        $user->update([
            'account_status' => AccountStatus::Rejected,
            'rejection_reason' => trim($validated['rejection_reason']),
        ]);

        $user->notify(new SadacoNotification(
            'Registration Rejected',
            "Your {$roleLabel} registration was not approved. Reason: ".$validated['rejection_reason'],
            'registration',
        ));

        AuditLogger::record('admin.registration.rejected', $admin, $user, null, [
            'role' => $user->role->value,
            'account_status' => 'rejected',
            'reason' => $validated['rejection_reason'],
        ], $request);

        return back()->with('status', "Rejected {$roleLabel} registration for {$user->name}.");
    }

    public function storePmesSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'scheduled_at' => ['required', 'date'],
            'venue' => ['required', 'string', 'max:150'],
            'facilitator' => ['nullable', 'string', 'max:120'],
            'max_slots' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        $schedule = PmesSchedule::query()->create([
            ...$validated,
            'status' => 'scheduled',
            'created_by' => $admin->id,
        ]);

        AuditLogger::record('admin.pmes.created', $admin, $schedule, null, $validated, $request);

        return back()->with('status', "PMES schedule '{$schedule->title}' created.");
    }

    public function flagMissingRequirements(Request $request, MembershipApplication $application): RedirectResponse
    {
        $validated = $request->validate([
            'missing_requirements_notes' => ['required', 'string', 'max:1000'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        $application->update([
            'status' => MembershipApplicationStatus::Incomplete,
            'missing_requirements_notes' => trim($validated['missing_requirements_notes']),
            'reviewed_by' => $admin->id,
        ]);

        $application->user->notify(new SadacoNotification(
            'Incomplete Membership Requirements',
            'Please submit the following missing items for '.$application->application_no.': '.$validated['missing_requirements_notes'],
            'membership',
        ));

        AuditLogger::record('admin.membership.flagged_incomplete', $admin, $application, null, $validated, $request);

        return back()->with('status', "Notified {$application->user->name} of missing membership requirements.");
    }

    public function assignPmes(Request $request, MembershipApplication $application): RedirectResponse
    {
        $validated = $request->validate([
            'pmes_schedule_id' => ['required', 'exists:pmes_schedules,id'],
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $schedule = PmesSchedule::query()->findOrFail($validated['pmes_schedule_id']);

        PmesAttendance::query()->updateOrCreate(
            [
                'pmes_schedule_id' => $schedule->id,
                'membership_application_id' => $application->id,
            ],
            [
                'user_id' => $application->user_id,
                'attendance_status' => 'scheduled',
                'recorded_by' => $admin->id,
            ]
        );

        $application->update([
            'status' => MembershipApplicationStatus::PmesScheduled,
            'reviewed_by' => $admin->id,
        ]);

        $application->user->notify(new SadacoNotification(
            'PMES Seminar Scheduled',
            "You have been scheduled for {$schedule->title} on {$schedule->scheduled_at->format('M d, Y h:i A')} at {$schedule->venue}.",
            'pmes',
        ));

        AuditLogger::record('admin.membership.pmes_assigned', $admin, $application, null, ['pmes_schedule_id' => $schedule->id], $request);

        return back()->with('status', "Assigned {$application->user->name} to PMES '{$schedule->title}'.");
    }

    public function recordPmesAttendance(Request $request, PmesAttendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_status' => ['required', Rule::in(['present', 'absent'])],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        $attendance->update([
            'attendance_status' => $validated['attendance_status'],
            'remarks' => $validated['remarks'] ?? null,
            'recorded_by' => $admin->id,
            'recorded_at' => now(),
        ]);

        if ($validated['attendance_status'] === 'present') {
            $attendance->membershipApplication->update([
                'status' => MembershipApplicationStatus::PmesCompleted,
            ]);
        }

        AuditLogger::record('admin.pmes.attendance_recorded', $admin, $attendance, null, $validated, $request);

        return back()->with('status', 'Recorded PMES attendance.');
    }

    public function verifyMembershipPayment(Request $request, MembershipApplication $application): RedirectResponse
    {
        $minFee = (float) SystemSetting::getValue('membership_fee', 200);
        $minShare = (float) SystemSetting::getValue('initial_share_capital', 1000);

        $validated = $request->validate([
            'membership_fee_paid' => ['required', 'numeric', "min:{$minFee}"],
            'initial_share_capital_paid' => ['required', 'numeric', "min:{$minShare}"],
            'or_number' => ['required', 'string', 'max:60'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        $application->documents()->update([
            'verification_status' => 'verified',
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        $application->update([
            'membership_fee_paid' => $validated['membership_fee_paid'],
            'initial_share_capital_paid' => $validated['initial_share_capital_paid'],
            'or_number' => trim($validated['or_number']),
            'payment_verified_at' => now(),
            'status' => MembershipApplicationStatus::PaymentVerified,
            'reviewed_by' => $admin->id,
        ]);

        AuditLogger::record('admin.membership.payment_verified', $admin, $application, null, $validated, $request);

        return back()->with('status', "Verified documents and manual payments (OR# {$validated['or_number']}) for {$application->application_no}.");
    }

    public function approveMembership(Request $request, MembershipApplication $application): RedirectResponse
    {
        $attendedPmes = $application->pmesAttendances()->where('attendance_status', 'present')->exists();
        if (! $attendedPmes) {
            return back()->with('error', 'Applicant must complete PMES attendance before membership approval.');
        }

        if ($application->payment_verified_at === null) {
            return back()->with('error', 'Membership fee and initial share capital payment must be verified first.');
        }

        /** @var User $admin */
        $admin = $request->user();

        DB::transaction(function () use ($application, $admin, $request): void {
            $user = $application->user;

            $application->update([
                'status' => MembershipApplicationStatus::Approved,
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);

            $user->update([
                'role' => UserRole::Member,
                'account_status' => AccountStatus::Active,
                'approved_by' => $admin->id,
                'approved_at' => $user->approved_at ?? now(),
            ]);

            $initialShare = (float) $application->initial_share_capital_paid;

            $profile = MemberProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'member_code' => 'SADACO-'.now()->year.'-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
                    'birth_date' => $application->birth_date,
                    'gender' => $application->gender,
                    'civil_status' => $application->civil_status,
                    'address' => $application->address,
                    'barangay' => $application->barangay,
                    'occupation' => $application->occupation,
                    'land_tenure' => $application->land_tenure,
                    'farm_size_ha' => $application->farm_size_ha,
                    'monthly_income' => $application->monthly_income,
                    'share_capital_balance' => $initialShare,
                    'joined_at' => now(),
                ]
            );

            if ($initialShare > 0) {
                PassbookTransaction::query()->create([
                    'user_id' => $user->id,
                    'account_type' => 'share_capital',
                    'transaction_type' => 'deposit',
                    'amount' => $initialShare,
                    'balance_after' => $initialShare,
                    'reference_no' => $application->or_number,
                    'remarks' => 'Initial paid-up share capital upon membership approval',
                    'recorded_by' => $admin->id,
                    'transacted_at' => now(),
                ]);
            }

            $user->notify(new SadacoNotification(
                'Welcome to SADACO — Membership Approved!',
                "Your membership ({$profile->member_code}) is now active. Your account has been upgraded to Member with access to your e-Passbook and loan services.",
                'membership',
            ));

            AuditLogger::record('admin.membership.approved', $admin, $application, null, [
                'member_code' => $profile->member_code,
                'initial_share_capital' => $initialShare,
            ], $request);
        });

        return back()->with('status', "Approved membership and upgraded {$application->user->name} to SADACO Member.");
    }

    public function recordPassbookTransaction(Request $request, User $member): RedirectResponse
    {
        abort_unless($member->role === UserRole::Member, 422, 'Passbook transactions apply only to Members.');

        $validated = $request->validate([
            'account_type' => ['required', Rule::in(['share_capital', 'cbu', 'savings'])],
            'transaction_type' => ['required', Rule::in(['deposit', 'withdrawal', 'pledge_payment', 'dividend', 'adjustment'])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference_no' => ['required', 'string', 'max:60'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        $balanceColumn = match ($validated['account_type']) {
            'share_capital' => 'share_capital_balance',
            'cbu' => 'cbu_balance',
            'savings' => 'savings_balance',
        };

        $profile = MemberProfile::query()->firstOrCreate(
            ['user_id' => $member->id],
            [
                'member_code' => 'SADACO-'.now()->year.'-'.str_pad((string) $member->id, 4, '0', STR_PAD_LEFT),
                'joined_at' => now(),
            ]
        );

        $currentBalance = (float) $profile->{$balanceColumn};
        $amount = (float) $validated['amount'];
        $isDebit = $validated['transaction_type'] === 'withdrawal';

        if ($isDebit && $amount > $currentBalance) {
            return back()->with('error', 'Insufficient balance for withdrawal.');
        }

        $newBalance = round($isDebit ? ($currentBalance - $amount) : ($currentBalance + $amount), 2);

        DB::transaction(function () use ($profile, $balanceColumn, $newBalance, $member, $validated, $amount, $admin, $request): void {
            $profile->update([$balanceColumn => $newBalance]);

            $txn = PassbookTransaction::query()->create([
                'user_id' => $member->id,
                'account_type' => $validated['account_type'],
                'transaction_type' => $validated['transaction_type'],
                'amount' => $amount,
                'balance_after' => $newBalance,
                'reference_no' => trim($validated['reference_no']),
                'remarks' => $validated['remarks'] ?? null,
                'recorded_by' => $admin->id,
                'transacted_at' => now(),
            ]);

            AuditLogger::record('admin.passbook.recorded', $admin, $txn, null, [
                'member_id' => $member->id,
                'account_type' => $validated['account_type'],
                'transaction_type' => $validated['transaction_type'],
                'amount' => $amount,
                'balance_after' => $newBalance,
            ], $request);
        });

        return back()->with('status', "Recorded {$validated['transaction_type']} of PHP ".number_format($amount, 2)." for {$member->name}.");
    }

    public function storeAnnualPledge(Request $request, User $member): RedirectResponse
    {
        $minPledge = (float) SystemSetting::getValue('annual_share_pledge_minimum', 2000);

        $validated = $request->validate([
            'pledge_year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'pledged_amount' => ['required', 'numeric', "min:{$minPledge}"],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $paid = (float) ($validated['paid_amount'] ?? 0);
        $pledged = (float) $validated['pledged_amount'];
        $fullyPaid = $paid >= $pledged;

        $pledge = AnnualSharePledge::query()->updateOrCreate(
            ['user_id' => $member->id, 'pledge_year' => (int) $validated['pledge_year']],
            [
                'pledged_amount' => $pledged,
                'paid_amount' => $paid,
                'status' => $fullyPaid ? 'fully_paid' : 'active',
                'completed_at' => $fullyPaid ? now() : null,
            ]
        );

        AuditLogger::record('admin.share_pledge.saved', $admin, $pledge, null, $validated, $request);

        return back()->with('status', "Saved {$validated['pledge_year']} annual share pledge for {$member->name}.");
    }

    public function issueShareCertificate(Request $request, AnnualSharePledge $pledge, PdfDocumentService $pdfService): RedirectResponse
    {
        if ($pledge->status !== 'fully_paid') {
            return back()->with('error', 'Share Certificates can only be generated for fully paid annual share pledges.');
        }

        /** @var User $admin */
        $admin = $request->user();
        $parValue = max(1.0, (float) SystemSetting::getValue('share_par_value', 100));
        $sharesCount = (int) floor(((float) $pledge->paid_amount) / $parValue);

        $certificate = ShareCertificate::query()->firstOrCreate(
            ['annual_share_pledge_id' => $pledge->id],
            [
                'user_id' => $pledge->user_id,
                'certificate_number' => 'SC-'.$pledge->pledge_year.'-'.str_pad((string) $pledge->id, 4, '0', STR_PAD_LEFT),
                'shares_count' => max(1, $sharesCount),
                'par_value' => $parValue,
                'total_amount' => $pledge->paid_amount,
                'issued_by' => $admin->id,
                'issued_at' => now(),
            ]
        );

        $pdfService->generateShareCertificate($certificate);

        $pledge->user->notify(new SadacoNotification(
            'Share Certificate Issued',
            "Your Share Certificate ({$certificate->certificate_number}) for {$pledge->pledge_year} has been issued and is available for download.",
            'share_certificate',
        ));

        AuditLogger::record('admin.share_certificate.issued', $admin, $certificate, null, [
            'certificate_number' => $certificate->certificate_number,
        ], $request);

        return back()->with('status', "Generated Share Certificate {$certificate->certificate_number}.");
    }
}
