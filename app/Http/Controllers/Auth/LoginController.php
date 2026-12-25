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
        return view('auth.login', [
            'phoneEnabled' => $methods->phoneOtp(),
            'emailEnabled' => $methods->emailPassword(),
            'reason' => $request->session()->get('auth_reason'),
            'tab' => $request->query('method') === 'email' ? 'email' : 'phone',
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
