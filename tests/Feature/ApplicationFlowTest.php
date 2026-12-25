<?php

namespace Tests\Feature;

use App\Livewire\SaveButton;
use App\Models\Application;
use App\Services\ApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class ApplicationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_seeker_applies_once_only(): void
    {
        $job = $this->liveJob();
        $seeker = $this->seeker();

        $this->actingAs($seeker)->post(route('jobs.apply.store', $job), ['cover_note' => 'Hello'])->assertRedirect();
        $this->post(route('jobs.apply.store', $job), ['cover_note' => 'Again'])->assertRedirect();
        $this->assertSame(1, Application::count());
        $this->assertSame('Hello', Application::first()->cover_note);

        // The service is idempotent too (covers the race path).
        $result = app(ApplicationService::class)->apply($seeker, $job, null, false);
        $this->assertFalse($result['created']);
        $this->assertSame(1, Application::count());
    }

    public function test_walkin_jobs_record_interest_not_an_application(): void
    {
        $job = $this->liveJob(null, ['apply_mode' => 'walkin', 'walkin_details' => 'Mon 10am']);
        $this->actingAs($this->seeker())->post(route('jobs.apply.store', $job));
        $this->assertSame('interest', Application::first()->type);
    }

    public function test_cannot_apply_to_jobs_that_are_not_live(): void
    {
        $job = $this->liveJob(null, ['status' => 'closed']);
        $this->actingAs($this->seeker())->post(route('jobs.apply.store', $job))->assertForbidden();
        $this->assertSame(0, Application::count());
    }

    public function test_unverified_identity_cannot_apply(): void
    {
        $job = $this->liveJob();
        $seeker = $this->seeker(['email_verified_at' => null]);
        $this->actingAs($seeker)->post(route('jobs.apply.store', $job))->assertRedirect(route('verification.notice'));
        $this->assertSame(0, Application::count());
    }

    public function test_withdraw_and_ownership(): void
    {
        $job = $this->liveJob();
        $seeker = $this->seeker();
        $other = $this->seeker();
        $this->actingAs($seeker)->post(route('jobs.apply.store', $job));
        $application = Application::first();

        $this->actingAs($other)->get(route('applications.show', $application))->assertNotFound();
        $this->actingAs($other)->post(route('applications.withdraw', $application))->assertNotFound();

        $this->actingAs($seeker)->post(route('applications.withdraw', $application))->assertRedirect();
        $this->assertSame('withdrawn', $application->fresh()->status);
    }

    public function test_employer_reviews_only_own_applications(): void
    {
        $owner = $this->employer();
        $job = $this->liveJob($owner);
        $this->actingAs($this->seeker())->post(route('jobs.apply.store', $job));
        $application = Application::first();

        $this->actingAs($this->employer())->get(route('employer.applications.show', $application))->assertNotFound();
        $this->actingAs($this->employer())->get(route('employer.jobs.applications', $job))->assertForbidden();

        $this->actingAs($owner)->get(route('employer.applications.show', $application))->assertOk();
        $this->assertSame('viewed', $application->fresh()->status);

        $this->patch(route('employer.applications.status', $application), ['status' => 'shortlisted'])->assertRedirect();
        $this->assertSame('shortlisted', $application->fresh()->status);
        $this->patch(route('employer.applications.status', $application), ['status' => 'submitted'])->assertSessionHasErrors('status');
        $this->assertSame(3, $application->history()->count());
    }

    public function test_save_toggle_only_touches_own_list(): void
    {
        $job = $this->liveJob();
        $a = $this->seeker();
        $b = $this->seeker();

        $this->actingAs($a)->post(route('jobs.save', $job));
        $this->assertTrue($a->savedJobs()->whereKey($job->id)->exists());
        $this->actingAs($b)->post(route('jobs.save', $job));
        $this->assertTrue($a->savedJobs()->whereKey($job->id)->exists(), 'B cannot unsave for A');
        $this->assertTrue($b->savedJobs()->whereKey($job->id)->exists());
    }

    public function test_livewire_save_button_cannot_retarget_and_guest_is_sent_to_login(): void
    {
        $job = $this->liveJob();
        Livewire::test(SaveButton::class, ['type' => 'job', 'targetId' => $job->id])
            ->call('toggle')->assertRedirect(route('login'));
        $this->assertSame(['type' => 'save_job', 'id' => $job->id], array_intersect_key(session('pending_action'), ['type' => 1, 'id' => 1]));

        $seeker = $this->seeker();
        $component = Livewire::actingAs($seeker)->test(SaveButton::class, ['type' => 'job', 'targetId' => $job->id]);
        $component->call('toggle')->assertSet('saved', true);
        $this->assertTrue($seeker->savedJobs()->whereKey($job->id)->exists());

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $component->set('targetId', 999);
    }
}
