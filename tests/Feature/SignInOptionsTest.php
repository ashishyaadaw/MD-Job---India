<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SignInOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_starts_with_the_phone_and_offers_password_login_below(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee(route('login.phone'), false)
            ->assertSee(__('auth.have_account_login'))
            ->assertDontSee('name="password"', false);

        $this->get(route('login', ['method' => 'password']))->assertOk()
            ->assertSee(__('auth.phone_or_email'))
            ->assertSee('name="password"', false)
            ->assertSee(__('auth.login_with_otp'));
    }

    public function test_a_registered_number_gets_a_code_straight_away(): void
    {
        $this->seedReference();
        $user = $this->seeker();
        $user->forceFill(['phone' => '+919839012345', 'phone_verified_at' => now()])->save();

        $this->post(route('login.phone'), ['phone' => '98390 12345'])->assertRedirect(route('login.otp.verify'));
        $this->assertCount(1, $this->sms->sent);
        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_new_number_is_asked_for_a_name_then_verified_and_signed_in(): void
    {
        $this->post(route('login.phone'), ['phone' => '9839012345'])->assertRedirect(route('login.name'));
        $this->assertSame([], $this->sms->sent, 'No code before the name is given.');
        $this->get(route('login.name'))->assertOk()->assertSee('+91');

        $this->post(route('login.name.store'), ['name' => ''])->assertSessionHasErrors('name');
        $this->post(route('login.name.store'), ['name' => 'Sunita Devi'])->assertRedirect(route('login.otp.verify'));
        $this->get(route('login.otp.verify'))->assertSee('Sunita Devi');
        $this->assertSame(0, User::count());

        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()])->assertRedirect(route('home'));
        $user = User::firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Sunita Devi', $user->name);
        $this->assertSame(User::SEEKER, $user->account_type);
        $this->assertNull($user->email, 'No placeholder email is invented.');
        $this->assertNull($user->password);
    }

    public function test_the_name_step_needs_the_phone_step_first(): void
    {
        $this->get(route('login.name'))->assertRedirect(route('login'));
        $this->post(route('login.name.store'), ['name' => 'X Y'])->assertRedirect(route('login'));
        $this->assertSame([], $this->sms->sent);
    }

    public function test_phone_lookups_are_rate_limited_per_ip(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('login.phone'), ['phone' => '98390000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        }
        $this->post(route('login.phone'), ['phone' => '9839000099'])->assertStatus(429);
    }

    public function test_user_can_add_change_and_remove_their_email(): void
    {
        Notification::fake();
        $this->post(route('login.phone'), ['phone' => '9839012345']);
        $this->post(route('login.name.store'), ['name' => 'Sunita Devi']);
        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()]);
        $user = User::firstOrFail();

        $this->get(route('profile.edit'))->assertOk()->assertSee(__('auth.email_add_hint'));
        $this->put(route('profile.update'), ['name' => 'Sunita Devi', 'locale' => 'en', 'email' => ' Sunita@Example.com '])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', __('auth.email_updated_verify', ['email' => 'sunita@example.com']));
        $user->refresh();
        $this->assertSame('sunita@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);

        // Taken addresses are refused.
        $this->seedReference();
        $this->seeker(['email' => 'taken@example.com']);
        $this->put(route('profile.update'), ['name' => 'Sunita Devi', 'locale' => 'en', 'email' => 'taken@example.com'])->assertSessionHasErrors('email');

        // A phone account may remove its email.
        $this->put(route('profile.update'), ['name' => 'Sunita Devi', 'locale' => 'en', 'email' => ''])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->email);
    }

    public function test_an_email_only_account_must_keep_an_email(): void
    {
        $this->seedReference();
        $user = $this->seeker(['email' => 'only@example.com', 'phone' => null]);
        $this->actingAs($user)->put(route('profile.update'), ['name' => 'X', 'locale' => 'en', 'email' => ''])->assertSessionHasErrors('email');
        $this->assertSame('only@example.com', $user->fresh()->email);
    }

    public function test_quick_start_with_name_and_phone_creates_a_seeker_after_otp(): void
    {
        $this->post(route('login.otp.send'), ['mode' => 'quick', 'name' => 'Ravi Kumar', 'phone' => '98390 12345'])
            ->assertRedirect(route('login.otp.verify'));
        $this->get(route('login.otp.verify'))->assertSee('Ravi Kumar');

        // Nothing is created before the number is proven.
        $this->assertSame(0, User::count());

        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()])
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', __('auth.quick_welcome', ['name' => 'Ravi Kumar']));

        $user = User::where('phone', '+919839012345')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Ravi Kumar', $user->name);
        $this->assertSame(User::SEEKER, $user->account_type);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertNotNull($user->seekerProfile);
        $this->assertFalse($user->needsOnboarding());
        $this->get(route('profile.show'))->assertOk();
    }

    public function test_quick_start_requires_a_name(): void
    {
        $this->post(route('login.otp.send'), ['mode' => 'quick', 'phone' => '9839012345'])->assertSessionHasErrors('name');
        $this->post(route('login.otp.send'), ['mode' => 'quick', 'name' => '<b>x</b>', 'phone' => '9839012345'])->assertSessionHasErrors('name');
        $this->assertSame([], $this->sms->sent);
    }

    public function test_quick_start_for_an_existing_number_only_signs_in(): void
    {
        $this->seedReference();
        $employer = $this->employer();
        $employer->forceFill(['phone' => '+919839012345', 'phone_verified_at' => now()])->save();
        $name = $employer->name;

        $this->post(route('login.otp.send'), ['mode' => 'quick', 'name' => 'Someone Else', 'phone' => '9839012345']);
        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()])->assertRedirect();

        $employer->refresh();
        $this->assertAuthenticatedAs($employer);
        $this->assertSame(User::EMPLOYER, $employer->account_type, 'Quick start never changes an existing role.');
        $this->assertSame($name, $employer->name);
    }

    public function test_plain_otp_sign_in_still_goes_to_onboarding_for_new_numbers(): void
    {
        $this->post(route('login.otp.send'), ['mode' => 'otp', 'phone' => '9839012345']);
        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()])->assertRedirect(route('onboarding.show'));
        $this->assertNull(User::firstOrFail()->account_type);
    }

    public function test_quick_start_name_does_not_carry_over_to_another_number(): void
    {
        $this->post(route('login.otp.send'), ['mode' => 'quick', 'name' => 'Ravi Kumar', 'phone' => '9839012345']);
        $this->travel(2)->minutes();
        $this->post(route('login.otp.send'), ['mode' => 'otp', 'phone' => '9839099999']);
        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()])->assertRedirect(route('onboarding.show'));
        $this->assertNull(User::where('phone', '+919839099999')->firstOrFail()->account_type);
    }

    public function test_password_sign_in_with_mobile_number(): void
    {
        $this->seedReference();
        $user = $this->seeker();
        $user->forceFill(['phone' => '+919839012345', 'phone_verified_at' => now(), 'password' => 'Mobile-pass-123'])->save();

        // Any common way of typing the number works.
        $this->post(route('login.email'), ['login' => '098390 12345', 'password' => 'Mobile-pass-123'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_sign_in_with_email_through_the_combined_field(): void
    {
        $this->seedReference();
        $user = $this->seeker();
        $user->forceFill(['email' => 'ravi@example.com', 'email_verified_at' => now(), 'password' => 'Email-pass-123'])->save();

        $this->post(route('login.email'), ['login' => 'Ravi@Example.com', 'password' => 'Email-pass-123'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_sign_in_failures_are_generic(): void
    {
        $this->seedReference();
        $phoneOnly = $this->seeker();
        $phoneOnly->forceFill(['phone' => '+919839012345', 'phone_verified_at' => now(), 'password' => null])->save();

        // OTP-only account (no password), wrong password, unknown number: same message.
        foreach ([['9839012345', 'anything-123'], ['9839000000', 'anything-123']] as [$login, $password]) {
            $this->post(route('login.email'), ['login' => $login, 'password' => $password])
                ->assertSessionHasErrors(['login' => __('auth.failed')]);
        }
        $this->post(route('login.email'), ['login' => 'not a number', 'password' => 'x'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_staff_can_use_the_public_password_form_with_a_phone(): void
    {
        $this->seedReference();
        $staff = $this->staff();
        $staff->forceFill(['phone' => '+919839012345', 'password' => 'Staff-pass-123!'])->save();

        $this->post(route('login.email'), ['login' => '9839012345', 'password' => 'Staff-pass-123!'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($staff);
    }

    public function test_suspended_staff_cannot_use_the_public_password_form(): void
    {
        $this->seedReference();
        $staff = $this->staff();
        $staff->forceFill(['phone' => '+919839012345', 'password' => 'Staff-pass-123!', 'status' => 'suspended'])->save();

        $this->post(route('login.email'), ['login' => '9839012345', 'password' => 'Staff-pass-123!'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_password_guessing_on_a_mobile_number_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.email'), ['login' => '98390 12345', 'password' => 'wrong-'.$i]);
        }
        // A different spelling of the same number shares the bucket.
        $this->post(route('login.email'), ['login' => '+919839012345', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_otp_user_can_set_a_password_then_sign_in_with_it(): void
    {
        $this->post(route('login.otp.send'), ['mode' => 'quick', 'name' => 'Ravi Kumar', 'phone' => '9839012345']);
        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()]);
        $user = User::firstOrFail();
        $this->assertNull($user->password);

        $this->get(route('profile.edit'))->assertOk()->assertSee(__('auth.set_password'));
        $this->put(route('profile.password'), ['password' => 'Short1', 'password_confirmation' => 'Short1'])
            ->assertSessionHasErrors('password', null, 'password');
        $this->put(route('profile.password'), ['password' => 'Ravi-pass-2026', 'password_confirmation' => 'Ravi-pass-2026'])
            ->assertRedirect(route('profile.edit'))->assertSessionHas('status', __('auth.password_set'));
        $this->assertTrue(Hash::check('Ravi-pass-2026', $user->fresh()->password));

        $this->post(route('logout'));
        $this->post(route('login.email'), ['login' => '9839012345', 'password' => 'Ravi-pass-2026'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_changing_a_password_needs_the_current_one(): void
    {
        $this->seedReference();
        $user = $this->seeker();
        $user->forceFill(['password' => 'Old-pass-12345'])->save();

        $this->actingAs($user)->put(route('profile.password'), ['current_password' => 'wrong', 'password' => 'New-pass-12345', 'password_confirmation' => 'New-pass-12345'])
            ->assertSessionHasErrors('current_password', null, 'password');
        $this->assertTrue(Hash::check('Old-pass-12345', $user->fresh()->password));

        $this->actingAs($user)->put(route('profile.password'), ['current_password' => 'Old-pass-12345', 'password' => 'New-pass-12345', 'password_confirmation' => 'New-pass-12345'])
            ->assertSessionHas('status', __('auth.password_changed'));
        $this->assertTrue(Hash::check('New-pass-12345', $user->fresh()->password));
    }
}
