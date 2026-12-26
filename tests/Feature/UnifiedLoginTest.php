<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AdminAccountSeeder;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Every kind of account (seeker, employer, staff) can sign in with a mobile
 * number + one-time code, or with mobile/email + password.
 */
class UnifiedLoginTest extends TestCase
{
    use RefreshDatabase;

    private function staffWithPhone(array $attributes = []): User
    {
        $this->seedReference();
        $staff = $this->staff();
        $staff->forceFill(array_merge(['phone' => '+919839012345'], $attributes))->save();

        return $staff;
    }

    // ------------------------------------------------------------ admin page

    public function test_admin_login_offers_code_and_password(): void
    {
        $this->get(route('admin.login'))->assertOk()
            ->assertSee(route('admin.login.otp.send'), false)
            ->assertSee('Password');
        $this->get(route('admin.login', ['method' => 'password']))->assertOk()
            ->assertSee('Mobile number or email')
            ->assertSee('name="password"', false);
    }

    public function test_staff_signs_in_at_admin_with_a_code(): void
    {
        $staff = $this->staffWithPhone();

        $this->post(route('admin.login.otp.send'), ['phone' => '98390 12345'])->assertRedirect(route('admin.login.otp'));
        $this->assertCount(1, $this->sms->sent);
        $this->get(route('admin.login.otp'))->assertOk()->assertSee('Enter sign-in code');

        $this->post(route('admin.login.otp.check'), ['code' => $this->sms->lastCode()])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($staff);
        $this->assertNotNull($staff->fresh()->phone_verified_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.login', 'actor_id' => $staff->id]);
    }

    public function test_admin_code_step_does_not_reveal_or_text_non_staff_numbers(): void
    {
        $this->seedReference();
        $this->seeker(['phone' => '+919839012345']);

        $seeker = $this->post(route('admin.login.otp.send'), ['phone' => '9839012345']);
        $unknown = $this->post(route('admin.login.otp.send'), ['phone' => '9839099999']);

        foreach ([$seeker, $unknown] as $response) {
            $response->assertRedirect(route('admin.login.otp'))->assertSessionHas('status');
        }
        $this->assertCount(0, $this->sms->sent);

        $this->post(route('admin.login.otp.check'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_public_code_for_a_seeker_cannot_open_the_admin_area(): void
    {
        $this->seedReference();
        $this->seeker(['phone' => '+919839012345']);

        // The code was sent by the public flow; replaying it on the admin form must not sign in.
        $this->post(route('login.phone'), ['phone' => '9839012345']);
        $this->withSession(['admin_otp_phone' => '+919839012345'])
            ->post(route('admin.login.otp.check'), ['code' => $this->sms->lastCode()])
            ->assertRedirect(route('admin.login'))->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_staff_signs_in_at_admin_with_phone_and_password(): void
    {
        $staff = $this->staffWithPhone(['password' => 'Staff-pass-123!']);

        $this->post(route('admin.login.store'), ['login' => '+91 98390 12345', 'password' => 'Staff-pass-123!'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($staff);
    }

    public function test_seeker_password_is_refused_at_admin(): void
    {
        $this->seedReference();
        $this->seeker(['phone' => '+919839012345', 'password' => 'Seeker-pass-123']);

        $this->post(route('admin.login.store'), ['login' => '9839012345', 'password' => 'Seeker-pass-123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_admin_code_sign_in_can_be_switched_off(): void
    {
        config(['mdjob.admin.phone_otp' => false]);
        $this->staffWithPhone();

        $this->get(route('admin.login'))->assertOk()->assertDontSee(route('admin.login.otp.send'), false)->assertSee('name="password"', false);
        $this->post(route('admin.login.otp.send'), ['phone' => '9839012345'])->assertNotFound();
        $this->assertCount(0, $this->sms->sent);
    }

    public function test_after_a_code_sign_in_staff_replace_a_forgotten_password_without_the_old_one(): void
    {
        $staff = $this->staffWithPhone(['password' => 'Old-Forgotten-1!', 'must_change_password' => true]);

        $this->post(route('admin.login.otp.send'), ['phone' => '9839012345']);
        $this->post(route('admin.login.otp.check'), ['code' => $this->sms->lastCode()])->assertRedirect(route('admin.password.edit'));
        $this->get(route('admin.password.edit'))->assertOk()->assertDontSee('name="current_password"', false);

        $this->put(route('admin.password.update'), ['password' => 'Brand-New-Pass-9!', 'password_confirmation' => 'Brand-New-Pass-9!'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertTrue(Hash::check('Brand-New-Pass-9!', $staff->fresh()->password));
        $this->assertFalse($staff->fresh()->must_change_password);
    }

    public function test_after_a_password_sign_in_staff_still_need_the_current_password(): void
    {
        $this->staffWithPhone(['password' => 'Staff-pass-123!']);
        $this->post(route('admin.login.store'), ['login' => '9839012345', 'password' => 'Staff-pass-123!']);

        $this->put(route('admin.password.update'), ['password' => 'Brand-New-Pass-9!', 'password_confirmation' => 'Brand-New-Pass-9!'])
            ->assertSessionHasErrors('current_password');
    }

    // ------------------------------------------------------------ seekers & employers

    public function test_seeker_replaces_a_forgotten_password_after_a_code_sign_in(): void
    {
        $this->seedReference();
        $user = $this->seeker(['phone' => '+919839012345', 'phone_verified_at' => now(), 'password' => 'Forgotten-123']);

        $this->post(route('login.phone'), ['phone' => '9839012345']);
        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()]);
        $this->get(route('profile.edit'))->assertOk()->assertSee(__('auth.otp_reset_hint'))->assertDontSee('name="current_password"', false);

        $this->put(route('profile.password'), ['password' => 'New-Password-456', 'password_confirmation' => 'New-Password-456'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('New-Password-456', $user->fresh()->password));

        // The proof is single-use: the next change needs the (new) current password.
        $this->put(route('profile.password'), ['password' => 'Another-Pass-789', 'password_confirmation' => 'Another-Pass-789'])
            ->assertSessionHasErrors('current_password', null, 'password');
    }

    public function test_after_a_password_sign_in_a_seeker_needs_the_current_password(): void
    {
        $this->seedReference();
        $this->seeker(['phone' => '+919839012345', 'phone_verified_at' => now(), 'password' => 'Known-Pass-123']);
        $this->post(route('login.email'), ['login' => '9839012345', 'password' => 'Known-Pass-123']);

        $this->put(route('profile.password'), ['password' => 'New-Password-456', 'password_confirmation' => 'New-Password-456'])
            ->assertSessionHasErrors('current_password', null, 'password');
    }

    public function test_a_new_number_can_sign_up_as_an_employer(): void
    {
        $this->seedReference();

        $this->post(route('login.phone'), ['phone' => '9839012345'])->assertRedirect(route('login.name'));
        $this->get(route('login.name'))->assertOk()->assertSee(__('ui.employer'));
        $this->post(route('login.name.store'), ['name' => 'Asha Verma', 'role' => 'employer'])->assertRedirect(route('login.otp.verify'));
        $this->get(route('login.otp.verify'))->assertSee(__('auth.employer_otp_note', ['name' => 'Asha Verma']));

        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()])
            ->assertRedirect(route('onboarding.show', ['role' => 'employer']));
        $user = User::where('phone', '+919839012345')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Asha Verma', $user->name);
        $this->assertNull($user->account_type); // becomes an employer only with organisation details

        $this->get(route('onboarding.show', ['role' => 'employer']))->assertOk()->assertSee("role: 'employer'", false);

        $this->post(route('onboarding.store'), [
            'role' => 'employer', 'name' => 'Asha Verma', 'organization_name' => 'Asha Clinic', 'contact_phone' => '+91 98390 12345',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($user->fresh()->isEmployer());
        $this->assertSame('unverified', $user->fresh()->employerProfile->verification_status);
    }

    public function test_an_employer_signs_in_with_a_code(): void
    {
        $this->seedReference();
        $employer = $this->employer();
        $employer->forceFill(['phone' => '+919839012345', 'phone_verified_at' => now()])->save();

        $this->post(route('login.phone'), ['phone' => '9839012345'])->assertRedirect(route('login.otp.verify'));
        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($employer);
    }

    public function test_the_name_step_rejects_an_unknown_role(): void
    {
        $this->post(route('login.phone'), ['phone' => '9839012345']);
        $this->post(route('login.name.store'), ['name' => 'Asha', 'role' => 'staff'])->assertSessionHasErrors('role');
        $this->assertCount(0, $this->sms->sent);
    }

    // ------------------------------------------------------------ staff management

    public function test_staff_can_be_created_with_only_a_mobile_number(): void
    {
        $this->seedReference();
        $admin = $this->staff();
        $roleId = Role::where('name', Role::SUPER_ADMIN)->value('id');

        $this->actingAs($admin)->withSession(['admin_last_activity' => time()])
            ->post(route('admin.staff.store'), ['name' => 'Ravi', 'phone' => '98390 12345', 'roles' => [$roleId]])
            ->assertRedirect();
        $member = User::where('phone', '+919839012345')->firstOrFail();
        $this->assertTrue($member->isStaff());
        $this->assertNull($member->email);

        $this->actingAs($admin)->withSession(['admin_last_activity' => time()])
            ->post(route('admin.staff.store'), ['name' => 'Nobody', 'roles' => [$roleId]])
            ->assertSessionHasErrors(['email', 'phone']);
    }

    public function test_changing_a_staff_phone_resets_its_verification(): void
    {
        $this->seedReference();
        $admin = $this->staff();
        $member = $this->staffWithPhone(['phone_verified_at' => now()]);

        $this->actingAs($admin)->withSession(['admin_last_activity' => time()])
            ->put(route('admin.staff.update', $member), [
                'name' => $member->name, 'phone' => '9839099999', 'status' => 'active',
                'roles' => $member->roles->pluck('id')->all(),
            ])->assertRedirect();

        $this->assertSame('+919839099999', $member->fresh()->phone);
        $this->assertNull($member->fresh()->phone_verified_at);
    }

    public function test_create_admin_command_accepts_a_phone(): void
    {
        $this->artisan('mdjob:create-admin', ['--phone' => '9839012345', '--name' => 'Ops', '--generate' => true, '--no-interaction' => true])
            ->assertSuccessful();
        $admin = User::where('phone', '+919839012345')->firstOrFail();
        $this->assertTrue($admin->isStaff());
        $this->assertTrue($admin->must_change_password);

        $this->artisan('mdjob:create-admin', ['--phone' => '12', '--generate' => true, '--no-interaction' => true])->assertFailed();
    }

    // ------------------------------------------------------------ seeders

    public function test_admin_seeder_works_with_only_a_phone(): void
    {
        config(['mdjob.admin.seed_email' => null, 'mdjob.admin.seed_phone' => '98390 12345', 'mdjob.admin.seed_password' => 'S3cret-pass!']);
        $this->seed(AdminAccountSeeder::class);

        $admin = User::where('phone', '+919839012345')->firstOrFail();
        $this->assertTrue($admin->isStaff());
        $this->assertTrue($admin->can('staff.manage'));

        $this->post(route('admin.login.otp.send'), ['phone' => '9839012345']);
        $this->post(route('admin.login.otp.check'), ['code' => $this->sms->lastCode()])->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_seeder_adds_a_phone_to_the_existing_admin(): void
    {
        config(['mdjob.admin.seed_email' => 'boss@example.test', 'mdjob.admin.seed_phone' => null, 'mdjob.admin.seed_password' => 'S3cret-pass!']);
        $this->seed(AdminAccountSeeder::class);
        config(['mdjob.admin.seed_phone' => '9839012345']);
        $this->seed(AdminAccountSeeder::class);

        $this->assertSame(1, User::where('account_type', User::STAFF)->count());
        $this->assertSame('+919839012345', User::where('email', 'boss@example.test')->value('phone'));
    }

    public function test_admin_seeder_never_promotes_a_public_phone_account(): void
    {
        $this->seedReference();
        $this->seeker(['phone' => '+919839012345']);
        config(['mdjob.admin.seed_email' => null, 'mdjob.admin.seed_phone' => '9839012345', 'mdjob.admin.seed_password' => 'S3cret-pass!']);

        $this->expectException(\RuntimeException::class);
        $this->seed(AdminAccountSeeder::class);
    }

    public function test_demo_accounts_seeder_creates_working_seeker_and_employer_logins(): void
    {
        $this->seedReference();
        config(['mdjob.demo_accounts' => [
            'password' => 'Demo-pass-2026', 'seeker_phone' => '9839012345', 'seeker_email' => null,
            'employer_phone' => null, 'employer_email' => 'employer@example.test',
        ]]);
        $this->seed(DemoAccountsSeeder::class);
        $this->seed(DemoAccountsSeeder::class); // idempotent

        $seeker = User::where('phone', '+919839012345')->firstOrFail();
        $employer = User::where('email', 'employer@example.test')->firstOrFail();
        $this->assertTrue($seeker->isSeeker() && $seeker->is_demo);
        $this->assertTrue($employer->isEmployer());
        $this->assertSame('unverified', $employer->employerProfile->verification_status);
        $this->assertSame(2, User::count() - User::where('account_type', User::STAFF)->count());

        $this->post(route('login.email'), ['login' => '9839012345', 'password' => 'Demo-pass-2026'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($seeker);
        $this->post(route('logout'));

        $this->post(route('login.email'), ['login' => 'employer@example.test', 'password' => 'Demo-pass-2026'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($employer);
    }

    public function test_demo_accounts_seeder_is_skipped_without_a_password_and_in_production(): void
    {
        config(['mdjob.demo_accounts' => ['password' => null, 'seeker_phone' => '9839012345']]);
        $this->seed(DemoAccountsSeeder::class);
        $this->assertSame(0, User::count());

        config(['mdjob.demo_accounts' => ['password' => 'Demo-pass-2026', 'seeker_phone' => '9839012345']]);
        $this->app->detectEnvironment(fn () => 'production');
        (new DemoAccountsSeeder)->run(); // direct call: db:seed would ask for confirmation in production
        $this->assertSame(0, User::count());
    }
}
