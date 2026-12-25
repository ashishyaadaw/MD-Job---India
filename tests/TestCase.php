<?php

namespace Tests;

use App\Models\JobListing;
use App\Models\User;
use App\Services\Sms\SmsSender;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\FakeSms;

abstract class TestCase extends BaseTestCase
{
    protected FakeSms $sms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sms = new FakeSms;
        $this->app->instance(SmsSender::class, $this->sms);
        $this->withoutVite();
    }

    protected function seedReference(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, CategorySeeder::class]);
    }

    protected function seeker(array $attributes = []): User
    {
        return User::factory()->seeker()->create($attributes);
    }

    protected function employer(string $verification = 'unverified'): User
    {
        return User::factory()->employer($verification)->create();
    }

    protected function staff(string $role = 'super-admin'): User
    {
        return User::factory()->staff($role)->create();
    }

    protected function liveJob(?User $employer = null, array $attributes = []): JobListing
    {
        return JobListing::factory()->create(array_merge(['employer_id' => ($employer ?? $this->employer())->id], $attributes));
    }
}
