<?php

namespace App\Models;

use App\Casts\AsLoc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FeaturedSlide extends Model
{
    public const SERVICES = ['cv', 'verifier', 'licence', 'centres', 'govt'];

    protected $fillable = ['title', 'subtitle', 'cta', 'tone', 'action_type', 'action_value', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'title' => AsLoc::class,
            'subtitle' => AsLoc::class,
            'cta' => AsLoc::class,
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** Resolves the slide action to an internal URL; external URLs must be https. */
    public function href(): string
    {
        return match ($this->action_type) {
            'jobs' => route('jobs.index', ['scope' => $this->action_value ?: 'local']),
            'service' => route('services.show', ['service' => in_array($this->action_value, self::SERVICES, true) ? $this->action_value : 'cv']),
            'compose' => route('employer.posts.create'),
            'url' => str_starts_with((string) $this->action_value, 'https://') || str_starts_with((string) $this->action_value, '/')
                ? (string) $this->action_value : route('home'),
            default => route('home'),
        };
    }
}
