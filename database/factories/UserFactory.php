<?php

namespace Database\Factories;

use App\Models\EmployerProfile;
use App\Models\Role;
use App\Models\SeekerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Test-only factory. Role, status and verification fields are set with
 * forceFill-style attributes here because factories bypass mass assignment.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password-123'),
            'status' => 'active',
            'locale' => 'en',
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null, 'phone_verified_at' => null]);
    }

    public function phoneOnly(): static
    {
        return $this->state(fn () => [
            'email' => null,
            'email_verified_at' => null,
            'password' => null,
            'phone' => '+91'.fake()->unique()->numerify('9#########'),
            'phone_verified_at' => now(),
        ]);
    }

    public function seeker(): static
    {
        return $this->state(fn () => ['account_type' => User::SEEKER])
            ->afterCreating(function (User $user) {
                $profile = new SeekerProfile(['city' => 'Lucknow', 'headline' => 'Accountant']);
                $profile->user_id = $user->id;
                $profile->save();
            });
    }

    public function employer(string $verification = 'unverified'): static
    {
        return $this->state(fn () => ['account_type' => User::EMPLOYER])
            ->afterCreating(function (User $user) use ($verification) {
                $profile = new EmployerProfile([
                    'organization_name' => ['en' => fake()->company()],
                    'contact_phone' => '+91 98390 00000',
                    'city' => 'Lucknow',
                ]);
                $profile->user_id = $user->id;
                $profile->handle = 'emp-'.$user->id.'-'.Str::lower(Str::random(4));
                $profile->verification_status = $verification;
                $profile->save();
            });
    }

    /** A staff member holding the given role preset (roles must be seeded). */
    public function staff(string $role = Role::SUPER_ADMIN): static
    {
        return $this->state(fn () => ['account_type' => User::STAFF, 'must_change_password' => false])
            ->afterCreating(fn (User $user) => $user->roles()->attach(Role::where('name', $role)->firstOrFail()->id, ['created_at' => now()]));
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => 'suspended', 'suspended_at' => now()]);
    }
}
