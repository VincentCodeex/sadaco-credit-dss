<?php

namespace App\Models;

use App\Enums\LoanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'loan_no',
        'loan_application_id',
        'user_id',
        'loan_product_id',
        'principal_amount',
        'interest_rate',
        'term_months',
        'total_interest',
        'total_deductions',
        'net_proceeds',
        'total_payable',
        'outstanding_balance',
        'loan_cycle_number',
        'status',
        'disbursed_at',
        'disbursed_by',
        'maturity_date',
        'deductions_acknowledged_at',
        'borrower_acknowledgment_ref',
        'restructuring_count',
        'rehabilitation_required',
        'legal_action_started_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LoanStatus::class,
            'principal_amount' => 'decimal:2',
            'interest_rate' => 'decimal:4',
            'total_interest' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'net_proceeds' => 'decimal:2',
            'total_payable' => 'decimal:2',
            'outstanding_balance' => 'decimal:2',
            'disbursed_at' => 'datetime',
            'maturity_date' => 'date',
            'deductions_acknowledged_at' => 'datetime',
            'restructuring_count' => 'integer',
            'rehabilitation_required' => 'boolean',
            'legal_action_started_at' => 'datetime',
        ];
    }

    public function restructurings(): HasMany
    {
        return $this->hasMany(Restructuring::class)->orderBy('restructuring_no');
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function loanProduct(): BelongsTo
    {
        return $this->belongsTo(LoanProduct::class);
    }

    public function disburser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(LoanDeduction::class);
    }

    public function repaymentSchedules(): HasMany
    {
        return $this->hasMany(LoanRepaymentSchedule::class)->orderBy('installment_no');
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class)->latest('payment_date');
    }

    public function penalties(): HasMany
    {
        return $this->hasMany(LoanPenalty::class);
    }

    public function demandLetters(): HasMany
    {
        return $this->hasMany(DemandLetter::class);
    }
}
