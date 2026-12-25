<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\EmployerVerificationService;
use App\Support\Loc;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\File;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $profile = $request->user()->employerProfile;

        return view('employer.profile', [
            'user' => $request->user(),
            'profile' => $profile,
            'submissions' => $profile->submissions()->latest()->limit(5)->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $profile = $request->user()->employerProfile;
        $data = $request->validate([
            'organization_name' => ['required', 'array:en,hi'],
            'organization_name.en' => ['nullable', 'string', 'max:160'],
            'organization_name.hi' => ['nullable', 'string', 'max:160'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{6,20}$/'],
            'contact_email' => ['nullable', 'email:rfc', 'max:191'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url:https,http', 'max:255'],
        ]);
        $name = Loc::make($data['organization_name']);
        if ($name->isEmpty()) {
            return back()->withInput()->withErrors(['organization_name' => __('validation.required', ['attribute' => __('auth.employer_org')])]);
        }
        $data['organization_name'] = $name;

        $profile->fill($data);
        $nameChanged = $profile->isDirty('organization_name');
        $profile->save();

        // A verified organisation that renames itself is re-reviewed: the badge described the old name.
        if ($nameChanged && $profile->verification_status === 'verified') {
            $profile->forceFill(['verification_status' => 'pending'])->save();
            Audit::log('employer.verification_reset', $profile, ['reason' => 'organization_renamed']);
        }
        Audit::log('employer.profile_updated', $profile);

        return redirect()->route('employer.profile.edit')->with('status', __('portal.profileSaved'));
    }

    public function submitVerification(Request $request, EmployerVerificationService $service): RedirectResponse
    {
        $profile = $request->user()->employerProfile;
        abort_if($profile->verification_status === 'verified', 422);
        abort_if($profile->submissions()->where('status', 'pending')->exists(), 422, __('portal.verificationAlreadyPending'));

        $data = $request->validate([
            'licence_number' => ['nullable', 'string', 'max:80'],
            'registration_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'document' => ['required', File::types(['pdf', 'jpg', 'jpeg', 'png'])->max((int) config('mdjob.uploads.verification_doc_max_kb')),
                'mimetypes:'.implode(',', array_keys(EmployerVerificationService::DOC_MIMES))],
        ]);

        $service->submit($request->user(), $data, $request->file('document'));

        return redirect()->route('employer.profile.edit')->with('status', __('portal.verificationSubmitted'));
    }
}
