<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class JournalEntry extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'entry_no',
        'entry_date',
        'reference_type',
        'reference_id',
        'description',
        'or_number',
        'posted_by',
        'reverses_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Journal entries are append-only and cannot be modified. Post a reversing entry instead.');
        });

        static::deleting(function (): void {
            throw new LogicException('Journal entries are append-only and cannot be deleted. Post a reversing entry instead.');
        });
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function reversedEntry(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_id');
    }
}
