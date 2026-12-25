<?php

namespace App\Models;

use App\Casts\AsLoc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VerificationRecord extends Model
{
    protected $fillable = [
        'reference', 'kind', 'subject_name', 'status', 'public_note', 'issued_on', 'valid_until',
        'source', 'evidence_reference', 'last_checked_at', 'is_published',
    ];

    protected $hidden = ['evidence_reference', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return [
            'subject_name' => AsLoc::class,
            'public_note' => AsLoc::class,
            'issued_on' => 'date',
            'valid_until' => 'date',
            'last_checked_at' => 'datetime',
            'is_published' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $record) {
            $record->reference_normalized = self::normalize($record->reference);
        });
    }

    public static function normalize(?string $reference): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', '', (string) $reference));
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true);
    }

    /**
     * Status shown to the public. A "verified" record whose validity date has
     * passed is reported as expired rather than trusted forever.
     */
    public function effectiveStatus(): string
    {
        if ($this->status === 'verified' && $this->valid_until && $this->valid_until->endOfDay()->isPast()) {
            return 'expired';
        }

        return $this->status;
    }
}
