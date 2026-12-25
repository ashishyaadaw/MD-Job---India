<?php

namespace App\Models;

use App\Casts\AsLoc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Employer feed post. There is intentionally no like/comment/reaction relation.
 */
class Post extends Model
{
    public const KINDS = ['image', 'gallery', 'video', 'text'];

    use HasFactory, SoftDeletes;

    protected $fillable = [
        'job_listing_id', 'kind', 'body', 'source_lang', 'image_caption', 'role', 'location',
        'salary', 'openings', 'deadline', 'contact',
    ];

    protected $hidden = ['image_path'];

    protected function casts(): array
    {
        return [
            'body' => AsLoc::class,
            'image_caption' => AsLoc::class,
            'role' => AsLoc::class,
            'location' => AsLoc::class,
            'salary' => AsLoc::class,
            'deadline' => 'date',
            'published_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function jobListing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(PostMedia::class)->orderBy('position');
    }

    public function video(): HasOne
    {
        return $this->hasOne(PostMedia::class)->where('type', 'video');
    }

    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_posts');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('posts.status', 'published')
            ->where('posts.media_status', 'ready')
            ->whereHas('author', fn ($a) => $a->where('status', 'active'));
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->media_status === 'ready' && $this->author?->status === 'active';
    }

    public function hasImage(): bool
    {
        return $this->kind === 'image' && $this->image_path !== null;
    }
}
