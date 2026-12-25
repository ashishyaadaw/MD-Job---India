<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Services\PendingAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

trait CompletesLogin
{
    /**
     * Starts an authenticated session (fresh session id, CSRF token rotated)
     * and decides where to go next: onboarding, a safely resumed pending
     * action, the intended URL, or home.
     */
    protected function completeLogin(Request $request, User $user, bool $remember = false): RedirectResponse
    {
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        if ($user->locale && ! $request->session()->has('locale')) {
            $request->session()->put('locale', $user->locale);
        }

        return $this->afterAuthenticated($request, $user);
    }

    protected function afterAuthenticated(Request $request, User $user): RedirectResponse
    {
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
