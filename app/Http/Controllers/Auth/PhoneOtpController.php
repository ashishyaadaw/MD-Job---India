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
use Illuminate\Validation\ValidationException;

/**
 * Phone sign-in / sign-up with a one-time code. The same flow serves new and
 * existing numbers, so the response never reveals whether an account exists.
 *
 * "Quick start" sends a name along with the number: after the code is
 * verified, a new number becomes a job-seeker account straight away (no
 * onboarding step). An existing number simply signs in; the name is ignored.
 */
class PhoneOtpController extends Controller
{
    use CompletesLogin;

    public function __construct(private readonly OtpService $otp, private readonly AuthMethods $methods) {}

    public function send(Request $request): RedirectResponse
    {
        if (! $this->methods->phoneOtp()) {
            throw ValidationException::withMessages(['phone' => __('auth.otp_unavailable', [
                'alternative' => $this->methods->emailPassword() ? __('auth.otp_unavailable_alt') : __('auth.otp_unavailable_none'),
            ])]);
        }

        $quick = $request->input('mode') === 'quick';
        $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'name' => [$quick ? 'required' : 'nullable', 'string', 'min:2', 'max:120', 'not_regex:/[<>]/'],
        ], [], ['name' => __('ui.yourName')]);
        $phone = PhoneNumber::normalize($request->input('phone'));
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('auth.phone_invalid')]);
        }

        $result = $this->otp->send($phone, $request->ip());
        if (! $result['ok']) {
            $message = match ($result['error']) {
                'cooldown' => __('auth.otp_cooldown', ['seconds' => $result['retry_after']]),
                'too_many_sends' => __('auth.otp_too_many'),
                default => __('auth.otp_delivery_failed'),
            };
            // A cooldown means a valid code is already out: let the user enter it.
            if ($result['error'] === 'cooldown' && $request->session()->get('otp_phone') === $phone) {
                return redirect()->route('login.otp.verify')->withErrors(['code' => $message]);
            }
            throw ValidationException::withMessages(['phone' => $message]);
        }

        $request->session()->put('otp_phone', $phone);
        if ($quick) {
            $request->session()->put('otp_signup_name', trim((string) $request->input('name')));
        } elseif ($request->session()->get('otp_phone_prev') !== $phone) {
            $request->session()->forget('otp_signup_name');
        }
        $request->session()->put('otp_phone_prev', $phone);

        return redirect()->route('login.otp.verify')->with('status', __('auth.code_sent'));
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $phone = $request->session()->get('otp_phone');
        if (! $phone) {
            return redirect()->route('login');
        }

        return view('auth.otp', [
            'maskedPhone' => substr($phone, 0, 3).str_repeat('•', max(0, strlen($phone) - 7)).substr($phone, -4),
            'cooldown' => $this->otp->cooldownRemaining($phone),
            'signupName' => $request->session()->get('otp_signup_name'),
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
        $request->session()->forget(['otp_phone', 'otp_phone_prev']);

        $user = User::where('phone', $phone)->first();

        if ($user && $user->isStaff()) {
            return redirect()->route('login')->withErrors(['phone' => __('auth.staff_use_admin')]);
        }
        if ($user && ! $user->isActive()) {
            return redirect()->route('login')->withErrors(['phone' => __('auth.suspended')]);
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

        // Quick start: a number without a role yet becomes a job seeker. Never
        // changes an existing seeker/employer account.
        if ($signupName && $user->account_type === null) {
            DB::transaction(function () use ($user, $signupName) {
                $user->forceFill(['name' => $signupName, 'account_type' => User::SEEKER])->save();
                $profile = new SeekerProfile;
                $profile->user_id = $user->id;
                $profile->save();
                Audit::log('account.onboarded', $user, ['account_type' => User::SEEKER, 'via' => 'quick_start'], $user->id);
            });

            $response = $this->completeLogin($request, $user->fresh(), remember: true);

            return $created ? $response->with('status', __('auth.quick_welcome', ['name' => $signupName])) : $response;
        }

        return $this->completeLogin($request, $user, remember: true);
    }
}
