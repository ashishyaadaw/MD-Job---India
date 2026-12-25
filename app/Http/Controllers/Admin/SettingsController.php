<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit(Settings $settings): View
    {
        return view('admin.settings', ['settings' => $settings->all()]);
    }

    public function update(Request $request, Settings $settings): RedirectResponse
    {
        $data = $request->validate([
            'jobs_require_review' => ['nullable', 'boolean'],
            'posts_require_review' => ['nullable', 'boolean'],
            'verified_employers_bypass_review' => ['nullable', 'boolean'],
            'default_job_lifetime_days' => ['required', 'integer', 'min:7', 'max:180'],
        ]);
        $before = $settings->all();
        foreach (array_keys(Settings::KEYS) as $key) {
            $value = Settings::KEYS[$key] === 'bool' ? $request->boolean($key) : (int) $data[$key];
            $settings->set($key, $value, $request->user()->id);
        }
        Audit::log('settings.updated', null, ['changes' => Audit::diff($before, $settings->all(), array_keys(Settings::KEYS))]);

        return back()->with('status', 'Settings saved.');
    }
}
