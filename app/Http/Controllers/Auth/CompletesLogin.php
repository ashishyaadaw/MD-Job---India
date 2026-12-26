<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Services\Audit;
use App\Services\PendingAction;
use App\Support\OtpProof;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * One place that turns a proven identity (OTP or password) into a session,
 * for every kind of account: seekers and employers go to the site, staff go
 * to the admin area with staff-only rules (no remember-me, idle timeout,
 * roles required, audited).
 */
trait CompletesLogin
{
    /**
     * Starts an authenticated session (fresh session id, CSRF token rotated)
     * and decides where to go next.
     *
     * @param  string  $method  'otp' or 'password' (for audit + recent-proof)
     * @param  string  $errorField  form field to attach a refusal to
     */
    protected function completeLogin(Request $request, User $user, bool $remember = false, string $method = 'password', string $errorField = 'login'): RedirectResponse
    {
        if ($user->isStaff()) {
            return $this->completeStaffLogin($request, $user, $method, $errorField);
        }

        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();
        OtpProof::record($request, $method);
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        if ($user->locale && ! $request->session()->has('locale')) {
            $request->session()->put('locale', $user->locale);
        }

        return $this->afterAuthenticated($request, $user);
    }

    /**
     * Staff sign-in, whichever page it came from. The account must be active
     * and hold at least one role; staff are never "remembered".
     */
    protected function completeStaffLogin(Request $request, User $user, string $method, string $errorField = 'login'): RedirectResponse
    {
        if (! $user->isActive() || $user->roles()->doesntExist()) {
            Audit::log('admin.login_failed', null, ['reason' => 'inactive_or_roleless', 'method' => $method], $user->id);
            throw ValidationException::withMessages([$errorField => __('auth.failed')]);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        OtpProof::record($request, $method);
        $request->session()->put('admin_last_activity', time());
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        Audit::log('admin.login', $user, ['method' => $method], $user->id);

        return $user->must_change_password
            ? redirect()->route('admin.password.edit')
            : redirect()->intended(route('admin.dashboard'));
    }

    protected function afterAuthenticated(Request $request, User $user): RedirectResponse
    {
        if ($user->isStaff()) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->needsOnboarding()) {
            return redirect()->route('onboarding.show');
        }
        if (! $user->hasVerifiedIdentity()) {
            return redirect()->route('verification.notice');
        }

        $resumed = app(PendingAction::class)->resume($user);
        if ($resumed) {
            return redirect()->to($resumed['redirect'])->with('status', $resumed['message'] ?? __('auth.welcome_back'));
        }

        return redirect()->intended(route('home'))->with('status', __('auth.welcome_back'));
    }
}
