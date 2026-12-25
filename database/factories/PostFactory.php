<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Post> */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->employer(),
            'kind' => 'text',
            'body' => ['en' => '<p>We are hiring <b>accountants</b>.</p>'],
            'source_lang' => 'en',
            'role' => ['en' => 'Accountant'],
            'location' => ['en' => 'Lucknow'],
            'openings' => 2,
            'contact' => '+91 98390 22222',
            'status' => 'published',
            'published_at' => now(),
        ];
    }
}
