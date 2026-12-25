<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seeker_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('normalized', 80);
            $table->timestamps();
            $table->unique(['user_id', 'normalized']);
        });

        // Private CV metadata. The file lives on the private disk under a random key.
        Schema::create('cv_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('storage_key');
            $table->string('original_name', 191);
            $table->string('mime', 100);
            $table->unsignedInteger('size_bytes');
            $table->timestamps();
        });

        Schema::create('saved_jobs', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_listing_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'job_listing_id']);
        });

        Schema::create('saved_posts', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'post_id']);
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // online = a real submission to the employer; interest = walk-in / centre jobs,
            // where the seeker only records interest and must follow the offline process.
            $table->enum('type', ['online', 'interest'])->default('online');
            $table->enum('status', ['submitted', 'viewed', 'shortlisted', 'rejected', 'hired', 'closed', 'withdrawn'])->default('submitted')->index();
            $table->text('cover_note')->nullable();
            $table->boolean('share_cv')->default(false);
            $table->dateTime('submitted_at');
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();
            // Hard guarantee against duplicate applications.
            $table->unique(['job_listing_id', 'user_id']);
        });

        Schema::create('application_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_status_histories');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('saved_posts');
        Schema::dropIfExists('saved_jobs');
        Schema::dropIfExists('cv_documents');
        Schema::dropIfExists('seeker_skills');
    }
};
