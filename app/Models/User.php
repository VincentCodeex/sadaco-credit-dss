<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\GovernanceRoleFlag;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'account_status',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'account_status' => AccountStatus::class,
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(self::class, 'approved_by');
    }

    public function memberProfile(): HasOne
    {
        return $this->hasOne(MemberProfile::class);
    }

    public function personalDataSheet(): HasOne
    {
        return $this->hasOne(PersonalDataSheet::class);
    }

    public function membershipTerminations(): HasMany
    {
        return $this->hasMany(MembershipTermination::class);
    }

    public function membershipApplications(): HasMany
    {
        return $this->hasMany(MembershipApplication::class);
    }

    public function pmesAttendances(): HasMany
    {
        return $this->hasMany(PmesAttendance::class);
    }

    public function annualSharePledges(): HasMany
    {
        return $this->hasMany(AnnualSharePledge::class);
    }

    public function shareCertificates(): HasMany
    {
        return $this->hasMany(ShareCertificate::class);
    }

    public function passbookTransactions(): HasMany
    {
        return $this->hasMany(PassbookTransaction::class);
    }

    public function loanApplications(): HasMany
    {
        return $this->hasMany(LoanApplication::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function facilityBookings(): HasMany
    {
        return $this->hasMany(FacilityBooking::class);
    }

    public function assignedJobOrders(): HasMany
    {
        return $this->hasMany(OperatorJobOrder::class, 'operator_id');
    }

    public function maintenanceReports(): HasMany
    {
        return $this->hasMany(MaintenanceReport::class, 'operator_id');
    }

    public function livelihoodRewardCandidates(): HasMany
    {
        return $this->hasMany(LivelihoodRewardCandidate::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function committeeAssignments(): HasMany
    {
        return $this->hasMany(CommitteeAssignment::class);
    }

    public function hasGovernanceFlag(GovernanceRoleFlag|string $flag): bool
    {
        $flagValue = $flag instanceof GovernanceRoleFlag ? $flag->value : $flag;
        $today = now()->toDateString();

        return $this->committeeAssignments()
            ->where('role_flag', $flagValue)
            ->where('is_active', true)
            ->whereDate('term_start', '<=', $today)
            ->where(function ($query) use ($today): void {
                $query->whereNull('term_end')
                    ->orWhereDate('term_end', '>=', $today);
            })
            ->exists();
    }

    public function isCreditCommitteeMember(): bool
    {
        return $this->hasGovernanceFlag(GovernanceRoleFlag::CreditChair)
            || $this->hasGovernanceFlag(GovernanceRoleFlag::CreditMember);
    }

    public function isBoardMember(): bool
    {
        return $this->hasGovernanceFlag(GovernanceRoleFlag::BoardChair)
            || $this->hasGovernanceFlag(GovernanceRoleFlag::BoardMember);
    }

    public function isReadOnlyAuditor(): bool
    {
        return $this->hasGovernanceFlag(GovernanceRoleFlag::AuditorReadonly);
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isMember(): bool
    {
        return $this->role === UserRole::Member;
    }

    public function isNonMember(): bool
    {
        return $this->role === UserRole::NonMember;
    }

    public function isMachineOperator(): bool
    {
        return $this->role === UserRole::MachineOperator;
    }

    public function isActive(): bool
    {
        return $this->account_status === AccountStatus::Active;
    }
}
