<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Role, status, verification and staff fields are deliberately NOT mass assignable:
 * they are only ever changed through explicit service/admin code paths.
 */
class User extends Authenticatable implements CanResetPassword
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, MustVerifyEmailTrait, Notifiable, SoftDeletes;

    public const SEEKER = 'seeker';

    public const EMPLOYER = 'employer';

    public const STAFF = 'staff';

    protected $fillable = ['name', 'locale'];

    protected $hidden = ['password', 'remember_token'];

    /** In-memory defaults matching the column defaults, so new instances are consistent before a reload. */
    protected $attributes = [
        'status' => 'active',
        'must_change_password' => false,
        'is_demo' => false,
    ];

    /** @var array<string,bool>|null */
    private ?array $permissionCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    // ---------------------------------------------------------------- relations

    public function seekerProfile(): HasOne
    {
        return $this->hasOne(SeekerProfile::class);
    }

    public function employerProfile(): HasOne
    {
        return $this->hasOne(EmployerProfile::class);
    }

    public function skills(): HasMany
    {
        return $this->hasMany(SeekerSkill::class)->orderBy('id');
    }

    public function cv(): HasOne
    {
        return $this->hasOne(CvDocument::class);
    }

    public function jobListings(): HasMany
    {
        return $this->hasMany(JobListing::class, 'employer_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function savedJobs(): BelongsToMany
    {
        return $this->belongsToMany(JobListing::class, 'saved_jobs')->withPivot('created_at');
    }

    public function savedPosts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'saved_posts')->withPivot('created_at');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withPivot(['assigned_by', 'created_at']);
    }

    // ---------------------------------------------------------------- state

    public function isSeeker(): bool
    {
        return $this->account_type === self::SEEKER;
    }

    public function isEmployer(): bool
    {
        return $this->account_type === self::EMPLOYER;
    }

    public function isStaff(): bool
    {
        return $this->account_type === self::STAFF;
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && ! $this->trashed();
    }

    public function needsOnboarding(): bool
    {
        return $this->account_type === null
            || ($this->isEmployer() && ! $this->employerProfile);
    }

    /** At least one identity (phone or email) has been proven. */
    public function hasVerifiedIdentity(): bool
    {
        return $this->phone_verified_at !== null || $this->email_verified_at !== null;
    }

    public function isVerifiedEmployer(): bool
    {
        return $this->isEmployer() && $this->employerProfile?->verification_status === 'verified';
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr($this->name ?: '?', 0, 1));
    }

    public function maskedPhone(): ?string
    {
        if (! $this->phone) {
            return null;
        }

        return substr($this->phone, 0, 3).str_repeat('•', max(0, strlen($this->phone) - 7)).substr($this->phone, -4);
    }

    // ---------------------------------------------------------------- staff RBAC

    public function isSuperAdmin(): bool
    {
        return $this->isStaff() && $this->roles->contains('name', Role::SUPER_ADMIN);
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->isStaff() || ! $this->isActive()) {
            return false;
        }
        if ($this->isSuperAdmin()) {
            return true;
        }
        if ($this->permissionCache === null) {
            $this->permissionCache = [];
            $this->loadMissing('roles.permissions');
            foreach ($this->roles as $role) {
                foreach ($role->permissions as $perm) {
                    $this->permissionCache[$perm->name] = true;
                }
            }
        }

        return isset($this->permissionCache[$permission]);
    }

    public function flushPermissionCache(): void
    {
        $this->permissionCache = null;
        $this->unsetRelation('roles');
    }

    /** Password reset notifications only go to a verified email address. */
    public function getEmailForPasswordReset(): string
    {
        return (string) $this->email;
    }
}
