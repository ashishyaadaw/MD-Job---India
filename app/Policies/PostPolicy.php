<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function view(?User $user, Post $post): bool
    {
        if ($post->isPublished()) {
            return true;
        }
        if (! $user) {
            return false;
        }

        return $post->user_id === $user->id || $user->hasPermission('posts.moderate');
    }

    public function create(User $user): bool
    {
        return $user->isEmployer() && $user->isActive() && $user->hasVerifiedIdentity() && $user->employerProfile !== null;
    }

    public function delete(User $user, Post $post): bool
    {
        return $post->user_id === $user->id && $user->isActive();
    }

    public function save(User $user, Post $post): bool
    {
        return $user->isSeeker() && $user->isActive() && $user->hasVerifiedIdentity() && $post->isPublished();
    }

    public function viewContact(?User $user, Post $post): bool
    {
        return $user !== null && $user->isActive() && $user->hasVerifiedIdentity();
    }

    public function report(User $user, Post $post): bool
    {
        return $user->isActive() && $post->user_id !== $user->id;
    }
}
