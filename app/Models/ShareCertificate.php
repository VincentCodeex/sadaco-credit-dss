<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShareCertificate extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'annual_share_pledge_id',
        'share_subscription_id',
        'user_id',
        'certificate_number',
        'share_class',
        'shares_count',
        'par_value',
        'total_amount',
        'issued_by',
        'chairperson_id',
        'secretary_id',
        'issued_at',
        'status',
        'lost_affidavit_path',
        'replaces_certificate_id',
        'pdf_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'par_value' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'issued_at' => 'datetime',
        ];
    }

    public function annualSharePledge(): BelongsTo
    {
        return $this->belongsTo(AnnualSharePledge::class);
    }

    public function shareSubscription(): BelongsTo
    {
        return $this->belongsTo(ShareSubscription::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
