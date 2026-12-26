<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SeekerProfile;
use App\Models\User;
use App\Services\Audit;
use App\Services\AuthMethods;
use App\Services\OtpService;
use App\Services\PhoneNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Phone sign-in / sign-up with a one-time code, for every kind of account.
 *
 * Step 1 asks for the mobile number. A registered number (seeker, employer
 * or staff) gets a code straight away; a new number is asked for a name and
 * whether they want a job or want to hire (step 2), then gets a code. After
 * the code is verified a job seeker is ready immediately; an employer goes on
 * to add organisation details. Staff land in the admin area.
 */
class PhoneOtpController extends Controller
{
    use CompletesLogin;

    public function __construct(private readonly OtpService $otp, private readonly AuthMethods $methods) {}

    /**
     * Step 1 of sign-in: the mobile number. A registered number gets a code
     * straight away; a new number is asked for a name first (step 2).
     */
    public function start(Request $request): RedirectResponse
    {
        $this->ensureAvailable();
        $phone = $this->validatedPhone($request);

        if (! User::where('phone', $phone)->exists()) {
            $request->session()->put('signup_phone', $phone);

            return redirect()->route('login.name');
        }

        $request->session()->forget(['signup_phone', 'otp_signup_name', 'otp_signup_role']);

        return $this->sendCode($request, $phone, null);
    }

    /** Step 2 for a new number: the name for the new job-seeker account. */
    public function showName(Request $request): View|RedirectResponse
    {
        $phone = $request->session()->get('signup_phone');
        if (! $phone) {
            return redirect()->route('login');
        }

        return view('auth.name', [
            'maskedPhone' => self::mask($phone),
            'role' => old('role', $request->query('role') === User::EMPLOYER ? User::EMPLOYER : User::SEEKER),
        ]);
    }

    public function submitName(Request $request): RedirectResponse
    {
        $this->ensureAvailable();
        $phone = $request->session()->get('signup_phone');
        if (! $phone) {
            return redirect()->route('login');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120', 'not_regex:/[<>]/'],
            'role' => ['nullable', Rule::in([User::SEEKER, User::EMPLOYER])],
        ], [], ['name' => __('ui.yourName')]);

