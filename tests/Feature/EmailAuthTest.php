<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_requires_onboarding_then_email_verification(): void
    {
        Notification::fake();
        $this->post(route('register.store'), [
            'name' => 'Asha Verma', 'email' => 'Asha@Example.com',
            'password' => 'Correct-Horse-42', 'password_confirmation' => 'Correct-Horse-42',
        ])->assertRedirect(route('onboarding.show'));

        $user = User::where('email', 'asha@example.com')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->post(route('onboarding.store'), ['role' => 'seeker', 'name' => 'Asha Verma'])
            ->assertRedirect(route('verification.notice'));
        // Unverified accounts cannot use account features yet.
        $this->get(route('profile.edit'))->assertRedirect(route('verification.notice'));
    }

    public function test_login_with_wrong_password_fails_generically(): void
    {
        User::factory()->seeker()->create(['email' => 'a@example.com']);
        $this->post(route('login.email'), ['email' => 'a@example.com', 'password' => 'nope-nope-nope'])->assertSessionHasErrors('email');
        $this->post(route('login.email'), ['email' => 'missing@example.com', 'password' => 'nope-nope-nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_staff_signing_in_on_the_public_form_land_in_admin_without_remember_me(): void
    {
        $this->seedReference();
        $staff = $this->staff();
        $this->post(route('login.email'), ['email' => $staff->email, 'password' => 'Password-123', 'remember' => '1'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());
        $this->assertAuthenticatedAs($staff);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.login', 'actor_id' => $staff->id]);
    }

    public function test_registering_an_existing_email_does_not_reveal_it(): void
    {
        User::factory()->seeker()->create(['email' => 'taken@example.com']);
        $this->post(route('register.store'), [
            'name' => 'X Y', 'email' => 'taken@example.com',
            'password' => 'Correct-Horse-42', 'password_confirmation' => 'Correct-Horse-42',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertGuest();
        $this->assertSame(1, User::where('email', 'taken@example.com')->count());
    }
}
