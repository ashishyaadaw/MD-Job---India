<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit;
use App\Services\PhoneNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Staff accounts are separate from public accounts: a seeker or employer can
 * never be promoted (and cannot promote themselves). New staff get a one-time
 * temporary password that must be changed at first sign-in. A staff mobile
 * number lets the member sign in with an SMS code as well.
 */
class StaffController extends Controller
{
    public function index(): View
    {
        return view('admin.staff.index', [
            'staff' => User::where('account_type', User::STAFF)->with('roles')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.staff.form', ['member' => new User, 'roles' => Role::orderBy('id')->get(), 'assigned' => []]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normaliseIdentity($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'required_without:phone', 'email:rfc', 'max:191', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:20', Rule::unique('users', 'phone')],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')],
        ], ['email.required_without' => 'Give a work email, a mobile number, or both.', 'phone.required_without' => 'Give a work email, a mobile number, or both.']);

        $temporary = Str::password(16);
        $member = DB::transaction(function () use ($data, $temporary, $request) {
            $member = new User(['name' => $data['name'], 'locale' => 'en']);
            $member->forceFill([
                'email' => $data['email'] ?? null,
                'email_verified_at' => isset($data['email']) ? now() : null,
                'phone' => $data['phone'] ?? null,
                'password' => $temporary,
                'account_type' => User::STAFF,
                'status' => 'active',
                'must_change_password' => true,
            ])->save();
            $this->syncRoles($member, $data['roles'], $request->user());
            Audit::log('staff.created', $member, ['roles' => Role::whereIn('id', $data['roles'])->pluck('name')->all()]);

            return $member;
        });

        // Shown exactly once; never stored in plain text or logged.
        return redirect()->route('admin.staff.edit', $member)->with('temporary_password', $temporary);
    }

    public function edit(User $user): View
    {
        abort_unless($user->isStaff(), 404);

        return view('admin.staff.form', ['member' => $user, 'roles' => Role::orderBy('id')->get(), 'assigned' => $user->roles->pluck('id')->all()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isStaff(), 404);
        $this->normaliseIdentity($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => [$user->email ? 'nullable' : 'required', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')],
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'reset_password' => ['nullable', 'boolean'],
        ]);

        $superId = Role::where('name', Role::SUPER_ADMIN)->value('id');
        $losesSuper = $user->roles->contains('id', $superId) && (! in_array($superId, array_map('intval', $data['roles']), true) || $data['status'] !== 'active');
        if ($losesSuper) {
            abort_if($user->id === $request->user()->id, 422, 'You cannot remove your own super-admin access.');
            $remaining = User::where('account_type', User::STAFF)->where('status', 'active')->whereKeyNot($user->id)
                ->whereHas('roles', fn ($q) => $q->whereKey($superId))->count();
            abort_if($remaining === 0, 422, 'At least one active super-admin must remain.');
        }

        $temporary = null;
        DB::transaction(function () use ($user, $data, $request, &$temporary) {
            $before = $user->roles->pluck('name')->all();
            $user->fill(['name' => $data['name']]);
            $phone = $data['phone'] ?? null;
            $phoneChanged = $phone !== $user->phone;
            if ($phoneChanged) {
                // A number typed by an admin is unproven until its first code sign-in.
                $user->forceFill(['phone' => $phone, 'phone_verified_at' => null]);
            }
            $user->forceFill(['status' => $data['status'], 'suspended_at' => $data['status'] === 'suspended' ? now() : null]);
            if (! empty($data['reset_password'])) {
                $temporary = Str::password(16);
                $user->forceFill(['password' => $temporary, 'must_change_password' => true, 'remember_token' => null]);
            }
            $user->save();
            $this->syncRoles($user, $data['roles'], $request->user());
            if ($data['status'] === 'suspended' || $temporary) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            Audit::log('staff.updated', $user, [
                'roles' => ['from' => $before, 'to' => $user->roles()->pluck('name')->all()],
                'status' => $data['status'],
                'password_reset' => (bool) $temporary,
                'phone_changed' => $phoneChanged,
            ]);
        });

        $redirect = redirect()->route('admin.staff.edit', $user)->with('status', 'Staff member updated.');

        return $temporary ? $redirect->with('temporary_password', $temporary) : $redirect;
    }

    /**
     * Lower-case email and E.164 phone before validation, so uniqueness is
     * checked on the stored form. An unparseable phone fails validation.
     */
    private function normaliseIdentity(Request $request): void
    {
        if ($request->has('email')) {
            $email = mb_strtolower(trim((string) $request->input('email')));
            $request->merge(['email' => $email === '' ? null : $email]);
        }
        $raw = trim((string) $request->input('phone'));
        if ($raw === '') {
            $request->merge(['phone' => null]);

            return;
        }
        $phone = PhoneNumber::normalize($raw);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('auth.phone_invalid')]);
        }
        $request->merge(['phone' => $phone]);
    }

    /** @param list<int|string> $roleIds */
    private function syncRoles(User $member, array $roleIds, User $actor): void
    {
        $member->roles()->sync(collect($roleIds)->mapWithKeys(fn ($id) => [(int) $id => ['assigned_by' => $actor->id, 'created_at' => now()]])->all());
        $member->flushPermissionCache();
    }
}
