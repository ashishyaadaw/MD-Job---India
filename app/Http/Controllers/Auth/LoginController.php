<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthMethods;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function show(Request $request, AuthMethods $methods): View
    {
        $phone = $methods->phoneOtp();
        $password = $methods->passwordLogin();
        $tabs = array_keys(array_filter(['quick' => $phone, 'otp' => $phone, 'password' => $password]));
        // Quick start (name + mobile) is the first option; ?method= picks another.
        $requested = match ($request->query('method')) {
            'email', 'password' => 'password',
            'otp', 'phone' => 'otp',
            default => 'quick',
        };

        return view('auth.login', [
            'phoneEnabled' => $phone,
            'emailEnabled' => $methods->emailPassword(),
            'passwordEnabled' => $password,
            'tabs' => $tabs,
            'tab' => in_array($requested, $tabs, true) ? $requested : ($tabs[0] ?? null),
            'reason' => $request->session()->get('auth_reason'),
        ]);
    }

    /** Ends the session completely: logout, invalidate, rotate CSRF token. */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', __('auth.signed_out'));
    }
}
