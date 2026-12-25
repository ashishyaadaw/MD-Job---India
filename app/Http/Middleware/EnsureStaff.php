<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for the whole /admin area: an authenticated, active staff account with
 * at least one role, a fresh session (idle timeout), and a rotated password.
 */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }
        if (! $user->isStaff() || ! $user->isActive() || $user->roles()->doesntExist()) {
            abort(403);
        }

        $timeout = (int) config('mdjob.admin.idle_timeout_minutes') * 60;
        $last = (int) $request->session()->get('admin_last_activity', 0);
        if ($last && time() - $last > $timeout) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors(['email' => __('admin.session_expired')]);
        }
        $request->session()->put('admin_last_activity', time());

        if ($user->must_change_password && ! $request->routeIs('admin.password.*', 'admin.logout')) {
            return redirect()->route('admin.password.edit');
        }

        return $next($request);
    }
}
