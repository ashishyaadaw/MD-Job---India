<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    private function textPost(array $overrides = []): array
    {
        return array_merge([
            'kind' => 'text', 'source_lang' => 'en', 'role' => 'Accountant', 'openings' => 2,
            'body_html' => '<h3>Hiring</h3><p onclick="steal()">Join <b>us</b><script>alert(1)</script><img src=x onerror=alert(1)></p><a href="javascript:alert(1)">x</a>',
        ], $overrides);
    }

    public function test_only_employers_can_create_posts(): void
    {
        $this->actingAs($this->seeker())->post(route('employer.posts.store'), $this->textPost())->assertForbidden();
        $this->assertSame(0, Post::count());
    }

    public function test_rich_text_is_sanitised_on_the_server(): void
    {
        $employer = $this->employer('verified');
        $this->actingAs($employer)->post(route('employer.posts.store'), $this->textPost())->assertRedirect(route('post.index'));

        $post = Post::firstOrFail();
        $html = $post->body->get('en');
        $this->assertStringContainsString('<b>us</b>', $html);
        foreach (['<script', 'onclick', 'onerror', 'javascript:', '<img', '<a '] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $html);
        }
        // Posts wait for review by default and are not public yet.
        $this->assertSame('pending', $post->status);
        auth()->logout();
        $this->get(route('posts.show', $post))->assertForbidden();
    }

    public function test_a_post_of_only_markup_is_rejected(): void
    {
        $this->actingAs($this->employer())->post(route('employer.posts.store'), $this->textPost(['body_html' => '<script>x</script><p> </p>']))
            ->assertSessionHasErrors('body_html');
    }

    public function test_image_posts_are_re_encoded_and_served_through_the_app(): void
    {
        Storage::fake('local');
        $employer = $this->employer();
        $this->actingAs($employer)->post(route('employer.posts.store'), [
            'kind' => 'image', 'source_lang' => 'hi', 'role' => 'ड्राइवर', 'openings' => 1, 'caption' => 'पोस्टर',
            'image' => UploadedFile::fake()->image('poster.png', 800, 600),
        ])->assertRedirect();

        $post = Post::firstOrFail();
        $this->assertSame('image/jpeg', $post->image_mime);
        $this->assertStringStartsWith('post-images/', $post->image_path);
        Storage::disk('local')->assertExists($post->image_path);

        // Owner can preview while pending; others cannot.
        $this->get(route('posts.image', $post))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->seeker())->get(route('posts.image', $post))->assertForbidden();
    }

    public function test_non_images_are_rejected(): void
    {
        $this->actingAs($this->employer())->post(route('employer.posts.store'), [
            'kind' => 'image', 'source_lang' => 'en', 'role' => 'X', 'openings' => 1, 'caption' => 'c',
            'image' => UploadedFile::fake()->create('poster.png', 10, 'application/pdf'),
        ])->assertSessionHasErrors('image');
        $this->assertSame(0, Post::count());
    }

    public function test_feed_has_no_reactions_and_seekers_can_save(): void
    {
        $post = Post::factory()->create();
        $this->get(route('post.index'));
        $html = $this->get(route('posts.show', $post))->assertOk()->getContent();
        foreach (['like', 'comment', 'react'] as $word) {
            $this->assertDoesNotMatchRegularExpression('/\b'.$word.'s?\b/i', strip_tags($html));
        }
        $seeker = $this->seeker();
        $this->actingAs($seeker)->post(route('posts.save', $post))->assertRedirect();
        $this->assertTrue($seeker->savedPosts()->whereKey($post->id)->exists());
    }

    public function test_employer_can_delete_only_own_post(): void
    {
        $post = Post::factory()->create();
        $this->actingAs($this->employer())->delete(route('employer.posts.destroy', $post))->assertForbidden();
        $this->actingAs($post->author)->delete(route('employer.posts.destroy', $post))->assertRedirect();
    }
}
