<?php

namespace App\Livewire;

use App\Models\JobListingSkill;
use App\Models\SeekerSkill;
use App\Models\User;
use App\Services\CvMatcher as Matcher;
use App\Services\PendingAction;
use Livewire\Component;

/**
 * Skills editor + deterministic match runner. Skills persist per seeker in
 * seeker_skills; results are computed on the server against live listings.
 */
class CvMatcher extends Component
{
    public string $draft = '';

    /** @var array<int, array{job:string, title:string, employer:string, city:string, icon:?string, score:int, matched:list<string>, missing:list<string>, demo:bool}>|null */
    public ?array $results = null;

    public function addSkill(): void
    {
        $user = $this->seeker();
        if (! $user) {
            return;
        }
        $this->validate(['draft' => ['required', 'string', 'min:2', 'max:60']]);

        if ($user->skills()->count() >= 30) {
            $this->addError('draft', __('validation.max.array', ['attribute' => __('ui.skills'), 'max' => 30]));

            return;
        }
        $skill = new SeekerSkill(['name' => trim($this->draft)]);
        $skill->user_id = $user->id;
        $exists = $user->skills()->where('normalized', JobListingSkill::normalize($this->draft))->exists();
        if (! $exists) {
            $skill->save();
        }
        $this->draft = '';
        $this->results = null;
    }

    public function removeSkill(int $id): void
    {
        $user = $this->seeker();
        // Scoped to the current user: another user's skill id simply matches nothing.
        $user?->skills()->whereKey($id)->delete();
        $this->results = null;
    }

    public function run(Matcher $matcher): void
    {
        $user = $this->seeker();
        if (! $user) {
            return;
        }
        $skills = $user->skills()->pluck('name')->all();
        if (! $skills) {
            $this->dispatch('toast', text: __('ui.addSkillsFirst'));

            return;
        }

        $this->results = $matcher->match($skills)->map(fn ($m) => [
            'job' => $m['job']->reference,
            'title' => (string) $m['job']->title,
            'employer' => (string) $m['job']->employerName(),
            'city' => (string) $m['job']->city,
            'icon' => $m['job']->category?->icon,
            'score' => $m['score'],
            'matched' => $m['matched'],
            'missing' => $m['missing'],
            'demo' => $m['job']->is_demo,
        ])->all();
    }

    public function signIn(PendingAction $pending)
    {
        session()->flash('auth_reason', 'signInToContinue');

        return $this->redirectRoute('login');
    }

    private function seeker(): ?User
    {
        $user = auth()->user();

        return $user && $user->isSeeker() && $user->isActive() ? $user : null;
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.cv-matcher', [
            'user' => $user,
            'isSeeker' => (bool) $this->seeker(),
            'skills' => $this->seeker()?->skills()->get() ?? collect(),
            'cv' => $this->seeker()?->cv,
            'threshold' => Matcher::STRONG_THRESHOLD,
        ]);
    }
}
