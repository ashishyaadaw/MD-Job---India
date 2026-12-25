<?php

namespace Database\Seeders;

use App\Models\Agency;
use App\Models\Category;
use App\Models\EmployerProfile;
use App\Models\FeaturedSlide;
use App\Models\GovtVacancy;
use App\Models\JobCentre;
use App\Models\JobListing;
use App\Models\Post;
use App\Models\User;
use App\Models\VerificationRecord;
use App\Services\RichText;
use App\Support\Tone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Imports the prototype's sample content as clearly-labelled DEMO data.
 *
 * - Every row is flagged is_demo and rendered with a "Sample" badge and banner.
 * - Demo employers have no password, phone or email, so nobody can sign in as them,
 *   and none is marked verified: demo content is never presented as verified.
 * - Dates are shifted so the content is "current" relative to the time of seeding.
 *
 * Refuses to run in production unless MDJOB_ALLOW_DEMO_SEED=true (config
 * mdjob.allow_demo_seed) is set.
 */
class DemoContentSeeder extends Seeder
{
    private array $data;

    private int $shiftMs;

    /** @var array<string,int> seed employer key => user id */
    private array $employers = [];

    /** @var array<string,int> seed centre id => job_centres.id */
    private array $centres = [];

    public function run(): void
    {
        if (app()->isProduction() && ! config('mdjob.allow_demo_seed')) {
            $this->command?->warn('Skipping demo content in production (set MDJOB_ALLOW_DEMO_SEED=true to override).');

            return;
        }
        if (JobListing::where('is_demo', true)->exists()) {
            $this->command?->info('Demo content already present; skipping.');

            return;
        }

        $json = file_get_contents(__DIR__.'/data/demo.json');
        $this->data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->shiftMs = (int) (now()->getTimestampMs() - $this->data['SEED_NOW']);

        DB::transaction(function () {
            $this->centres();
            $this->agencies();
            $this->verifierRecords();
            $this->govtVacancies();
            $this->slides();
            $this->jobs();
            $this->posts();
        });
    }

    private function shifted(int|string $value): Carbon
    {
        $ms = is_int($value) ? $value : Carbon::parse($value.' 12:00:00', 'Asia/Kolkata')->getTimestampMs();

        return Carbon::createFromTimestampMs($ms + $this->shiftMs)->utc();
    }

    private function centres(): void
    {
        foreach ($this->data['JOB_CENTERS'] as $c) {
            $centre = new JobCentre([
                'code' => $c['code'],
                'name' => $c['name'],
                'city' => $c['city'],
                'state' => $c['state'],
                'address' => $c['address'],
                'phone' => $c['phone'] ?? null,
                'timings' => $c['timings'] ?? null,
                'services' => $c['services'] ?? [],
                'is_published' => true,
                'source_note' => 'Sample data for demonstration only.',
                'last_checked_at' => now(),
            ]);
            $centre->is_demo = true;
            $centre->save();
            $this->centres[$c['id']] = $centre->id;
        }
    }

    private function agencies(): void
    {
        foreach ($this->data['AGENCIES'] as $a) {
            $agency = new Agency([
                'name' => $a['name'],
                'licence_number' => $a['licenceNo'],
                'city' => $a['city'],
                'state' => $a['state'],
                'licensed_since' => $a['since'] ?? null,
                'rating' => $a['rating'] ?? null,
                'placements' => $a['placements'] ?? null,
                'status' => $a['status'],
                'services' => $a['services'] ?? [],
                'destinations' => $a['countries'] ?? [],
                'phone' => $a['phone'] ?? null,
                'is_published' => true,
                'source_note' => 'Sample data for demonstration only.',
                'last_checked_at' => now(),
            ]);
            $agency->is_demo = true;
            $agency->save();
        }
    }

    private function verifierRecords(): void
    {
        foreach ($this->data['VERIFIER_RECORDS'] as $r) {
            $record = new VerificationRecord([
                'reference' => $r['id'],
                'kind' => $r['kind'],
                'subject_name' => $r['name'],
                'status' => $r['status'],
                'public_note' => $r['detail'] ?? null,
                'issued_on' => $this->dateOrNull($r['issued'] ?? null),
                'valid_until' => $this->dateOrNull($r['validTill'] ?? null),
                'source' => 'Sample record for demonstration only',
                'last_checked_at' => now(),
                'is_published' => true,
            ]);
            $record->is_demo = true;
            $record->save();
        }
    }

