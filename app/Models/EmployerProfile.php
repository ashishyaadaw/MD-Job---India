<?php

namespace App\Models;

use App\Casts\AsLoc;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * verification_status / verified_* are never mass assignable; only an admin
 * verification decision changes them.
 */
class EmployerProfile extends Model
{
    protected $fillable = [
        'organization_name', 'contact_person', 'contact_phone', 'contact_email',
        'city', 'state', 'address', 'website', 'licence_number', 'registration_number',
    ];

    protected function casts(): array
    {
        return [
            'organization_name' => AsLoc::class,
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(EmployerVerificationSubmission::class)->latest();
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }
}
