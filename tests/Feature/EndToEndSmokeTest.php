<?php

namespace Tests\Feature;

use App\Livewire\CvMatcher;
use App\Livewire\VerifierLookup;
use App\Models\Application;
use App\Models\Category;
use App\Models\JobListing;
use App\Models\Post;
use App\Models\User;
use App\Models\VerificationRecord;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Guest → seeker signs up with OTP, resumes a save, applies → employer signs up
 * with email, verifies, posts a listing and reviews applicants → admin moderates
 * and manages verification data.
 */
class EndToEndSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_marketplace_flow(): void
    {
        Notification::fake();
        $this->seed(DatabaseSeeder::class); // reference + demo content
        $demoJob = JobListing::where('reference', 'J-1001')->firstOrFail();

        // 1. Guest browses, tries to save a job, and is asked to sign in (intent kept server-side).
        $this->get('/')->assertOk()->assertSee(__('ui.sample'));
        $this->get(route('jobs.show', $demoJob))->assertOk();
        $this->post(route('intent.store'), ['type' => 'save_job', 'id' => $demoJob->id])->assertRedirect(route('login'));

        // 2. Seeker verifies a phone number, onboards, and the save is resumed.
        $this->post(route('login.otp.send'), ['phone' => '+91 98390 55555'])->assertRedirect(route('login.otp.verify'));
        $this->post(route('login.otp.check'), ['code' => $this->sms->lastCode()])->assertRedirect(route('onboarding.show'));
        $this->post(route('onboarding.store'), ['role' => 'seeker', 'name' => 'Ravi Kumar', 'city' => 'Lucknow'])
            ->assertRedirect(route('jobs.show', $demoJob));
        $seeker = User::where('phone', '+919839055555')->firstOrFail();
        $this->assertTrue($seeker->savedJobs()->whereKey($demoJob->id)->exists());

        // 3. Seeker adds skills, runs CV matching and applies.
        Livewire::actingAs($seeker)->test(CvMatcher::class)
            ->set('draft', 'Mathematics')->call('addSkill')->call('run')->assertSee($demoJob->title->get('en'));
        $this->post(route('jobs.apply.store', $demoJob), ['cover_note' => 'Five years teaching.'])->assertRedirect();
        $this->assertDatabaseHas('applications', ['job_listing_id' => $demoJob->id, 'user_id' => $seeker->id, 'status' => 'submitted']);
        $this->get(route('profile.show', ['tab' => 'applications']))->assertOk()->assertSee($demoJob->title->get('en'));
        $this->post(route('logout'));
        Auth::forgetGuards();

        // 4. Employer registers with email, verifies it, and onboards.
        $this->post(route('register.store'), [
            'name' => 'Meera Shah', 'email' => 'hr@acme.test', 'password' => 'Acme-Hiring-2026', 'password_confirmation' => 'Acme-Hiring-2026',
        ])->assertRedirect(route('onboarding.show'));
        $this->post(route('onboarding.store'), [
            'role' => 'employer', 'name' => 'Meera Shah', 'organization_name' => 'Acme Retail Pvt Ltd', 'contact_phone' => '+91 98390 66666',
        ])->assertRedirect(route('verification.notice'));
        $employer = User::where('email', 'hr@acme.test')->firstOrFail();
        Notification::assertSentTo($employer, VerifyEmail::class);
        $verifyUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), ['id' => $employer->id, 'hash' => sha1($employer->email)]);
        $this->get($verifyUrl)->assertRedirect();
        $this->assertNotNull($employer->fresh()->email_verified_at);

        // 5. Employer creates a listing; it waits for review.
        $this->get(route('employer.jobs.create'))->assertOk();
        $this->post(route('employer.jobs.store'), [
            'title' => ['en' => 'Store Cashier', 'hi' => 'स्टोर कैशियर'], 'description' => ['en' => 'Billing and cash handling.'],
            'city' => ['en' => 'Lucknow'], 'state' => ['en' => 'Uttar Pradesh'], 'salary_label' => ['en' => '₹18,000 / month'],
            'salary_min_monthly' => 18000, 'salary_max_monthly' => 18000, 'category_id' => Category::where('key', 'sales')->value('id'),
            'employment_type' => 'full_time', 'country_code' => 'IN', 'scopes' => ['local'], 'vacancies' => 3, 'apply_mode' => 'online',
            'contact_phone' => '+91 98390 66666', 'skills' => 'Billing, Cash handling', 'action' => 'submit',
        ])->assertRedirect(route('employer.dashboard'));
        $listing = JobListing::where('employer_id', $employer->id)->firstOrFail();
        $this->assertSame('pending', $listing->status);
        $this->post(route('employer.posts.store'), ['kind' => 'text', 'source_lang' => 'en', 'role' => 'Store Cashier', 'openings' => 3, 'body_html' => '<p>Walk in this week.</p>', 'job_listing_id' => $listing->id])->assertRedirect();
        $post = Post::where('user_id', $employer->id)->firstOrFail();
        $this->post(route('logout'));
        Auth::forgetGuards();

        // 6. Admin (created by the CLI command, forced to rotate the password) moderates.
        $this->artisan('mdjob:create-admin', ['email' => 'admin@mdjob.test', '--name' => 'Ops', '--generate' => true, '--no-interaction' => true])->assertSuccessful();
        $admin = User::where('email', 'admin@mdjob.test')->firstOrFail();
        $admin->forceFill(['password' => 'Temp-Pass-1234!'])->save();
        $this->post(route('admin.login.store'), ['email' => 'admin@mdjob.test', 'password' => 'Temp-Pass-1234!'])->assertRedirect(route('admin.password.edit'));
        $this->put(route('admin.password.update'), ['current_password' => 'Temp-Pass-1234!', 'password' => 'Rotated-Pass-5678!', 'password_confirmation' => 'Rotated-Pass-5678!'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Jobs awaiting review');
        $this->post(route('admin.jobs.approve', $listing))->assertRedirect();
        $this->post(route('admin.posts.moderate', $post->id), ['decision' => 'approved'])->assertRedirect();
        $this->post(route('admin.verification-records.store'), [
            'reference' => 'GST-09ABCDE1234F1Z5', 'kind' => 'employer', 'subject_name' => ['en' => 'Acme Retail Pvt Ltd'],
            'status' => 'verified', 'is_published' => '1',
        ])->assertRedirect();
        $this->post(route('admin.employers.status', $employer->employerProfile), ['status' => 'verified', 'note' => 'GST checked'])->assertRedirect();
        $this->assertTrue($listing->fresh()->isLive());
        $this->assertSame('published', $post->fresh()->status);
        $this->assertTrue($employer->fresh()->isVerifiedEmployer());
        $this->post(route('admin.logout'));
        Auth::forgetGuards();

        // 7. The public sees the approved listing and verifier record; the seeker applies.
        Livewire::test(VerifierLookup::class)->set('reference', 'gst-09abcde1234f1z5')->call('check')->assertSee('Acme Retail Pvt Ltd');
        $this->get(route('jobs.show', $listing))->assertOk()->assertSee('Store Cashier')->assertSee(__('ui.verifiedEmployer'));
        $this->actingAs($seeker)->post(route('jobs.apply.store', $listing), ['cover_note' => 'Available immediately'])->assertRedirect();
        $application = Application::where('job_listing_id', $listing->id)->firstOrFail();
        Auth::forgetGuards();

        // 8. The employer reviews the applicant and shortlists them.
        $this->actingAs($employer->fresh())->get(route('employer.jobs.applications', $listing))->assertOk()->assertSee('Ravi Kumar');
        $this->get(route('employer.applications.show', $application))->assertOk()->assertSee('Available immediately');
        $this->patch(route('employer.applications.status', $application), ['status' => 'shortlisted'])->assertRedirect();
        Auth::forgetGuards();

        // 9. The seeker sees the new status.
        $this->actingAs($seeker)->get(route('applications.show', $application))->assertOk()->assertSee(__('ui.status_shortlisted'));
        $this->assertSame(['submitted', 'viewed', 'shortlisted'], $application->history()->pluck('to_status')->all());
        $this->assertTrue(VerificationRecord::where('reference_normalized', 'GST-09ABCDE1234F1Z5')->exists());
    }
}
