<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Services\Audit;
use App\Services\PhoneNumber;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Creates (or repairs) a super-admin from .env:
 *
 *   ADMIN_SEED_EMAIL     work email (password sign-in)       } at least one
 *   ADMIN_SEED_PHONE     mobile number (SMS code or password) }
 *   ADMIN_SEED_PASSWORD  required
 *   ADMIN_SEED_NAME      optional, default "Administrator"
 *
 * Credentials never live in source code. Does nothing when the password or
 * both identities are unset. Re-running is safe: an existing account keeps
 * its current password (a password changed in the admin panel is not reset);
 * it is re-activated, given the super-admin role, and gets any missing email
 * or phone filled in. A public (seeker/employer) account is never promoted.
 */
class AdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        $email = mb_strtolower(trim((string) config('mdjob.admin.seed_email')));
        $email = $email === '' ? null : $email;
        $phoneRaw = trim((string) config('mdjob.admin.seed_phone'));
        $phone = $phoneRaw === '' ? null : PhoneNumber::normalize($phoneRaw);
        $password = (string) config('mdjob.admin.seed_password');

        if ($password === '' || ($email === null && $phoneRaw === '')) {
            $this->command?->line('AdminAccountSeeder skipped: set ADMIN_SEED_PASSWORD and ADMIN_SEED_EMAIL and/or ADMIN_SEED_PHONE.');

            return;
        }
        if ($phoneRaw !== '' && $phone === null) {
            throw new \InvalidArgumentException('AdminAccountSeeder: ADMIN_SEED_PHONE is not a valid mobile number.');
        }

        $v = Validator::make(['email' => $email, 'password' => $password], [
            'email' => ['nullable', 'email:rfc', 'max:191'],
            'password' => ['required', 'string', 'min:8'],
        ]);
        if ($v->fails()) {
            throw new \InvalidArgumentException('AdminAccountSeeder: '.implode(' ', $v->errors()->all()));
        }

        $this->call(RolesAndPermissionsSeeder::class);
        $role = Role::where('name', Role::SUPER_ADMIN)->firstOrFail();

        DB::transaction(function () use ($email, $phone, $password, $role) {
            $byEmail = $email ? User::withTrashed()->where('email', $email)->first() : null;
            $byPhone = $phone ? User::withTrashed()->where('phone', $phone)->first() : null;
            if ($byEmail && $byPhone && ! $byEmail->is($byPhone)) {
                throw new \RuntimeException('AdminAccountSeeder: ADMIN_SEED_EMAIL and ADMIN_SEED_PHONE belong to two different accounts.');
            }
            $user = $byEmail ?? $byPhone;
            $created = $user === null;
            $label = implode(' / ', array_filter([$email, $phone]));

            if ($created) {
                $user = new User(['name' => (string) config('mdjob.admin.seed_name', 'Administrator'), 'locale' => 'en']);
                $user->forceFill(['password' => $password, 'must_change_password' => false]);
            } elseif ($user->account_type !== User::STAFF) {
                throw new \RuntimeException("AdminAccountSeeder: {$label} belongs to a non-staff account; refusing to promote it.");
            }

            $changes = [];
            if ($email && $user->email === null) {
                $user->forceFill(['email' => $email, 'email_verified_at' => now()]);
                $changes[] = 'email';
            }
            if ($phone && $user->phone === null) {
                // Proven at the first SMS-code sign-in.
                $user->forceFill(['phone' => $phone, 'phone_verified_at' => null]);
                $changes[] = 'phone';
            }

            $user->forceFill([
                'account_type' => User::STAFF,
                'status' => 'active',
                'suspended_at' => null,
                'deleted_at' => null,
            ])->save();
            $user->roles()->syncWithoutDetaching([$role->id => ['created_at' => now()]]);

            Audit::log($created ? 'staff.created' : 'staff.updated', $user, array_filter([
                'roles' => [Role::SUPER_ADMIN],
                'via' => 'seeder',
                'added' => $created ? null : ($changes ?: null),
            ]), null);
            $this->command?->info(($created ? 'Created' : 'Updated').' super-admin '.$label.'.');
        });
    }
}
