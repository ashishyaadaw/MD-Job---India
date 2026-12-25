<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleBoundaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_guests_are_sent_to_login_for_account_pages(): void
    {
        $job = $this->liveJob();
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->post(route('jobs.save', $job))->assertRedirect(route('login'));
        $this->get(route('employer.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_seekers_cannot_use_employer_routes(): void
    {
        $this->actingAs($this->seeker());
        $this->get(route('employer.dashboard'))->assertForbidden();
        $this->get(route('employer.jobs.create'))->assertForbidden();
        $this->get(route('employer.posts.create'))->assertForbidden();
    }

    public function test_employers_cannot_save_or_apply(): void
    {
        $job = $this->liveJob();
        $this->actingAs($this->employer());
        $this->post(route('jobs.save', $job))->assertForbidden();
        $this->get(route('jobs.apply.create', $job))->assertForbidden();
        $this->post(route('jobs.apply.store', $job))->assertForbidden();
    }

    public function test_public_accounts_cannot_reach_admin(): void
    {
        $this->actingAs($this->seeker())->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->employer('verified'))->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_onboarding_cannot_create_staff_or_verified_accounts(): void
    {
        $user = User::factory()->phoneOnly()->create(['name' => '']);
        $this->actingAs($user)->post(route('onboarding.store'), ['role' => 'staff', 'name' => 'X'])->assertSessionHasErrors('role');
        $this->assertNull($user->fresh()->account_type);

        $this->post(route('onboarding.store'), [
            'role' => 'employer', 'name' => 'Owner', 'organization_name' => 'Acme Pvt Ltd', 'contact_phone' => '+91 98390 12345',
            'licence_number' => 'B-0918/DEL/PER/1000+/5/8842/2019', 'verification_status' => 'verified', 'account_type' => 'staff',
        ])->assertRedirect();
        $user->refresh();
        $this->assertSame('employer', $user->account_type);
        // Entering a licence number never confers verified status.
        $this->assertSame('unverified', $user->employerProfile->verification_status);
        $this->assertFalse($user->isVerifiedEmployer());
    }

    public function test_account_type_cannot_be_changed_twice_through_onboarding(): void
    {
        $seeker = $this->seeker();
        $this->actingAs($seeker)->post(route('onboarding.store'), ['role' => 'employer', 'name' => 'X', 'organization_name' => 'Y', 'contact_phone' => '9839012345']);
        $this->assertSame('seeker', $seeker->fresh()->account_type);
    }

    public function test_profile_update_ignores_privileged_fields(): void
    {
        $seeker = $this->seeker();
        $this->actingAs($seeker)->put(route('profile.update'), [
            'name' => 'New Name', 'locale' => 'hi',
            'account_type' => 'staff', 'status' => 'active', 'email_verified_at' => now(), 'must_change_password' => 1,
        ])->assertRedirect(route('profile.edit'));
        $seeker->refresh();
        $this->assertSame('New Name', $seeker->name);
        $this->assertSame('seeker', $seeker->account_type);
        $this->assertTrue($seeker->roles()->doesntExist());
    }

    public function test_employer_profile_update_cannot_self_verify(): void
    {
        $employer = $this->employer();
        $this->actingAs($employer)->put(route('employer.profile.update'), [
            'organization_name' => ['en' => 'Acme'], 'contact_phone' => '9839012345',
            'verification_status' => 'verified', 'verified_licence_number' => 'X-1',
        ])->assertRedirect();
        $profile = $employer->employerProfile->fresh();
        $this->assertSame('unverified', $profile->verification_status);
        $this->assertNull($profile->verified_licence_number);
    }

    public function test_suspended_users_are_signed_out(): void
    {
        $user = $this->seeker();
        $user->forceFill(['status' => 'suspended'])->save();
        $this->actingAs($user)->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
