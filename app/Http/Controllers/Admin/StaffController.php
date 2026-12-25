<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Staff accounts are separate from public accounts: a seeker or employer can
 * never be promoted (and cannot promote themselves). New staff get a one-time
 * temporary password that must be changed at first sign-in.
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
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:191', Rule::unique('users', 'email')],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')],
        ]);

        $temporary = Str::password(16);
        $member = DB::transaction(function () use ($data, $temporary, $request) {
            $member = new User(['name' => $data['name'], 'locale' => 'en']);
            $member->forceFill([
                'email' => $data['email'],
                'email_verified_at' => now(),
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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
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
            ]);
        });

        $redirect = redirect()->route('admin.staff.edit', $user)->with('status', 'Staff member updated.');

        return $temporary ? $redirect->with('temporary_password', $temporary) : $redirect;
    }

    /** @param list<int|string> $roleIds */
    private function syncRoles(User $member, array $roleIds, User $actor): void
    {
        $member->roles()->sync(collect($roleIds)->mapWithKeys(fn ($id) => [(int) $id => ['assigned_by' => $actor->id, 'created_at' => now()]])->all());
        $member->flushPermissionCache();
    }
}
