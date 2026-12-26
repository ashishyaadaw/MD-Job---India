<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit;
use App\Services\AuthMethods;
use App\Services\PhoneNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class EmailAuthController extends Controller
{
    use CompletesLogin;

    public function __construct(private readonly AuthMethods $methods) {}

    public function login(Request $request): RedirectResponse
    {
        abort_unless($this->methods->passwordLogin(), 404);

        // "login" accepts a mobile number or an email; "email" is the older field name.
        $field = $request->has('login') ? 'login' : 'email';
        $data = $request->validate([
            $field => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'max:200'],
        ], [], ['login' => __('auth.phone_or_email'), 'email' => __('auth.email')]);
        $identifier = trim((string) $data[$field]);

        $user = null;
        if (str_contains($identifier, '@')) {
            if (! $this->methods->emailPassword() || filter_var($identifier, FILTER_VALIDATE_EMAIL) === false) {
                throw ValidationException::withMessages([$field => __('auth.failed')]);
            }
            $user = User::where('email', mb_strtolower($identifier))->first();
        } elseif ($phone = PhoneNumber::normalize($identifier)) {
            $user = User::where('phone', $phone)->first();
        } else {
            throw ValidationException::withMessages([$field => __('auth.phone_or_email_invalid')]);
        }

        // Constant-ish work whether or not the account exists, and one generic error.
        if ($user && $user->password) {
            $valid = Hash::check($data['password'], $user->password);
        } else {
            Hash::check($data['password'], self::dummyHash());
            $valid = false;
        }

        if (! $valid) {
            throw ValidationException::withMessages([$field => __('auth.failed')]);
        }
        if ($user->isStaff()) {
            // Staff may sign in here too; staff rules (roles, no remember-me, audit) apply.
            return $this->completeLogin($request, $user, false, 'password', $field);
        }
        if (! $user->isActive()) {
            throw ValidationException::withMessages([$field => __('auth.suspended')]);
        }

        return $this->completeLogin($request, $user, $request->boolean('remember'), 'password', $field);
    }

    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make('not-a-real-password');
    }

    public function showRegister(): View
    {
        abort_unless($this->methods->emailPassword(), 404);

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        abort_unless($this->methods->emailPassword(), 404);

        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:191'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // Do not reveal whether the email is taken: an existing address gets the
        // same response, and its owner can use password reset instead.
        if (User::withTrashed()->where('email', $data['email'])->exists()) {
            return redirect()->route('login', ['method' => 'email'])->with('status', __('auth.verify_email_sent'));
        }

        $user = DB::transaction(function () use ($data) {
            $user = new User(['name' => $data['name'], 'locale' => app()->getLocale()]);
            $user->forceFill(['email' => $data['email'], 'password' => $data['password']])->save();
            Audit::log('account.registered', $user, ['method' => 'email'], $user->id);

            return $user;
        });
        $user->sendEmailVerificationNotification();

        return $this->completeLogin($request, $user);
    }
}
