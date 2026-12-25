<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit;
use App\Services\AuthMethods;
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
        abort_unless($this->methods->emailPassword(), 404);

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:200'],
        ]);
        $email = mb_strtolower(trim($data['email']));

        $user = User::where('email', $email)->first();
        // Constant-ish work whether or not the account exists, and one generic error.
        if ($user && $user->password) {
            $valid = Hash::check($data['password'], $user->password);
        } else {
            Hash::check($data['password'], self::dummyHash());
            $valid = false;
        }

        if (! $valid || $user->isStaff()) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        if (! $user->isActive()) {
            throw ValidationException::withMessages(['email' => __('auth.suspended')]);
        }

        return $this->completeLogin($request, $user, $request->boolean('remember'));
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
