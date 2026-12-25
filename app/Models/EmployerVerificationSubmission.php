<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployerVerificationSubmission extends Model
{
    protected $fillable = ['licence_number', 'registration_number', 'notes'];

    protected $hidden = ['document_path'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function employerProfile(): BelongsTo
    {
        return $this->belongsTo(EmployerProfile::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
