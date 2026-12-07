<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShareTransferBook extends Model
{
    protected $table = 'share_transfer_book';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'share_certificate_id',
        'from_user_id',
        'to_user_id',
        'to_cooperative',
        'shares_transferred',
        'transfer_amount',
        'transfer_fee',
        'board_resolution_id',
        'new_certificate_id',
        'status',
        'transferred_at',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'to_cooperative' => 'boolean',
            'shares_transferred' => 'integer',
            'transfer_amount' => 'decimal:2',
            'transfer_fee' => 'decimal:2',
            'transferred_at' => 'datetime',
        ];
    }

    public function originalCertificate(): BelongsTo
    {
        return $this->belongsTo(ShareCertificate::class, 'share_certificate_id');
    }

    public function newCertificate(): BelongsTo
    {
        return $this->belongsTo(ShareCertificate::class, 'new_certificate_id');
    }

    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function boardResolution(): BelongsTo
    {
        return $this->belongsTo(BoardResolution::class);
    }
}
