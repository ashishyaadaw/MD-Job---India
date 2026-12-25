<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Separate staff sign-in: email + password, staff accounts only, generic
 * failure messages, throttled per email+IP. No remember-me for staff.
 */
class AuthController extends Controller
{
    public function show(): View
    {
        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $user = User::where('email', mb_strtolower(trim($data['email'])))->first();
        $valid = $user && $user->password && Hash::check($data['password'], $user->password);
        if (! $user) {
            Hash::check($data['password'], self::dummyHash()); // even out timing
        }

        if (! $valid || ! $user->isStaff() || ! $user->isActive() || $user->roles()->doesntExist()) {
            Audit::log('admin.login_failed', null, ['email_hash' => sha1(mb_strtolower($data['email']))], $user?->id);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('admin_last_activity', time());
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        Audit::log('admin.login', $user, [], $user->id);

        return $user->must_change_password
            ? redirect()->route('admin.password.edit')
            : redirect()->intended(route('admin.dashboard'));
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
        return view('admin.auth.password', ['forced' => $request->user()->must_change_password]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $user->forceFill(['password' => $request->input('password'), 'must_change_password' => false])->save();
        // Sign out every other session of this staff member.
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        $request->session()->regenerate();
        Audit::log('admin.password_changed', $user);

        return redirect()->route('admin.dashboard')->with('status', 'Password updated.');
    }
}
