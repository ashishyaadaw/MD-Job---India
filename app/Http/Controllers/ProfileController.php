<?php

namespace App\Http\Controllers;

use App\Models\CvDocument;
use App\Services\AccountService;
use App\Services\Audit;
use App\Services\AuthMethods;
use App\Services\CvStorage;
use App\Support\OtpProof;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    private const TABS = ['saved', 'posts', 'applications'];

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return view('profile.guest');
        }
        if ($user->isStaff()) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->needsOnboarding()) {
            return redirect()->route('onboarding.show');
        }
        if ($user->isEmployer()) {
            return redirect()->route('employer.dashboard');
        }

        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'saved';

        return view('profile.seeker', [
            'user' => $user->load(['seekerProfile', 'cv']),
            'tab' => $tab,
            'skills' => $user->skills()->get(),
            'counts' => [
                'saved' => $user->savedJobs()->count(),
                'posts' => $user->savedPosts()->count(),
                'applications' => $user->applications()->count(),
            ],
            'savedJobs' => $tab === 'saved'
                ? $user->savedJobs()->with(['category', 'employer.employerProfile'])->orderByPivot('created_at', 'desc')->paginate(10)->withQueryString()
                : null,
            'savedPosts' => $tab === 'posts'
                ? $user->savedPosts()->published()->with(['author.employerProfile', 'jobListing'])->orderByPivot('created_at', 'desc')->paginate(10)->withQueryString()
                : null,
            'applications' => $tab === 'applications'
                ? $user->applications()->with('jobListing')->latest('submitted_at')->paginate(10)->withQueryString()
                : null,
        ]);
    }

    public function edit(Request $request): View
    {
        $user = $request->user()->load(['seekerProfile', 'cv']);

        return view('profile.edit', [
            'user' => $user,
            'skills' => $user->isSeeker() ? $user->skills()->get() : collect(),
            'needsCurrentPassword' => $user->password !== null && ! OtpProof::isRecent($request),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        // A form without the email field leaves the email untouched.
        $hasEmail = $request->has('email');
        if ($hasEmail) {
            $request->merge(['email' => ($e = trim((string) $request->input('email'))) === '' ? null : mb_strtolower($e)]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            // Optional for phone accounts; an email-only account must keep one.
            'email' => [$hasEmail ? ($user->phone ? 'nullable' : 'required') : 'exclude', 'string', 'email:rfc', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'locale' => ['required', Rule::in(['en', 'hi'])],
            'headline' => ['nullable', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:80'],
            'qualification' => ['nullable', 'string', 'max:160'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:60'],
            'about' => ['nullable', 'string', 'max:2000'],
        ]);

        $user->fill(['name' => $data['name'], 'locale' => $data['locale']]);
        $emailChanged = $hasEmail && $data['email'] !== $user->email;
        if ($emailChanged) {
            // A new address is unproven until its owner clicks the link.
            $user->forceFill(['email' => $data['email'], 'email_verified_at' => null]);
        }
        $user->save();
        $request->session()->put('locale', $data['locale']);

        if ($emailChanged) {
            Audit::log('account.email_changed', $user, ['email' => $data['email'] ? 'set' : 'removed'], $user->id);
            if ($data['email'] && app(AuthMethods::class)->mailConfigured()) {
                $user->sendEmailVerificationNotification();
            }
        }

        if ($user->isSeeker()) {
            $user->seekerProfile()->updateOrCreate([], collect($data)->only(['headline', 'city', 'qualification', 'experience_years', 'about'])->all());
        }

        return redirect()->route('profile.edit')->with('status', $emailChanged && $data['email']
            ? __('auth.email_updated_verify', ['email' => $data['email']])
            : __('portal.profileSaved'));
    }

    /**
     * Set or change the account password. Lets phone (OTP) users sign in later
     * with mobile number + password. Changing an existing password needs the
     * current one; other devices' "remember me" cookies are invalidated.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isStaff(), 403);

        $hadPassword = $user->password !== null;
        // Shortly after an OTP sign-in the phone has just been proved, so a
        // forgotten password can be replaced without the old one.
        $needsCurrent = $hadPassword && ! OtpProof::isRecent($request);
        $request->validateWithBag('password', [
            'current_password' => $needsCurrent ? ['required', 'string', 'current_password:web'] : ['nullable'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [], ['current_password' => __('auth.current_password'), 'password' => __('auth.new_password')]);

        $user->forceFill([
            'password' => $request->input('password'),
            'remember_token' => Str::random(60),
        ])->save();
        OtpProof::consume($request);
        Audit::log($hadPassword ? 'account.password_changed' : 'account.password_set', $user, ['current_password_checked' => $needsCurrent], $user->id);

        return redirect()->route('profile.edit')->with('status', $hadPassword ? __('auth.password_changed') : __('auth.password_set'));
    }

    public function storeCv(Request $request, CvStorage $cvs): RedirectResponse
    {
        $request->validate([
            'cv' => ['required', 'file', 'max:'.config('mdjob.uploads.cv_max_kb'), 'mimetypes:'.implode(',', array_keys(CvStorage::MIMES))],
            'consent' => ['accepted'],
        ], [], ['cv' => 'CV', 'consent' => __('portal.cvConsentShort')]);

        $cv = $cvs->store($request->user(), $request->file('cv'));
        Audit::log('cv.uploaded', $cv, ['mime' => $cv->mime, 'size' => $cv->size_bytes]);

        return redirect()->to(route('profile.edit').'#cv')->with('status', __('ui.cvAttached'));
    }

    /** The owner downloads their own CV; always as an attachment, never inline. */
    public function downloadCv(Request $request): StreamedResponse
    {
        $cv = $request->user()->cv;
        abort_unless($cv && Storage::disk('local')->exists($cv->storage_key), 404);

        return self::cvResponse($cv);
    }

    public function destroyCv(Request $request, CvStorage $cvs): RedirectResponse
    {
        $cvs->delete($request->user());
        Audit::log('cv.deleted', $request->user());

        return redirect()->to(route('profile.edit').'#cv')->with('status', __('ui.cvRemoved'));
    }

    public function export(Request $request, AccountService $accounts): Response
    {
        $payload = $accounts->export($request->user());
        Audit::log('account.exported', $request->user());

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="mdjob-my-data.json"',
            'Cache-Control' => 'no-store, private',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function destroy(Request $request, AccountService $accounts): RedirectResponse
    {
        $request->validate(['confirm' => ['required', 'in:DELETE']], [], ['confirm' => __('portal.deleteConfirmField')]);

        $user = $request->user();
        Auth::guard('web')->logout();
        $accounts->delete($user);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', __('portal.accountDeleted'));
    }

    public static function cvResponse(CvDocument $cv): StreamedResponse
    {
        return Storage::disk('local')->download($cv->storage_key, $cv->original_name, [
            'Content-Type' => $cv->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
