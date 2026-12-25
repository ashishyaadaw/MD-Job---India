<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\JobListing;
use App\Services\JobListingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployerListingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'title' => ['en' => 'Office Accountant', 'hi' => 'कार्यालय लेखाकार'],
            'description' => ['en' => 'Maintain books in Tally.'],
            'city' => ['en' => 'Lucknow'], 'state' => ['en' => 'Uttar Pradesh'],
            'salary_label' => ['en' => '₹22,000 / month'], 'salary_min_monthly' => 22000, 'salary_max_monthly' => 22000,
            'category_id' => Category::where('key', 'sales')->value('id'), 'employment_type' => 'full_time',
            'country_code' => 'IN', 'scopes' => ['local'], 'vacancies' => 2, 'apply_mode' => 'online',
            'contact_phone' => '+91 98390 12345', 'skills' => 'Tally, GST, tally', 'action' => 'submit',
        ], $overrides);
    }

    public function test_new_listing_goes_to_review_with_derived_scopes_and_skills(): void
    {
        $employer = $this->employer();
        $this->actingAs($employer)->post(route('employer.jobs.store'), $this->form())->assertRedirect(route('employer.dashboard'));

        $job = JobListing::firstOrFail();
        $this->assertSame('pending', $job->status);
        $this->assertSame(['local'], $job->scopeKeys());
        $this->assertSame(['Tally', 'GST'], $job->skills->map(fn ($s) => $s->name->get('en'))->all());
        $this->assertFalse($job->isLive());
        $this->assertSame('कार्यालय लेखाकार', $job->title->get('hi'));
    }

    public function test_abroad_listing_gets_country_scope_and_no_inr_salary(): void
    {
        $this->actingAs($this->employer())->post(route('employer.jobs.store'), $this->form(['country_code' => 'AE', 'scopes' => ['local', 'national']]));
        $job = JobListing::firstOrFail();
        $this->assertSame(['country'], $job->scopeKeys());
        $this->assertNull($job->salary_min_monthly);
    }

    public function test_client_cannot_inject_status_or_centre_scope(): void
    {
        $this->actingAs($this->employer())->post(route('employer.jobs.store'), $this->form([
            'status' => 'approved', 'scopes' => ['local', 'centre', 'country'], 'is_demo' => 1, 'licence_supported' => 1,
        ]))->assertSessionHasErrors('scopes.1');
        $this->assertSame(0, JobListing::count());
    }

    public function test_material_edit_of_live_listing_returns_it_to_review(): void
    {
        $employer = $this->employer();
        $this->actingAs($employer)->post(route('employer.jobs.store'), $this->form());
        $job = JobListing::firstOrFail();
        app(JobListingService::class)->approve($job, $this->staff(), null);
        $this->assertTrue($job->fresh()->isLive());

        $this->put(route('employer.jobs.update', $job), $this->form(['vacancies' => 5]))->assertRedirect();
        $this->assertSame('approved', $job->fresh()->status, 'non-material edit keeps it live');
        $this->assertSame(5, $job->fresh()->vacancies);

        $this->put(route('employer.jobs.update', $job), $this->form(['title' => ['en' => 'Changed title']]));
        $this->assertSame('pending', $job->fresh()->status);
    }

    public function test_employer_cannot_edit_or_close_another_employers_listing(): void
    {
        $job = $this->liveJob();
        $other = $this->employer();
        $this->actingAs($other)->get(route('employer.jobs.edit', $job))->assertForbidden();
        $this->put(route('employer.jobs.update', $job), $this->form())->assertForbidden();
        $this->post(route('employer.jobs.close', $job))->assertForbidden();
        $this->assertSame('approved', $job->fresh()->status);
    }

    public function test_employer_dashboard_lists_own_jobs(): void
    {
        $employer = $this->employer();
        $mine = $this->liveJob($employer, ['title' => ['en' => 'Mine Job']]);
        $this->liveJob(null, ['title' => ['en' => 'Someone Else Job']]);
        $this->actingAs($employer)->get(route('employer.dashboard'))->assertOk()->assertSee('Mine Job')->assertDontSee('Someone Else Job');
    }

    public function test_verification_submission_never_self_verifies(): void
    {
        Storage::fake('local');
        $employer = $this->employer();
        $doc = UploadedFile::fake()->createWithContent('licence.pdf', "%PDF-1.4\n%%EOF");
        $this->actingAs($employer)->post(route('employer.verification.store'), ['licence_number' => 'B-0918/DEL', 'document' => $doc])->assertRedirect();
        $profile = $employer->employerProfile->fresh();
        $this->assertSame('pending', $profile->verification_status);
        $this->assertFalse($employer->fresh()->isVerifiedEmployer());
    }
}
