<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\Audit;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Creates a super-admin staff account. There are no default credentials:
 * the operator supplies the email; the password is either typed (hidden) or
 * generated and printed once. The account must change it at first sign-in.
 */
class CreateAdmin extends Command
{
    protected $signature = 'mdjob:create-admin
        {email? : Work email of the administrator}
        {--name= : Display name}
        {--generate : Generate a random temporary password instead of prompting}';

    protected $description = 'Create a super-admin staff account (forced password change at first sign-in)';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) ($this->argument('email') ?? $this->ask('Admin email'))));
        $name = (string) ($this->option('name') ?? ($this->input->isInteractive() ? $this->ask('Display name', 'Administrator') : 'Administrator'));

        $v = Validator::make(['email' => $email, 'name' => $name], [
            'email' => ['required', 'email:rfc', 'max:191', 'unique:users,email'],
            'name' => ['required', 'string', 'max:120'],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if ($this->option('generate') || ! $this->input->isInteractive()) {
            $password = Str::password(20);
            $generated = true;
        } else {
            $password = (string) $this->secret('Temporary password (min 12 characters; hidden)');
            if (mb_strlen($password) < 12 || $password !== (string) $this->secret('Repeat password')) {
                $this->error('Passwords must match and be at least 12 characters.');

                return self::FAILURE;
            }
            $generated = false;
        }

        // Make sure the role catalogue exists (idempotent, safe in production).
        $this->callSilently('db:seed', ['--class' => RolesAndPermissionsSeeder::class, '--force' => true]);
        $role = Role::where('name', Role::SUPER_ADMIN)->firstOrFail();

        $user = DB::transaction(function () use ($email, $name, $password, $role) {
            $user = new User(['name' => $name, 'locale' => 'en']);
            $user->forceFill([
                'email' => $email,
                'email_verified_at' => now(),
                'password' => $password,
                'account_type' => User::STAFF,
                'status' => 'active',
                'must_change_password' => true,
            ])->save();
            $user->roles()->attach($role->id, ['created_at' => now()]);
            Audit::log('staff.created', $user, ['roles' => [Role::SUPER_ADMIN], 'via' => 'cli'], null);

            return $user;
        });

        $this->info("Super-admin #{$user->id} created for {$email}.");
        if ($generated) {
            $this->warn('Temporary password (shown once, not stored in plain text):');
            $this->line('  '.$password);
        }
        $this->line('Sign in at '.route('admin.login').' — a new password is required at first sign-in.');

        return self::SUCCESS;
    }
}