    private function govtVacancies(): void
    {
        foreach ($this->data['GOVT_VACANCIES'] as $g) {
            $vacancy = new GovtVacancy([
                'department' => $g['department'],
                'title' => $g['title'],
                'notification_number' => $g['notificationNo'] ?? null,
                'level' => str_contains(strtolower($g['level']['en']), 'central') ? 'central' : 'state',
                'state' => $g['state'],
                'posts_count' => $g['posts'] ?? null,
                'qualification' => $g['qualification'] ?? null,
                'age_limit' => $g['ageLimit'] ?? null,
                'fee' => $g['fee'] ?? null,
                'last_date' => $this->shifted($g['lastDate'])->timezone('Asia/Kolkata')->toDateString(),
                'exam_date' => isset($g['examDate']) ? $this->shifted($g['examDate'])->timezone('Asia/Kolkata')->toDateString() : null,
                'status' => 'published',
                'last_checked_at' => now(),
            ]);
            $vacancy->is_demo = true;
            $vacancy->save();
        }
    }

    private function slides(): void
    {
        foreach ($this->data['SLIDES'] as $i => $s) {
            FeaturedSlide::create([
                'title' => $s['title'],
                'subtitle' => $s['subtitle'] ?? null,
                'cta' => $s['cta'],
                'tone' => $this->toneFromGradient($s['tone']),
                'action_type' => $s['action']['type'],
                'action_value' => $s['action']['scope'] ?? $s['action']['service'] ?? null,
                'sort_order' => ($i + 1) * 10,
                'is_active' => true,
            ]);
        }
    }

    /**
     * One demo employer per organisation name. No credentials of any kind and
     * never verified, whatever the prototype claimed.
     */
    private function employer(array $name, ?string $handle = null, ?string $licence = null): int
    {
        $key = Str::lower($name['en']);
        if (isset($this->employers[$key])) {
            return $this->employers[$key];
        }

        $user = new User(['name' => $name['en'], 'locale' => 'en']);
        $user->forceFill(['account_type' => User::EMPLOYER, 'status' => 'active', 'is_demo' => true])->save();

        $base = Str::slug(ltrim((string) $handle, '@')) ?: Str::slug($name['en']);
        $slug = Str::limit($base, 50, '');
        $i = 1;
        while (EmployerProfile::where('handle', $slug)->exists()) {
            $slug = Str::limit($base, 45, '').'-'.(++$i);
        }

        $profile = new EmployerProfile([
            'organization_name' => $name,
            'licence_number' => $licence,
        ]);
        $profile->user_id = $user->id;
        $profile->handle = $slug;
        $profile->verification_status = 'unverified';
        $profile->avatar_tone = Tone::pick(count($this->employers));
        $profile->save();

        return $this->employers[$key] = $user->id;
    }

