<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Account-specific features need a chosen role (and an employer profile for employers). */
class EnsureOnboarded
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->isStaff() && $user->needsOnboarding()) {
            return redirect()->route('onboarding.show');
        }
        if ($user && ! $user->isStaff() && ! $user->hasVerifiedIdentity()) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
