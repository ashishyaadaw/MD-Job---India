<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only view of job_listing_scopes rows; writes go through JobListing::syncScopes(). */
class JobListingScope extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'job_listing_id';

    protected $guarded = [];
}
