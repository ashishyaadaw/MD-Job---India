<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\CompletesLogin;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit;
use App\Services\AuthMethods;
use App\Services\OtpService;
use App\Services\PhoneNumber;
use App\Support\OtpProof;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Staff sign-in: mobile number + one-time code, or mobile number / email +
 * password. Staff accounts only, generic failure messages, throttled and
 * audited. No remember-me for staff.
 *
 * The code step never reveals whether a number belongs to staff: every
 * number gets the same "if this is a staff number, a code was sent" answer,
 * and an SMS is only actually sent to active staff with a role.
 */
class AuthController extends Controller
{
    use CompletesLogin;

    public function __construct(private readonly AuthMethods $methods, private readonly OtpService $otp) {}

    public function show(Request $request): View
    {
        $otp = $this->otpEnabled();

        return view('admin.auth.login', [
            'otpEnabled' => $otp,
            'mode' => $otp && $request->query('method') !== 'password' ? 'otp' : 'password',
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        // "login" takes a mobile number or an email; "email" is the older field name.
        $field = $request->has('login') ? 'login' : 'email';
        $data = $request->validate([
            $field => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'max:200'],
        ], [], ['login' => 'Mobile number or email']);
        $identifier = trim((string) $data[$field]);

        $user = null;
        if (str_contains($identifier, '@')) {
            $user = User::where('email', mb_strtolower($identifier))->first();
        } elseif ($phone = PhoneNumber::normalize($identifier)) {
            $user = User::where('phone', $phone)->first();
        }

        $valid = $user && $user->password && Hash::check($data['password'], $user->password);
        if (! $user || ! $user->password) {
            Hash::check($data['password'], self::dummyHash()); // even out timing
        }

        if (! $valid || ! $user->isStaff()) {
            Audit::log('admin.login_failed', null, ['identifier_hash' => sha1(mb_strtolower($identifier)), 'method' => 'password'], $user?->id);
            throw ValidationException::withMessages([$field => __('auth.failed')]);
        }

        return $this->completeStaffLogin($request, $user, 'password', $field);
    }

    /** Step 1 of the code sign-in. Same answer for every number. */
    public function sendOtp(Request $request): RedirectResponse
    {
        abort_unless($this->otpEnabled(), 404);
        $request->validate(['phone' => ['required', 'string', 'max:20']], [], ['phone' => 'Mobile number']);
        $phone = PhoneNumber::normalize((string) $request->input('phone'));
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('auth.phone_invalid')]);
        }

        $staff = User::where('phone', $phone)->where('account_type', User::STAFF)->where('status', 'active')
            ->whereHas('roles')->exists();

        if ($staff) {
            $result = $this->otp->send($phone, $request->ip());
            if (! $result['ok'] && $result['error'] !== 'cooldown') {
                throw ValidationException::withMessages(['phone' => $result['error'] === 'too_many_sends'
                    ? __('auth.otp_too_many') : __('auth.otp_delivery_failed')]);
            }
        } else {
            Audit::log('admin.login_failed', null, ['identifier_hash' => sha1($phone), 'method' => 'otp_request']);
        }

        $request->session()->put('admin_otp_phone', $phone);

        return redirect()->route('admin.login.otp')->with('status', 'If this number belongs to a staff account, a sign-in code has been sent to it.');
    }

    public function showOtp(Request $request): View|RedirectResponse
    {
        $phone = $request->session()->get('admin_otp_phone');
        if (! $phone || ! $this->otpEnabled()) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.otp', [
            'maskedPhone' => substr($phone, 0, 3).str_repeat('•', max(0, strlen($phone) - 7)).substr($phone, -4),
            'cooldown' => $this->otp->cooldownRemaining($phone),
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        abort_unless($this->otpEnabled(), 404);
        $phone = $request->session()->get('admin_otp_phone');
        if (! $phone) {
            return redirect()->route('admin.login');
        }
        $request->validate(['code' => ['required', 'digits:'.config('mdjob.otp.length')]]);

        $result = $this->otp->verify($phone, (string) $request->input('code'));
        if (! $result['ok']) {
            throw ValidationException::withMessages(['code' => __('auth.otp_'.$result['error'])]);
        }
        $request->session()->forget('admin_otp_phone');

        $user = User::where('phone', $phone)->first();
        if (! $user || ! $user->isStaff()) {
            Audit::log('admin.login_failed', null, ['identifier_hash' => sha1($phone), 'method' => 'otp'], $user?->id);

            return redirect()->route('admin.login')->withErrors(['phone' => __('auth.failed')]);
        }
        if (! $user->phone_verified_at) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }

        try {
            return $this->completeStaffLogin($request, $user, 'otp', 'phone');
        } catch (ValidationException $e) {
            return redirect()->route('admin.login')->withErrors($e->errors());
        }
    }

    private function otpEnabled(): bool
    {
        return $this->methods->phoneOtp() && (bool) config('mdjob.admin.phone_otp', true);
    }

    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make('timing-equaliser');
    }

    public function logout(Request $request): RedirectResponse
    {
        Audit::log('admin.logout', $request->user());
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function editPassword(Request $request): View
    {
        $user = $request->user();

        return view('admin.auth.password', [
            'forced' => $user->must_change_password,
            'needsCurrent' => $this->needsCurrentPassword($request, $user),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $needsCurrent = $this->needsCurrentPassword($request, $user);
        $request->validate([
            'current_password' => $needsCurrent ? ['required', 'current_password'] : ['nullable'],
            'password' => array_filter(['required', 'confirmed', $needsCurrent ? 'different:current_password' : null,
                Password::min(12)->letters()->mixedCase()->numbers()->symbols()]),
        ]);

        $user->forceFill(['password' => $request->input('password'), 'must_change_password' => false, 'remember_token' => null])->save();
        // Sign out every other session of this staff member.
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        $request->session()->regenerate();
        OtpProof::consume($request);
        Audit::log('admin.password_changed', $user, ['current_password_checked' => $needsCurrent]);

        return redirect()->route('admin.dashboard')->with('status', 'Password updated.');
    }

    /**
     * The current password is required unless the account has none, or this
     * session signed in with a code a few minutes ago (the phone was just
     * proved, so a forgotten password can be replaced).
     */
    private function needsCurrentPassword(Request $request, User $user): bool
    {
        return $user->password !== null && ! OtpProof::isRecent($request);
    }
}
