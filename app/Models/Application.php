<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    public const STATUSES = ['submitted', 'viewed', 'shortlisted', 'rejected', 'hired', 'closed', 'withdrawn'];

    /** Statuses an employer may set. */
    public const EMPLOYER_STATUSES = ['viewed', 'shortlisted', 'rejected', 'hired', 'closed'];

    protected $fillable = ['cover_note', 'share_cv'];

    protected function casts(): array
    {
        return [
            'share_cv' => 'boolean',
            'submitted_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
    }

    public function jobListing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class)->withTrashed();
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class)->orderBy('id');
    }

    public function isActive(): bool
    {
        return ! in_array($this->status, ['withdrawn', 'rejected', 'closed'], true);
    }
}
