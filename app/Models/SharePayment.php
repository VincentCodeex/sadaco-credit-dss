<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SharePayment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'share_subscription_id',
        'user_id',
        'entry_type',
        'reverses_id',
        'amount',
        'or_number',
        'payment_date',
        'recorded_by',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Share payments ledger is append-only. Record a reversing entry instead.');
        });

        static::deleting(function (): void {
            throw new LogicException('Share payments ledger is append-only and cannot be deleted.');
        });
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(ShareSubscription::class, 'share_subscription_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
