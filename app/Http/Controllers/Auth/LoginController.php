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
        // Phone first; "Already have an account? Log in" opens the password form.
        $mode = ($request->query('method') === 'password' || $request->query('method') === 'email' || ! $phone) && $password
            ? 'password'
            : ($phone ? 'phone' : null);

        return view('auth.login', [
            'mode' => $mode,
            'phoneEnabled' => $phone,
            'emailEnabled' => $methods->emailPassword(),
            'passwordEnabled' => $password,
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
