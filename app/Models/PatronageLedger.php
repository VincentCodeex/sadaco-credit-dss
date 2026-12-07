<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatronageLedger extends Model
{
    protected $table = 'patronage_ledger';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'surplus_allocation_id',
        'fiscal_year',
        'patron_type',
        'patronage_base_amount',
        'refund_rate',
        'refund_amount',
        'disposition',
        'expires_at',
        'converted_at',
        'notes',
        'posted_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fiscal_year' => 'integer',
            'patronage_base_amount' => 'decimal:2',
            'refund_rate' => 'decimal:6',
            'refund_amount' => 'decimal:2',
            'expires_at' => 'date',
            'converted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function surplusAllocation(): BelongsTo
    {
        return $this->belongsTo(SurplusAllocation::class);
    }
}
