<?php

namespace Tests\Feature;

use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneOtpAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_number_gets_code_and_is_sent_to_onboarding(): void
    {
        $this->post(route('login.otp.send'), ['phone' => '98390 12345'])->assertRedirect(route('login.otp.verify'));
        $code = $this->sms->lastCode();
        $this->assertNotNull($code);
        $this->assertSame('+919839012345', $this->sms->sent[0]['to']);

        // The code is stored only as an HMAC.
        $challenge = OtpChallenge::first();
        $this->assertNotSame($code, $challenge->code_hash);
        $this->assertStringNotContainsString($code, json_encode($challenge->getAttributes()));

        $this->post(route('login.otp.check'), ['code' => $code])->assertRedirect(route('onboarding.show'));
        $this->assertAuthenticated();
        $user = User::where('phone', '+919839012345')->first();
        $this->assertNotNull($user->phone_verified_at);
        $this->assertNull($user->account_type);
    }

    public function test_wrong_code_is_rejected_and_attempts_are_limited(): void
    {
        $this->post(route('login.otp.send'), ['phone' => '9839012345']);
        $code = $this->sms->lastCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < config('mdjob.otp.max_attempts'); $i++) {
            $this->post(route('login.otp.check'), ['code' => $wrong])->assertSessionHasErrors('code');
        }
        // Even the right code no longer works after too many failures.
        $this->post(route('login.otp.check'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_there_is_no_universal_code(): void
    {
        $this->post(route('login.otp.send'), ['phone' => '9839012345']);
        $real = $this->sms->lastCode();
        foreach (['123456', '000000', '111111', '999999'] as $guess) {
            if ($guess === $real) {
                continue;
            }
            $this->post(route('login.otp.check'), ['code' => $guess])->assertSessionHasErrors('code');
        }
        $this->assertGuest();
    }

    public function test_expired_code_is_rejected(): void
    {
        $this->post(route('login.otp.send'), ['phone' => '9839012345']);
        $code = $this->sms->lastCode();
        $this->travel(config('mdjob.otp.ttl_minutes') + 1)->minutes();
        $this->post(route('login.otp.check'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_resend_cooldown_is_enforced(): void
    {
        $this->post(route('login.otp.send'), ['phone' => '9839012345']);
        $this->post(route('login.otp.send'), ['phone' => '9839012345']);
        $this->assertCount(1, $this->sms->sent);
    }

    public function test_phone_sign_in_fails_closed_without_an_sms_provider(): void
    {
        $this->sms->enabled = false;
        $this->post(route('login.otp.send'), ['phone' => '9839012345'])->assertSessionHasErrors('phone');
        $this->assertCount(0, $this->sms->sent);
        $this->assertDatabaseCount('otp_challenges', 0);
    }

    public function test_invalid_numbers_are_rejected(): void
    {
        $this->post(route('login.otp.send'), ['phone' => '12345'])->assertSessionHasErrors('phone');
        $this->post(route('login.otp.send'), ['phone' => '5839012345'])->assertSessionHasErrors('phone');
        $this->assertCount(0, $this->sms->sent);
    }

    public function test_staff_can_use_public_phone_login_and_land_in_admin(): void
    {
        $this->seedReference();
        $staff = $this->staff();
        $staff->forceFill(['phone' => '+919839012345', 'phone_verified_at' => now()])->save();

        $this->post(route('login.phone'), ['phone' => '9839012345'])->assertRedirect(route('login.otp.verify'));
        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($staff);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_roleless_staff_cannot_sign_in_by_code(): void
    {
        $this->seedReference();
        $staff = $this->staff();
        $staff->roles()->detach();
        $staff->forceFill(['phone' => '+919839012345', 'phone_verified_at' => now()])->save();

        $this->post(route('login.otp.send'), ['phone' => '9839012345']);
        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()])
            ->assertRedirect(route('login'))->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_suspended_user_cannot_sign_in(): void
    {
        User::factory()->seeker()->phoneOnly()->suspended()->create(['phone' => '+919839012345']);
        $this->post(route('login.otp.send'), ['phone' => '9839012345']);
        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()]);
        $this->assertGuest();
    }
}
