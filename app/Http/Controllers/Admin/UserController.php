<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ModerationDecision;
use App\Models\User;
use App\Services\UserModerationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $type = $request->query('type');
        $status = $request->query('status');

        $users = User::query()
            ->with('employerProfile:id,user_id,organization_name,verification_status')
            ->when(in_array($type, ['seeker', 'employer', 'staff'], true), fn ($w) => $w->where('account_type', $type))
            ->when(in_array($status, ['active', 'suspended', 'deactivated'], true), fn ($w) => $w->where('status', $status))
            ->when($q !== '', function ($w) use ($q) {
                $digits = preg_replace('/\D/', '', $q);
                $w->where(fn ($s) => $s->where('name', 'like', '%'.addcslashes($q, '%_\\').'%')
                    ->orWhere('email', mb_strtolower($q))
                    ->when(strlen($digits) >= 6, fn ($p) => $p->orWhere('phone', 'like', '%'.$digits)));
            })
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users', 'q', 'type', 'status'));
    }

    public function show(User $user): View
    {
        $user->load(['seekerProfile', 'employerProfile', 'roles']);

        return view('admin.users.show', [
            'user' => $user,
            'stats' => [
                'Applications' => $user->applications()->count(),
                'Job listings' => $user->jobListings()->count(),
                'Posts' => $user->posts()->count(),
                'Has CV' => $user->cv()->exists() ? 'Yes' : 'No',
            ],
            'decisions' => ModerationDecision::with('moderator:id,name')
                ->where('subject_type', $user->getMorphClass())->where('subject_id', $user->id)->latest('id')->limit(20)->get(),
        ]);
    }

    public function suspend(Request $request, User $user, UserModerationService $service): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot suspend yourself.');
        abort_if($user->isStaff() && ! $request->user()->can('staff.manage'), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $service->suspend($user, $request->user(), $data['reason']);

        return back()->with('status', 'Account suspended and signed out everywhere.');
    }

    public function reactivate(Request $request, User $user, UserModerationService $service): RedirectResponse
    {
        abort_if($user->trashed() || $user->status === 'deactivated', 422, 'Deleted accounts cannot be reactivated.');
        abort_if($user->isStaff() && ! $request->user()->can('staff.manage'), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $service->reactivate($user, $request->user(), $data['reason']);

        return back()->with('status', 'Account reactivated.');
    }
}
