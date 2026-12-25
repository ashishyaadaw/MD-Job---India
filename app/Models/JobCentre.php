<?php

namespace App\Models;

use App\Casts\AsLoc;
use App\Casts\AsLocList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobCentre extends Model
{
    protected $fillable = [
        'code', 'name', 'city', 'state', 'address', 'phone', 'timings', 'services',
        'is_published', 'source_note', 'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'name' => AsLoc::class,
            'city' => AsLoc::class,
            'state' => AsLoc::class,
            'address' => AsLoc::class,
            'timings' => AsLoc::class,
            'services' => AsLocList::class,
            'is_published' => 'boolean',
            'is_demo' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    public function jobListings(): HasMany
    {
        return $this->hasMany(JobListing::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true);
    }

    /** Short label used on filter chips, e.g. "Lucknow · REX". */
    public function chipLabel(): string
    {
        $parts = explode('/', $this->code);

        return $this->city.' · '.($parts[2] ?? $this->code);
    }

    public function telHref(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', (string) $this->phone);
    }
}
