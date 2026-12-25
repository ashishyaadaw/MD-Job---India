<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthMethods;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    public function __construct(private readonly AuthMethods $methods) {}

    public function request(): View
    {
        return view('auth.forgot-password', ['available' => $this->methods->passwordReset()]);
    }

    public function email(Request $request): RedirectResponse
    {
        abort_unless($this->methods->passwordReset(), 404);
        $request->validate(['email' => ['required', 'email', 'max:191']]);
        $email = mb_strtolower(trim($request->input('email')));

        // Only verified, active, non-staff accounts get a link; the response is identical either way.
        $user = User::where('email', $email)->whereNotNull('email_verified_at')->where('status', 'active')->first();
        if ($user && ! $user->isStaff()) {
            Password::sendResetLink(['email' => $email]);
        }

        return back()->with('status', __('auth.reset_sent'));
    }

    public function reset(Request $request, string $token): View
    {
        abort_unless($this->methods->passwordReset(), 404);

        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($this->methods->passwordReset(), 404);
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            ['email' => mb_strtolower(trim($request->input('email'))), 'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'), 'token' => $request->input('token')],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                // Sign out every other session of this account.
                DB::table('sessions')->where('user_id', $user->id)->delete();
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return redirect()->route('login', ['method' => 'email'])->with('status', __('auth.reset_done'));
    }
}
