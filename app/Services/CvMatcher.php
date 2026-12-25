<?php

namespace App\Services;

use App\Models\JobListing;
use App\Models\JobListingSkill;
use Illuminate\Support\Collection;

/**
 * Deterministic, explainable skills matching. No AI, no CV parsing.
 *
 *   score = round(100 × matched job skills ÷ total job skills)
 *
 * A job skill counts as matched when it and one of the seeker's skills contain
 * each other after normalisation (lower-case, punctuation stripped), in either
 * English or Hindi — so "react" matches "React 19". Jobs with no matched skill
 * are left out. Ties are broken by most matched skills, then newest listing.
 * A score is a relevance signal only; it says nothing about hiring outcomes.
 */
class CvMatcher
{
    public const STRONG_THRESHOLD = 60;

    /**
     * @param  list<string>  $seekerSkills
     * @return Collection<int, array{job: JobListing, score:int, matched:list<string>, missing:list<string>}>
     */
    public function match(array $seekerSkills, int $limit = 12): Collection
    {
        $needles = array_values(array_filter(array_map([JobListingSkill::class, 'normalize'], $seekerSkills)));
        if (! $needles) {
            return collect();
        }

        return JobListing::query()
            ->live()
            ->with(['skills', 'category', 'employer.employerProfile'])
            ->get()
            ->map(function (JobListing $job) use ($needles) {
                $matched = [];
                $missing = [];
                foreach ($job->skills as $skill) {
                    $hit = $this->hits($skill->normalized_en, $needles) || $this->hits($skill->normalized_hi, $needles);
                    $hit ? $matched[] = (string) $skill->name : $missing[] = (string) $skill->name;
                }
                $total = count($matched) + count($missing);
                $score = $total ? (int) round(100 * count($matched) / $total) : 0;

                return ['job' => $job, 'score' => $score, 'matched' => $matched, 'missing' => $missing];
            })
            ->filter(fn ($m) => $m['score'] > 0)
            ->sort(function ($a, $b) {
                return [$b['score'], count($b['matched']), $b['job']->published_at?->timestamp ?? 0]
                    <=> [$a['score'], count($a['matched']), $a['job']->published_at?->timestamp ?? 0];
            })
            ->take($limit)
            ->values();
    }

    /** @param list<string> $needles */
    private function hits(?string $jobSkill, array $needles): bool
    {
        if (! $jobSkill) {
            return false;
        }
        foreach ($needles as $needle) {
            if (str_contains($jobSkill, $needle) || str_contains($needle, $jobSkill)) {
                return true;
            }
        }

        return false;
    }
}
