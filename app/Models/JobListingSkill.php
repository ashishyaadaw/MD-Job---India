<?php

namespace App\Models;

use App\Casts\AsLoc;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobListingSkill extends Model
{
    public $timestamps = false;

    protected $fillable = ['name'];

    protected function casts(): array
    {
        return ['name' => AsLoc::class];
    }

    protected static function booted(): void
    {
        static::saving(function (self $skill) {
            $skill->normalized_en = self::normalize($skill->name->en) ?: null;
            $skill->normalized_hi = self::normalize($skill->name->hi) ?: null;
        });
    }

    public static function normalize(?string $value): string
    {
        $value = mb_strtolower(trim((string) $value));
        $value = preg_replace('/[^\p{L}\p{M}\p{N}+#.\s]/u', ' ', $value);

        return trim(preg_replace('/\s+/u', ' ', $value));
    }

    public function jobListing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class);
    }
}
