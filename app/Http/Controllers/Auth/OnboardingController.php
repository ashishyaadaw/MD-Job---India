<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmployerProfile;
use App\Models\SeekerProfile;
use App\Models\User;
use App\Services\Audit;
use App\Services\PendingAction;
use App\Support\Loc;
use App\Support\Tone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Role-aware onboarding. A user picks seeker or employer exactly once here;
 * the only later self-service change is seeker → employer (an upgrade that
 * keeps history). Staff roles and verification are never self-assigned.
 */
class OnboardingController extends Controller
{
    use CompletesLogin;

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->isStaff()) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->isEmployer() && ! $user->employerProfile) {
            return redirect()->route('onboarding.employer');
        }
        if (! $user->needsOnboarding()) {
            return redirect()->route('profile.show');
        }

        return view('auth.onboarding', ['user' => $user, 'reason' => app(PendingAction::class)->peek()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isStaff(), 403);
        if ($user->account_type !== null) {
            return redirect()->route('profile.show')->withErrors(['account' => __('auth.role_locked')]);
        }

        $data = $request->validate(array_merge([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'role' => ['required', Rule::in([User::SEEKER, User::EMPLOYER])],
            'city' => ['nullable', 'string', 'max:80'],
            'headline' => ['nullable', 'string', 'max:160'],
        ], $request->input('role') === User::EMPLOYER ? $this->employerRules() : []));

        DB::transaction(function () use ($user, $data) {
            $user->forceFill(['name' => $data['name'], 'account_type' => $data['role']])->save();
            if ($data['role'] === User::SEEKER) {
                $profile = new SeekerProfile(['city' => $data['city'] ?? null, 'headline' => $data['headline'] ?? null]);
                $profile->user_id = $user->id;
                $profile->save();
            } else {
                $this->createEmployerProfile($user, $data);
            }
            Audit::log('account.onboarded', $user, ['account_type' => $data['role']], $user->id);
        });

        return $this->afterAuthenticated($request, $user->fresh())->with('status', __('auth.onboarding_done'));
    }

    public function showEmployer(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isStaff(), 403);
        if ($user->isEmployer() && $user->employerProfile) {
            return redirect()->route('employer.profile.edit');
        }

        return view('auth.employer-upgrade', ['user' => $user]);
    }

    public function storeEmployer(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isStaff() || ($user->isEmployer() && $user->employerProfile), 403);
        abort_unless($user->hasVerifiedIdentity(), 403);

        $data = $request->validate(array_merge([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
        ], $this->employerRules()));

        DB::transaction(function () use ($user, $data) {
            $from = $user->account_type;
            $user->forceFill(['name' => $data['name'], 'account_type' => User::EMPLOYER])->save();
            $this->createEmployerProfile($user, $data);
            Audit::log('account.became_employer', $user, ['account_type' => ['from' => $from, 'to' => User::EMPLOYER]], $user->id);
        });

        return $this->afterAuthenticated($request, $user->fresh())->with('status', __('auth.onboarding_done'));
    }

    private function employerRules(): array
    {
        return [
            'organization_name' => ['required', 'string', 'min:2', 'max:160'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'contact_email' => ['nullable', 'email', 'max:191'],
            'state' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url:https,http', 'max:255'],
            'licence_number' => ['nullable', 'string', 'max:80'],
            'registration_number' => ['nullable', 'string', 'max:80'],
        ];
    }

    /** @param array<string,mixed> $data */
    private function createEmployerProfile(User $user, array $data): EmployerProfile
    {
        $profile = new EmployerProfile([
            'organization_name' => Loc::same($data['organization_name']),
            'contact_person' => $data['contact_person'] ?? $data['name'],
            'contact_phone' => $data['contact_phone'],
            'contact_email' => $data['contact_email'] ?? null,
            'city' => $data['city'] ?? null,
            'state' => $data['state'] ?? null,
            'address' => $data['address'] ?? null,
            'website' => $data['website'] ?? null,
            'licence_number' => $data['licence_number'] ?? null,
            'registration_number' => $data['registration_number'] ?? null,
        ]);
        $profile->user_id = $user->id;
        $profile->handle = $this->uniqueHandle($data['organization_name']);
        $profile->avatar_tone = Tone::pick($user->id);
        // Always starts unverified: self-declared licence numbers confer nothing.
        $profile->verification_status = 'unverified';
        $profile->save();

        return $profile;
    }

    private function uniqueHandle(string $name): string
    {
        $base = Str::limit(Str::slug($name, '.') ?: 'employer', 40, '');
        $handle = $base;
        $i = 1;
        while (EmployerProfile::where('handle', $handle)->exists()) {
            $handle = $base.'.'.(++$i);
        }

        return $handle;
    }
}
