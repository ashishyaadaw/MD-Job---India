<?php

namespace App\Models;

use App\Casts\AsLoc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class GovtVacancy extends Model
{
    protected $fillable = [
        'department', 'title', 'notification_number', 'level', 'state', 'posts_count',
        'qualification', 'age_limit', 'fee', 'application_start', 'last_date', 'exam_date',
        'source_url', 'last_checked_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'department' => AsLoc::class,
            'title' => AsLoc::class,
            'state' => AsLoc::class,
            'qualification' => AsLoc::class,
            'age_limit' => AsLoc::class,
            'fee' => AsLoc::class,
            'application_start' => 'date',
            'last_date' => 'date',
            'exam_date' => 'date',
            'last_checked_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    /** Days left until the last date, counted in India time; negative once closed. */
    public function daysLeft(): int
    {
        $today = Carbon::now(config('app.display_timezone'))->startOfDay();
        $last = Carbon::parse($this->last_date->toDateString(), config('app.display_timezone'))->startOfDay();

        return (int) $today->diffInDays($last, false);
    }

    public function isClosed(): bool
    {
        return $this->daysLeft() < 0;
    }
}
