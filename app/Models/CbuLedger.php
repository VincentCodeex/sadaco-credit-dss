<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class CbuLedger extends Model
{
    protected $table = 'cbu_ledger';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'fiscal_year',
        'entry_type',
        'reverses_id',
        'amount',
        'running_balance',
        'reference_type',
        'reference_id',
        'or_number',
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
            'fiscal_year' => 'integer',
            'amount' => 'decimal:2',
            'running_balance' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('CBU ledger is append-only. Post a reversing entry instead.');
        });

        static::deleting(function (): void {
            throw new LogicException('CBU ledger is append-only and cannot be deleted.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
