<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Creates (or repairs) a super-admin from ADMIN_SEED_EMAIL / ADMIN_SEED_PASSWORD
 * in .env. Credentials never live in source code. Does nothing when either is
 * unset. Re-running is safe: an existing account keeps its current password
 * (so a password changed in the admin panel is not reset) and is only
 * re-activated and given the super-admin role.
 */
class AdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        $email = mb_strtolower(trim((string) config('mdjob.admin.seed_email')));
        $password = (string) config('mdjob.admin.seed_password');
        if ($email === '' || $password === '') {
            $this->command?->line('AdminAccountSeeder skipped: ADMIN_SEED_EMAIL / ADMIN_SEED_PASSWORD not set.');

            return;
        }

        $v = Validator::make(['email' => $email, 'password' => $password], [
            'email' => ['required', 'email:rfc', 'max:191'],
            'password' => ['required', 'string', 'min:8'],
        ]);
        if ($v->fails()) {
            throw new \InvalidArgumentException('AdminAccountSeeder: '.implode(' ', $v->errors()->all()));
        }

        $this->call(RolesAndPermissionsSeeder::class);
        $role = Role::where('name', Role::SUPER_ADMIN)->firstOrFail();

        DB::transaction(function () use ($email, $password, $role) {
            $user = User::withTrashed()->where('email', $email)->first();
            $created = $user === null;

            if ($created) {
                $user = new User(['name' => (string) config('mdjob.admin.seed_name', 'Administrator'), 'locale' => 'en']);
                $user->forceFill(['email' => $email, 'password' => $password, 'must_change_password' => false]);
            } elseif ($user->account_type !== User::STAFF) {
                throw new \RuntimeException("AdminAccountSeeder: {$email} belongs to a non-staff account; refusing to promote it.");
            }

            $user->forceFill([
                'email_verified_at' => $user->email_verified_at ?? now(),
                'account_type' => User::STAFF,
                'status' => 'active',
                'deleted_at' => null,
            ])->save();
            $user->roles()->syncWithoutDetaching([$role->id => ['created_at' => now()]]);

            Audit::log($created ? 'staff.created' : 'staff.updated', $user, ['roles' => [Role::SUPER_ADMIN], 'via' => 'seeder'], null);
            $this->command?->info(($created ? 'Created' : 'Updated').' super-admin '.$email.'.');
        });
    }
}
