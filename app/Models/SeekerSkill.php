<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeekerSkill extends Model
{
    protected $fillable = ['name'];

    protected static function booted(): void
    {
        static::saving(fn (self $s) => $s->normalized = JobListingSkill::normalize($s->name));
    }
}
