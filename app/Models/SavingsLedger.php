<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SavingsLedger extends Model
{
    protected $table = 'savings_ledger';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'entry_type',
        'reverses_id',
        'amount',
        'running_balance',
        'or_number',
        'credit_committee_approved_by',
        'reference_type',
        'reference_id',
        'posted_by',
        'posted_at',
        'remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'running_balance' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Savings ledger is append-only. Post a reversing entry instead.');
        });

        static::deleting(function (): void {
            throw new LogicException('Savings ledger is append-only and cannot be deleted.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creditCommitteeApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'credit_committee_approved_by');
    }
}
