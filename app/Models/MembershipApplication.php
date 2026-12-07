<?php

namespace App\Models;

use App\Enums\MembershipApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipApplication extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'application_no',
        'status',
        'birth_date',
        'gender',
        'civil_status',
        'address',
        'barangay',
        'occupation',
        'land_tenure',
        'farm_size_ha',
        'monthly_income',
        'missing_requirements_notes',
        'membership_fee_paid',
        'initial_share_capital_paid',
        'or_number',
        'payment_verified_at',
        'reviewed_by',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'membership_fee_or_no',
        'membership_fee_refunded_at',
        'membership_fee_refund_or_no',
        'initial_shares_subscribed',
        'initial_shares_paid',
        'gm_recommended_by',
        'gm_recommended_at',
        'board_resolution_id',
        'secretary_attested_by',
        'board_chair_approved_by',
        'decision_due_at',
        'appealed_at',
        'appeal_due_at',
        'appeal_decision',
        'appeal_decided_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MembershipApplicationStatus::class,
            'birth_date' => 'date',
            'farm_size_ha' => 'decimal:2',
            'monthly_income' => 'decimal:2',
            'membership_fee_paid' => 'decimal:2',
            'initial_share_capital_paid' => 'decimal:2',
            'payment_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'membership_fee_refunded_at' => 'datetime',
            'initial_shares_subscribed' => 'integer',
            'initial_shares_paid' => 'integer',
            'gm_recommended_at' => 'datetime',
            'decision_due_at' => 'date',
            'appealed_at' => 'datetime',
            'appeal_due_at' => 'date',
            'appeal_decided_at' => 'datetime',
        ];
    }

    public function boardResolution(): BelongsTo
    {
        return $this->belongsTo(BoardResolution::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MembershipDocument::class);
    }

    public function pmesAttendances(): HasMany
    {
        return $this->hasMany(PmesAttendance::class);
    }
}
