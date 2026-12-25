<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<JobListing> */
class JobListingFactory extends Factory
{
    protected $model = JobListing::class;

    public function definition(): array
    {
        $title = fake()->jobTitle();

        return [
            'employer_id' => User::factory()->employer(),
            'category_id' => fn () => Category::query()->value('id') ?? Category::create(['key' => 'teacher', 'name' => ['en' => 'Teacher', 'hi' => 'शिक्षक'], 'icon' => '📚', 'is_active' => true])->id,
            'title' => ['en' => $title, 'hi' => $title],
            'description' => ['en' => fake()->paragraph()],
            'employment_type' => 'full_time',
            'city' => ['en' => 'Lucknow', 'hi' => 'लखनऊ'],
            'state' => ['en' => 'Uttar Pradesh', 'hi' => 'उत्तर प्रदेश'],
            'country_code' => 'IN',
            'salary_label' => ['en' => '₹25,000 / month', 'hi' => '₹25,000 / माह'],
            'salary_min_monthly' => 25000,
            'salary_max_monthly' => 25000,
            'vacancies' => 2,
            'apply_mode' => 'online',
            'contact_phone' => '+91 98390 11111',
            'status' => 'approved',
            'published_at' => now()->subDay(),
            'expires_at' => now()->addDays(30),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (JobListing $job) {
            if (! $job->scopeRows()->exists()) {
                $job->syncScopes($job->country_code === 'IN' ? ['local', 'national'] : ['country']);
            }
            if (! $job->skills()->exists()) {
                $job->syncSkills([['en' => 'Tally'], ['en' => 'GST'], ['en' => 'MS Excel']]);
            }
            $job->refreshSearchText();
        });
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => 'pending', 'published_at' => null, 'submitted_at' => now()]);
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