        return $this->sendCode($request, $phone, trim($data['name']), $data['role'] ?? User::SEEKER, errorField: 'name');
    }

    /**
     * Sends a code directly (also used by "Resend"). An optional name marks
     * the request as a quick sign-up.
     */
    public function send(Request $request): RedirectResponse
    {
        $this->ensureAvailable();
        $quick = $request->input('mode') === 'quick';
        $request->validate([
            'name' => [$quick ? 'required' : 'nullable', 'string', 'min:2', 'max:120', 'not_regex:/[<>]/'],
        ], [], ['name' => __('ui.yourName')]);
        $phone = $this->validatedPhone($request);

        return $this->sendCode($request, $phone, $quick ? trim((string) $request->input('name')) : null);
    }

    private function sendCode(Request $request, string $phone, ?string $name, string $role = User::SEEKER, string $errorField = 'phone'): RedirectResponse
    {
        $result = $this->otp->send($phone, $request->ip());
        if (! $result['ok']) {
            $message = match ($result['error']) {
                'cooldown' => __('auth.otp_cooldown', ['seconds' => $result['retry_after']]),
                'too_many_sends' => __('auth.otp_too_many'),
                default => __('auth.otp_delivery_failed'),
            };
            // A cooldown means a valid code is already out: let the user enter it.
            if ($result['error'] === 'cooldown' && $request->session()->get('otp_phone') === $phone) {
                if ($name !== null) {
                    $request->session()->put(['otp_signup_name' => $name, 'otp_signup_role' => $role]);
                }

                return redirect()->route('login.otp.verify')->withErrors(['code' => $message]);
            }
            throw ValidationException::withMessages([$errorField => $message]);
        }

        $request->session()->put('otp_phone', $phone);
        if ($name !== null) {
            $request->session()->put(['otp_signup_name' => $name, 'otp_signup_role' => $role]);
        } elseif ($request->session()->get('otp_phone_prev') !== $phone) {
            $request->session()->forget(['otp_signup_name', 'otp_signup_role']);
        }
        $request->session()->put('otp_phone_prev', $phone);

        return redirect()->route('login.otp.verify')->with('status', __('auth.code_sent'));
    }

    private function ensureAvailable(): void
    {
        if (! $this->methods->phoneOtp()) {
            throw ValidationException::withMessages(['phone' => __('auth.otp_unavailable', [
                'alternative' => $this->methods->emailPassword() ? __('auth.otp_unavailable_alt') : __('auth.otp_unavailable_none'),
            ])]);
        }
    }

    private function validatedPhone(Request $request): string
    {
        $request->validate(['phone' => ['required', 'string', 'max:20']]);
        $phone = PhoneNumber::normalize($request->input('phone'));
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('auth.phone_invalid')]);
        }

        return $phone;
    }

    private static function mask(string $phone): string
    {
        return substr($phone, 0, 3).str_repeat('•', max(0, strlen($phone) - 7)).substr($phone, -4);
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $phone = $request->session()->get('otp_phone');
        if (! $phone) {
            return redirect()->route('login');
        }

        return view('auth.otp', [
            'maskedPhone' => self::mask($phone),
            'cooldown' => $this->otp->cooldownRemaining($phone),
            'signupName' => $request->session()->get('otp_signup_name'),
            'signupRole' => $request->session()->get('otp_signup_role', User::SEEKER),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $phone = $request->session()->get('otp_phone');
        if (! $phone) {
            return redirect()->route('login');
        }
        $request->validate(['code' => ['required', 'digits:'.config('mdjob.otp.length')]]);

        $result = $this->otp->verify($phone, $request->input('code'));
        if (! $result['ok']) {
            throw ValidationException::withMessages(['code' => __('auth.otp_'.$result['error'])]);
        }
        $signupName = $request->session()->pull('otp_signup_name');
        $signupRole = $request->session()->pull('otp_signup_role', User::SEEKER);
        $request->session()->forget(['otp_phone', 'otp_phone_prev', 'signup_phone']);

        $user = User::where('phone', $phone)->first();

        if ($user && ! $user->isActive()) {
            if ($user->isStaff()) {
                Audit::log('admin.login_failed', null, ['reason' => 'inactive_or_roleless', 'method' => 'otp'], $user->id);
            }

            return redirect()->route('login')->withErrors(['phone' => $user->isStaff() ? __('auth.failed') : __('auth.suspended')]);
        }

        $created = false;
        if (! $user) {
            $user = DB::transaction(function () use ($phone) {
                $user = new User(['name' => '', 'locale' => app()->getLocale()]);
                $user->forceFill(['phone' => $phone, 'phone_verified_at' => now()])->save();
                Audit::log('account.registered', $user, ['method' => 'phone'], $user->id);

                return $user;
            });
            $created = true;
        } elseif (! $user->phone_verified_at) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }

        // A new number that told us its name in step 2. Never changes an
        // account that already has a role (seeker, employer or staff).
        if ($signupName && $user->account_type === null) {
            if ($signupRole === User::EMPLOYER) {
                // Employers still need organisation details: name now, the rest on the next screen.
                $user->forceFill(['name' => $signupName])->save();
                $this->completeLogin($request, $user, remember: true, method: 'otp', errorField: 'phone');

                return redirect()->route('onboarding.show', ['role' => User::EMPLOYER])
                    ->with('status', __('auth.employer_welcome', ['name' => $signupName]));
            }

            DB::transaction(function () use ($user, $signupName) {
                $user->forceFill(['name' => $signupName, 'account_type' => User::SEEKER])->save();
                $profile = new SeekerProfile;
                $profile->user_id = $user->id;
                $profile->save();
                Audit::log('account.onboarded', $user, ['account_type' => User::SEEKER, 'via' => 'quick_start'], $user->id);
            });

            $response = $this->completeLogin($request, $user->fresh(), remember: true, method: 'otp', errorField: 'phone');

            return $created ? $response->with('status', __('auth.quick_welcome', ['name' => $signupName])) : $response;
        }

        try {
            return $this->completeLogin($request, $user, remember: true, method: 'otp', errorField: 'phone');
        } catch (ValidationException $e) {
            // e.g. a staff account without roles: the code page is gone, so report on the first step.
            return redirect()->route('login')->withErrors($e->errors());
        }
    }
}
