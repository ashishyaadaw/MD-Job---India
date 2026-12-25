<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/** Admin-editable platform settings with config defaults. */
class Settings
{
    public const KEYS = [
        'jobs_require_review' => 'bool',
        'posts_require_review' => 'bool',
        'verified_employers_bypass_review' => 'bool',
        'default_job_lifetime_days' => 'int',
    ];

    public function get(string $key): mixed
    {
        $all = Cache::remember('mdjob.settings', 300, fn () => Setting::query()->pluck('value', 'key')->all());

        $value = array_key_exists($key, $all) ? $all[$key] : config('mdjob.moderation.'.$key);

        return match (self::KEYS[$key] ?? null) {
            'bool' => (bool) $value,
            'int' => (int) $value,
            default => $value,
        };
    }

    public function set(string $key, mixed $value, ?int $actorId): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $actorId]);
        Cache::forget('mdjob.settings');
    }

    /** @return array<string,mixed> */
    public function all(): array
    {
        $out = [];
        foreach (array_keys(self::KEYS) as $key) {
            $out[$key] = $this->get($key);
        }

        return $out;
    }
}
