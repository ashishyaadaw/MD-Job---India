<x-layouts.admin title="Settings">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-xl space-y-3 rounded-2xl border surface p-4 text-[13px]">
        @csrf @method('PUT')
        @foreach (['jobs_require_review' => 'New and materially edited job listings require staff review', 'posts_require_review' => 'Employer posts require staff review', 'verified_employers_bypass_review' => 'Verified employers skip review'] as $key => $label)
            <label class="flex items-center gap-2"><input type="hidden" name="{{ $key }}" value="0"><input type="checkbox" name="{{ $key }}" value="1" @checked($settings[$key])> {{ $label }}</label>
        @endforeach
        <x-field label="Default listing lifetime (days)" name="default_job_lifetime_days"><input id="default_job_lifetime_days" name="default_job_lifetime_days" type="number" min="7" max="180" value="{{ old('default_job_lifetime_days', $settings['default_job_lifetime_days']) }}" class="input !w-32"></x-field>
        <x-button type="submit">Save</x-button>
    </form>
</x-layouts.admin>
