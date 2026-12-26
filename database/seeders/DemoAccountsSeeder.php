<?php

namespace Database\Seeders;

use App\Models\EmployerProfile;
use App\Models\SeekerProfile;
use App\Models\User;
use App\Services\Audit;
use App\Services\PhoneNumber;
use App\Support\Loc;
use App\Support\Tone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Local test sign-ins: one job seeker and one employer, so every sign-in
 * path (mobile + code, mobile/email + password) can be tried without
 * registering by hand. Values come from .env only:
 *
 *   DEMO_ACCOUNT_PASSWORD                     required (min 10, letters + numbers)
 *   DEMO_SEEKER_PHONE / DEMO_SEEKER_EMAIL     at least one for the seeker
 *   DEMO_EMPLOYER_PHONE / DEMO_EMPLOYER_EMAIL at least one for the employer
 *
 * Never runs in production. The accounts are flagged is_demo (shown as
 * "sample" in the admin area) and the employer is NOT verified: verification
 * is only ever granted by staff. Re-running leaves existing accounts and their
 * passwords alone, and never touches an account of another type.
 */
class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DemoAccountsSeeder skipped in production.');

            return;
        }
        $cfg = (array) config('mdjob.demo_accounts');
        $password = (string) ($cfg['password'] ?? '');
        if ($password === '') {
            $this->command?->line('DemoAccountsSeeder skipped: DEMO_ACCOUNT_PASSWORD not set.');

            return;
        }
        if (mb_strlen($password) < 10 || ! preg_match('/[A-Za-z]/', $password) || ! preg_match('/\d/', $password)) {
            throw new \InvalidArgumentException('DemoAccountsSeeder: DEMO_ACCOUNT_PASSWORD needs at least 10 characters with letters and numbers.');
        }

        $this->account(User::SEEKER, 'Demo Seeker', $cfg['seeker_phone'] ?? null, $cfg['seeker_email'] ?? null, $password);
        $this->account(User::EMPLOYER, 'Demo Employer', $cfg['employer_phone'] ?? null, $cfg['employer_email'] ?? null, $password);
    }

    private function account(string $type, string $name, ?string $phoneRaw, ?string $emailRaw, string $password): void
    {
        $phoneRaw = trim((string) $phoneRaw);
        $email = mb_strtolower(trim((string) $emailRaw)) ?: null;
        if ($phoneRaw === '' && $email === null) {
            $this->command?->line("DemoAccountsSeeder: no phone or email set for the {$type}; skipped.");

            return;
        }
        $phone = $phoneRaw === '' ? null : PhoneNumber::normalize($phoneRaw);
        if ($phoneRaw !== '' && ! $phone) {
            throw new \InvalidArgumentException("DemoAccountsSeeder: the {$type} phone is not a valid mobile number.");
        }
        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException("DemoAccountsSeeder: the {$type} email is not valid.");
        }
        $label = implode(' / ', array_filter([$phone, $email]));

        $existing = User::withTrashed()
            ->where(fn ($q) => $q->when($phone, fn ($q) => $q->orWhere('phone', $phone))->when($email, fn ($q) => $q->orWhere('email', $email)))
            ->get();
        if ($existing->count() > 1) {
            throw new \RuntimeException("DemoAccountsSeeder: {$label} matches more than one account.");
        }
        if ($user = $existing->first()) {
            if ($user->account_type !== $type) {
                throw new \RuntimeException("DemoAccountsSeeder: {$label} already belongs to a different kind of account; leaving it alone.");
            }
            $this->command?->line("Demo {$type} {$label} already exists; left unchanged.");

            return;
        }

        DB::transaction(function () use ($type, $name, $phone, $email, $password) {
            $user = new User(['name' => $name, 'locale' => 'en']);
            $user->forceFill([
                'phone' => $phone,
                'phone_verified_at' => $phone ? now() : null,
                'email' => $email,
                'email_verified_at' => $email ? now() : null,
                'password' => $password,
                'account_type' => $type,
                'status' => 'active',
                'is_demo' => true,
            ])->save();

            if ($type === User::SEEKER) {
                $profile = new SeekerProfile(['city' => 'Lucknow', 'headline' => 'Sample job-seeker account for testing']);
                $profile->user_id = $user->id;
                $profile->save();
            } else {
                $profile = new EmployerProfile([
                    'organization_name' => Loc::same('Demo Employer (sample)'),
                    'contact_person' => $name,
                    'contact_phone' => $phone ?? '+910000000000',
                    'contact_email' => $email,
                    'city' => 'Lucknow',
                    'state' => 'Uttar Pradesh',
                ]);
                $profile->user_id = $user->id;
                $profile->handle = $this->uniqueHandle('demo.employer');
                $profile->avatar_tone = Tone::pick($user->id);
                $profile->verification_status = 'unverified';
                $profile->save();
            }

            Audit::log('account.registered', $user, ['method' => 'seeder', 'account_type' => $type], null);
        });

        $this->command?->info("Created demo {$type} {$label}.");
    }

    private function uniqueHandle(string $base): string
    {
        $handle = $base;
        while (EmployerProfile::where('handle', $handle)->exists()) {
            $handle = $base.'.'.Str::lower(Str::random(4));
        }

        return $handle;
    }
}
