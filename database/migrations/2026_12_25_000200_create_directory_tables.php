<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-managed reference data. User-facing text uses JSON translation objects
 * ({"en": "...", "hi": "..."}); identifiers and filter values stay in plain indexed columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->json('name');
            $table->string('icon', 16)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_nearby')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('job_centres', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->json('name');
            $table->json('city');
            $table->json('state');
            $table->json('address');
            $table->string('phone', 30)->nullable();
            $table->json('timings')->nullable();
            $table->json('services')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->boolean('is_demo')->default(false);
            $table->string('source_note', 500)->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('agencies', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('licence_number', 80)->unique();
            $table->json('city');
            $table->json('state');
            $table->unsignedSmallInteger('licensed_since')->nullable();
            $table->decimal('rating', 2, 1)->nullable();
            $table->unsignedInteger('placements')->nullable();
            $table->enum('status', ['active', 'renewal', 'expired', 'suspended'])->default('active')->index();
            $table->json('services')->nullable();
            $table->json('destinations')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('website', 255)->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->boolean('is_demo')->default(false);
            $table->string('source_note', 500)->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('verification_records', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 120);
            // Upper-cased, whitespace-stripped reference used for exact lookups.
            $table->string('reference_normalized', 120)->unique();
            $table->enum('kind', ['employer', 'agency', 'job', 'offer'])->index();
            $table->json('subject_name');
            $table->enum('status', ['verified', 'expired', 'flagged'])->index();
            $table->json('public_note')->nullable();
            $table->date('issued_on')->nullable();
            $table->date('valid_until')->nullable();
            $table->string('source', 255)->nullable();
            // Internal evidence reference; never rendered publicly.
            $table->text('evidence_reference')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->boolean('is_demo')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('govt_vacancies', function (Blueprint $table) {
            $table->id();
            $table->json('department');
            $table->json('title');
            $table->string('notification_number', 120)->nullable();
            $table->enum('level', ['central', 'state'])->index();
            $table->json('state');
            $table->unsignedInteger('posts_count')->nullable();
            $table->json('qualification')->nullable();
            $table->json('age_limit')->nullable();
            $table->json('fee')->nullable();
            $table->date('application_start')->nullable();
            $table->date('last_date')->index();
            $table->date('exam_date')->nullable();
            $table->string('source_url', 500)->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft')->index();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });

        Schema::create('featured_slides', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->json('subtitle')->nullable();
            $table->json('cta');
            $table->string('tone', 20)->default('brand');
            $table->enum('action_type', ['jobs', 'service', 'compose', 'url']);
            $table->string('action_value', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('featured_slides');
        Schema::dropIfExists('govt_vacancies');
        Schema::dropIfExists('verification_records');
        Schema::dropIfExists('agencies');
        Schema::dropIfExists('job_centres');
        Schema::dropIfExists('categories');
    }
};
