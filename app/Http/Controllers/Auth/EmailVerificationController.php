<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    use CompletesLogin;

    public function notice(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedIdentity()) {
            return $this->afterAuthenticated($request, $user);
        }

        return view('auth.verify-email', ['email' => $user->email]);
    }

    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = $request->user();
        abort_unless(hash_equals((string) $user->getKey(), $id) && $user->email
            && hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $this->afterAuthenticated($request, $user)->with('status', __('auth.email_verified'));
    }

    public function send(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->email && ! $user->email_verified_at) {
            $user->sendEmailVerificationNotification();
        }

        return back()->with('status', __('auth.verify_email_sent'));
    }
}
