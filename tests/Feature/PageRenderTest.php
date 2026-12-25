<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every authenticated screen renders without errors for its intended role. */
class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_auth_screens_render(): void
    {
        foreach (['login', 'register', 'password.request'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('password.reset', 'token'))->assertOk();
        $this->post(route('login.otp.send'), ['phone' => '9839012345']);
        $this->get(route('login.otp.verify'))->assertOk()->assertSee('•');

        $fresh = User::factory()->phoneOnly()->create(['name' => '']);
        $this->actingAs($fresh)->get(route('onboarding.show'))->assertOk();
        $this->actingAs($this->seeker())->get(route('onboarding.employer'))->assertOk();
        $this->actingAs($this->seeker(['email_verified_at' => null]))->get(route('verification.notice'))->assertOk();
    }

    public function test_seeker_screens_render(): void
    {
        $seeker = $this->seeker();
        $job = $this->liveJob();
        $post = Post::factory()->create();
        $seeker->savedJobs()->attach($job->id, ['created_at' => now()]);
        $seeker->savedPosts()->attach($post->id, ['created_at' => now()]);

        $this->actingAs($seeker);
        foreach (['saved', 'posts', 'applications'] as $tab) {
            $this->get(route('profile.show', ['tab' => $tab]))->assertOk();
        }
        $this->get(route('profile.edit'))->assertOk();
        $this->get(route('jobs.apply.create', $job))->assertOk();
        $this->post(route('jobs.apply.store', $job));
        $this->get(route('applications.show', Application::first()))->assertOk();
        $this->get(route('jobs.show', $job))->assertOk();
    }

    public function test_employer_screens_render(): void
    {
        $employer = $this->employer();
        $job = $this->liveJob($employer);
        Post::factory()->create(['user_id' => $employer->id]);

        $this->actingAs($employer);
        $this->get(route('profile.show'))->assertRedirect(route('employer.dashboard'));
        foreach ([route('employer.dashboard'), route('employer.jobs.create'), route('employer.jobs.edit', $job),
            route('employer.jobs.applications', $job), route('employer.posts.create'), route('employer.profile.edit'),
            route('post.index'), route('profile.edit')] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
