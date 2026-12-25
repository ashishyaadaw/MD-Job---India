<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Metadata for a private CV. storage_key is never exposed to clients. */
class CvDocument extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['storage_key'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
