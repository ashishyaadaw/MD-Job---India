<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An image or video attached to a post. Paths are private and never serialised. */
class PostMedia extends Model
{
    protected $table = 'post_media';

    protected $guarded = ['id'];

    protected $hidden = ['path', 'source_path', 'error'];

    protected function casts(): array
    {
        return [
            'renditions' => 'array',
            'has_poster' => 'boolean',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }
}
