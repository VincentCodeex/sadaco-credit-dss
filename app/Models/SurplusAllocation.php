<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SurplusAllocation extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'fiscal_year',
        'net_surplus',
        'reserve_fund_pct',
        'cetf_local_pct',
        'cetf_federation_pct',
        'cdf_pct',
        'optional_fund_pct',
        'isc_and_patronage_pct',
        'reserve_fund_amount',
        'cetf_local_amount',
        'cetf_federation_amount',
        'cdf_amount',
        'optional_fund_amount',
        'isc_amount',
        'patronage_amount',
        'leftover_to_reserve',
        'status',
        'approved_by',
        'approved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fiscal_year' => 'integer',
            'net_surplus' => 'decimal:2',
            'reserve_fund_pct' => 'decimal:2',
            'cetf_local_pct' => 'decimal:2',
            'cetf_federation_pct' => 'decimal:2',
            'cdf_pct' => 'decimal:2',
            'optional_fund_pct' => 'decimal:2',
            'isc_and_patronage_pct' => 'decimal:2',
            'reserve_fund_amount' => 'decimal:2',
            'cetf_local_amount' => 'decimal:2',
            'cetf_federation_amount' => 'decimal:2',
            'cdf_amount' => 'decimal:2',
            'optional_fund_amount' => 'decimal:2',
            'isc_amount' => 'decimal:2',
            'patronage_amount' => 'decimal:2',
            'leftover_to_reserve' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function patronageEntries(): HasMany
    {
        return $this->hasMany(PatronageLedger::class);
    }

    public function totalAllocatedPercentage(): float
    {
        return round(
            (float) $this->reserve_fund_pct
            + (float) $this->cetf_local_pct
            + (float) $this->cetf_federation_pct
            + (float) $this->cdf_pct
            + (float) $this->optional_fund_pct
            + (float) $this->isc_and_patronage_pct,
            2
        );
    }
}
