<?php

namespace App\Models;

use App\Casts\AsLoc;
use App\Casts\AsLocList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Agency extends Model
{
    protected $fillable = [
        'name', 'licence_number', 'city', 'state', 'licensed_since', 'rating', 'placements',
        'status', 'services', 'destinations', 'phone', 'email', 'website', 'is_published',
        'source_note', 'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'name' => AsLoc::class,
            'city' => AsLoc::class,
            'state' => AsLoc::class,
            'services' => AsLocList::class,
            'destinations' => AsLocList::class,
            'rating' => 'decimal:1',
            'is_published' => 'boolean',
            'is_demo' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true);
    }

    public function telHref(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', (string) $this->phone);
    }
}
