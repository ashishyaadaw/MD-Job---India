<?php

namespace App\Http\Controllers;

use App\Support\Loc;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['lang' => ['required', Rule::in(Loc::LOCALES)]]);

        $request->session()->put('locale', $data['lang']);
        $request->user()?->forceFill(['locale' => $data['lang']])->save();

        return back()->withCookie(cookie()->forever('locale', $data['lang'], httpOnly: true, sameSite: 'lax'));
    }
}
