<?php

namespace App\Livewire;

use App\Models\JobListing;
use App\Models\Post;
use App\Services\PendingAction;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Bookmark toggle for jobs and posts. Ownership and permission are checked on
 * the server for every click; the "saved" state shown comes from the database.
 */
class SaveButton extends Component
{
    #[Locked]
    public string $type = 'job';

    #[Locked]
    public int $targetId;

    public bool $saved = false;

    public string $variant = 'icon';

    public function toggle(PendingAction $pending)
    {
        $user = auth()->user();
        $target = $this->type === 'post'
            ? Post::query()->published()->find($this->targetId)
            : JobListing::query()->live()->find($this->targetId);

        if (! $target) {
            $this->dispatch('toast', text: __('ui.noResults'));

            return null;
        }

        if (! $user) {
            $pending->remember($this->type === 'post' ? 'save_post' : 'save_job', $target->id);
            session()->flash('auth_reason', 'signInToContinue');

            return $this->redirectRoute('login');
        }

        if (Gate::denies('save', $target)) {
            $this->dispatch('toast', text: $user->isSeeker() ? __('ui.somethingWrong') : __('ui.seekerOnly'));

            return null;
        }

        $relation = $this->type === 'post' ? $user->savedPosts() : $user->savedJobs();
        if ($relation->whereKey($target->id)->exists()) {
            $relation->detach($target->id);
            $this->saved = false;
        } else {
            $relation->syncWithoutDetaching([$target->id => ['created_at' => now()]]);
            $this->saved = true;
            $this->dispatch('toast', text: __('ui.saved'));
        }

        return null;
    }

    public function render()
    {
        return view('livewire.save-button');
    }
}
