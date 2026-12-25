<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds multi-image ("gallery") and video posts. Media files live on the
 * private disk; videos are transcoded in the background into an adaptive
 * HLS ladder, so a post stays out of the feed until its media is ready.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('kind', 10)->change(); // image | text | gallery | video
            $table->string('media_status', 12)->default('ready')->after('image_tone')->index(); // ready | processing | failed
        });

        Schema::create('post_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10); // image | video
            $table->unsignedTinyInteger('position')->default(0);
            // Image: the re-encoded JPEG. Video: the folder holding the HLS ladder.
            $table->string('path');
            $table->string('mime', 50)->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->unsignedInteger('size_bytes')->nullable();
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            $table->boolean('has_poster')->default(false);
            $table->json('renditions')->nullable(); // [{height, bandwidth}]
            $table->string('status', 12)->default('ready'); // ready | processing | failed
            $table->string('error', 255)->nullable();
            // Temporary location of the original upload until it is transcoded.
            $table->string('source_path')->nullable();
            $table->timestamps();
            $table->index(['post_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_media');
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('media_status');
        });
    }
};
