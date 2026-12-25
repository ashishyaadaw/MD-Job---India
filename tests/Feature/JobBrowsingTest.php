<?php

namespace Tests\Feature;

use App\Livewire\JobExplorer;
use App\Models\JobListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JobBrowsingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_job_list_filters_by_scope_and_search_server_side(): void
    {
        $local = $this->liveJob(null, ['title' => ['en' => 'Hindi Teacher', 'hi' => 'हिंदी शिक्षक']]);
        $abroad = JobListing::factory()->create(['title' => ['en' => 'Welder Dubai'], 'country_code' => 'AE']);
        $pending = JobListing::factory()->pending()->create(['title' => ['en' => 'Hidden Pending Job']]);

        Livewire::test(JobExplorer::class)
            ->set('scope', 'country')
            ->assertSee('Welder Dubai')->assertDontSee('Hindi Teacher')->assertDontSee('Hidden Pending Job');

        Livewire::test(JobExplorer::class)
            ->set('scope', 'local')->set('q', 'शिक्षक')
            ->assertSee('Hindi Teacher')->assertDontSee('Welder Dubai');

        Livewire::test(JobExplorer::class)
            ->set('scope', 'national')->set('q', 'Pending')
            ->assertDontSee('Hidden Pending Job');
    }

    public function test_search_input_with_sql_wildcards_is_safe(): void
    {
        $this->liveJob(null, ['title' => ['en' => 'Accountant']]);
        Livewire::test(JobExplorer::class)->set('scope', 'local')->set('q', '%')->assertDontSee('Accountant');
        Livewire::test(JobExplorer::class)->set('scope', 'bogus')->assertSet('scope', 'local');
    }

    public function test_job_detail_visibility_and_contact_privacy(): void
    {
        $job = $this->liveJob(null, ['contact_phone' => '+91 90000 11111']);
        $this->get(route('jobs.show', $job))->assertOk()->assertSee($job->title->get('en'))->assertDontSee('90000 11111');
        $this->actingAs($this->seeker())->get(route('jobs.show', $job))->assertSee('90000 11111');

        $pending = JobListing::factory()->pending()->create();
        auth()->logout();
        $this->get(route('jobs.show', $pending))->assertForbidden();
        $this->actingAs($pending->employer)->get(route('jobs.show', $pending))->assertOk();
    }

    public function test_expired_and_suspended_employer_jobs_are_not_live(): void
    {
        $expired = $this->liveJob(null, ['expires_at' => now()->subDay()]);
        $this->get(route('jobs.show', $expired))->assertForbidden();

        $job = $this->liveJob();
        $job->employer->forceFill(['status' => 'suspended'])->save();
        $this->get(route('jobs.show', $job))->assertForbidden();
    }

    public function test_home_and_service_pages_render(): void
    {
        $this->liveJob();
        foreach (['/', '/jobs', '/post', '/services', '/services/cv', '/services/verifier', '/services/licence', '/services/centres', '/services/govt', '/profile', '/login'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/services/unknown')->assertNotFound();
        $this->post(route('locale.update'), ['lang' => 'hi'])->assertRedirect();
        $this->get('/')->assertSee('नौकरी', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options')
            ->assertHeader('Referrer-Policy');
    }

    public function test_health_endpoint_reports_ready(): void
    {
        $this->getJson(route('health.ready'))->assertOk()->assertJsonPath('status', 'ok');
    }
}