    private function jobs(): void
    {
        $categories = Category::pluck('id', 'key');

        foreach ($this->data['JOBS'] as $j) {
            $categoryId = $categories[$j['category']] ?? throw new RuntimeException("Unknown category {$j['category']}");
            $contact = (string) ($j['contact'] ?? '');
            $mode = $j['applyMode'] === 'center' ? 'centre' : $j['applyMode'];
            [$min, $max] = $j['countryCode'] === 'IN' ? $this->inrMonthly($j['salary']['en']) : [null, null];
            $published = now()->subDays((int) $j['postedDaysAgo'])->subHours(2);

            $job = new JobListing([
                'category_id' => $categoryId,
                'job_centre_id' => isset($j['centerId']) ? ($this->centres[$j['centerId']] ?? null) : null,
                'title' => $j['title'],
                'description' => $j['description'],
                'employment_type' => $j['employmentType'],
                'city' => $j['city'],
                'state' => $j['state'],
                'country_code' => $j['countryCode'],
                'distance_km' => $j['distanceKm'] ?? null,
                'salary_label' => $j['salary'],
                'salary_min_monthly' => $min,
                'salary_max_monthly' => $max,
                'vacancies' => $j['vacancies'] ?? 1,
                'qualification' => $j['qualification'] ?? null,
                'experience' => $j['experience'] ?? null,
                'fresher_friendly' => str_contains(strtolower($j['experience']['en'] ?? ''), 'fresher'),
                'apply_mode' => $mode,
                'contact_phone' => str_contains($contact, '@') ? null : $contact,
                'contact_email' => str_contains($contact, '@') ? $contact : null,
                'walkin_details' => $mode === 'walkin' ? 'Mon–Sat, 10:00–16:00 at the employer\'s office (sample details).' : null,
                'expires_at' => $published->copy()->addDays(45),
            ]);
            $job->reference = $j['id'];
            $job->employer_id = $this->employer($j['employer']);
            $job->licence_supported = (bool) ($j['licenceSupported'] ?? false);
            $job->status = 'approved';
            $job->submitted_at = $published;
            $job->published_at = $published;
            $job->reviewed_at = $published;
            $job->is_demo = true;
            $job->created_at = $published;
            $job->save();

            $scopes = array_map(fn ($s) => $s === 'center' ? 'centre' : $s, $j['scopes']);
            $job->syncScopes($scopes);
            $job->syncSkills($j['skills'] ?? []);
            $job->refreshSearchText();
        }
    }

    private function posts(): void
    {
        $sanitizer = app(RichText::class);

        foreach ($this->data['SEED_POSTS'] as $p) {
            $d = $p['details'];
            $body = $p['body'];
            if ($p['kind'] === 'text') {
                $body = array_map(fn ($html) => $sanitizer->sanitize($html), $body);
            }
            $created = $this->shifted((int) $p['createdAt']);

            $post = new Post([
                'kind' => $p['kind'],
                'body' => $body,
                'source_lang' => $p['sourceLang'] ?? null,
                'image_caption' => $p['imageCaption'] ?? null,
                'role' => $d['role'],
                'location' => $d['location'] ?? null,
                'salary' => $d['salary'] ?? null,
                'openings' => $d['openings'] ?? 1,
                'deadline' => isset($d['deadline']) ? $this->shifted($d['deadline'])->timezone('Asia/Kolkata')->toDateString() : null,
                'contact' => $d['contact'] ?? null,
            ]);
            $post->user_id = $this->employer($p['author'], $p['handle'] ?? null, $p['licenceId'] ?? null);
            $post->image_tone = $p['kind'] === 'image' ? $this->toneFromGradient($p['imageTone'] ?? '') : null;
            $post->status = 'published';
            $post->published_at = $created;
            $post->is_demo = true;
            $post->created_at = $created;
            $post->save();
        }
    }

    private function dateOrNull(?string $value): ?string
    {
        return $value && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

    /** Maps a Tailwind gradient string from the prototype to a Tone key. */
    private function toneFromGradient(string $gradient): string
    {
        preg_match('/from-([a-z]+)-/', $gradient, $m);
        $color = $m[1] ?? 'brand';

        return match ($color) {
            'sky', 'blue' => 'cyan',
            'orange', 'yellow' => 'saffron',
            'purple', 'violet' => 'fuchsia',
            'red' => 'rose',
            default => in_array($color, Tone::KEYS, true) ? $color : 'brand',
        };
    }

    /**
     * Monthly INR range from a label like "₹38,000 – ₹52,000 / month" or
     * "₹9,00,000 / year". Daily/hourly rates are not converted (null).
     *
     * @return array{0:?int,1:?int}
     */
    private function inrMonthly(string $label): array
    {
        if (! str_contains($label, '₹') || preg_match('#/\s*(day|hour)#i', $label)) {
            return [null, null];
        }
        preg_match_all('/₹\s*([\d,]+)/u', $label, $m);
        $values = array_map(fn ($v) => (int) str_replace(',', '', $v), $m[1]);
        if (! $values) {
            return [null, null];
        }
        if (preg_match('#/\s*year#i', $label)) {
            $values = array_map(fn ($v) => (int) round($v / 12), $values);
        }

        return [min($values), max($values)];
    }
}
