<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Job listings live in `job_listings` (not `jobs`) so they never collide with
 * Laravel's queue table of the same name.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_listings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('employer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('job_centre_id')->nullable()->constrained()->nullOnDelete();
            $table->json('title');
            $table->json('description');
            $table->enum('employment_type', ['full_time', 'part_time', 'contract', 'daily_wage', 'govt'])->index();
            $table->json('city');
            $table->json('state');
            $table->char('country_code', 2)->default('IN')->index();
            $table->decimal('distance_km', 6, 1)->nullable();
            $table->json('salary_label');
            $table->unsignedInteger('salary_min_monthly')->nullable();
            $table->unsignedInteger('salary_max_monthly')->nullable()->index();
            $table->unsignedSmallInteger('vacancies')->default(1);
            $table->json('qualification')->nullable();
            $table->json('experience')->nullable();
            $table->boolean('fresher_friendly')->default(false);
            $table->enum('apply_mode', ['online', 'walkin', 'centre'])->default('online');
            $table->string('contact_phone', 30)->nullable();
            $table->string('contact_email', 191)->nullable();
            $table->string('walkin_details', 500)->nullable();
            $table->boolean('licence_supported')->default(false);
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected', 'closed', 'expired'])->default('draft')->index();
            $table->string('rejection_reason', 1000)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('closed_at')->nullable();
            // Denormalised bilingual haystack for server-side search.
            $table->text('search_text')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
        });

        Schema::create('job_listing_scopes', function (Blueprint $table) {
            $table->foreignId('job_listing_id')->constrained()->cascadeOnDelete();
            $table->enum('scope', ['local', 'national', 'country', 'centre']);
            $table->primary(['job_listing_id', 'scope']);
            $table->index('scope');
        });

        Schema::create('job_listing_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_listing_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->string('normalized_en', 120)->nullable();
            $table->string('normalized_hi', 120)->nullable();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_listing_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('kind', ['image', 'text']);
            // Body is plain text for image posts and sanitised HTML for text posts.
            $table->json('body');
            $table->char('source_lang', 2)->nullable();
            $table->json('image_caption')->nullable();
            $table->string('image_path')->nullable();
            $table->string('image_mime', 50)->nullable();
            $table->unsignedSmallInteger('image_width')->nullable();
            $table->unsignedSmallInteger('image_height')->nullable();
            $table->string('image_tone', 20)->nullable();
            $table->json('role');
            $table->json('location')->nullable();
            $table->json('salary')->nullable();
            $table->unsignedSmallInteger('openings')->default(1);
            $table->date('deadline')->nullable();
            $table->string('contact', 120)->nullable();
            $table->enum('status', ['pending', 'published', 'rejected', 'removed'])->default('pending')->index();
            $table->string('rejection_reason', 1000)->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
        Schema::dropIfExists('job_listing_skills');
        Schema::dropIfExists('job_listing_scopes');
        Schema::dropIfExists('job_listings');
    }
};
